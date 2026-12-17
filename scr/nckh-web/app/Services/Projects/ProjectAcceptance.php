<?php

namespace App\Services\Projects;

use App\Enums\InAppNotificationType as Notice;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectAcceptanceRequest as Application;
use App\Models\ProjectAcceptanceResult as Result;
use App\Models\ProjectAcceptanceScheduleEvent;
use App\Models\ProjectContract;
use App\Models\ProjectDecision;
use App\Models\ProjectDecisionProject;
use App\Models\ProjectLifecycleEvent as Event;
use App\Models\User;
use App\Notifications\InAppEventNotification;
use App\Services\Notifications\InAppNotificationPublisher;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProjectAcceptance
{
    public const ACCEPTANCE = 'acceptance';
    public const FINALIZATION = 'awaiting_finalization';
    public const FAILED = 'acceptance_failed';
    public const PASSED = 'passed';
    public const NOT_PASSED = 'failed';
    public const COUNCIL = 'acceptance_council';
    public const REEXAM = 'acceptance_reexamination';

    public const CLOSURES = [
        'closed_unsuccessful' => 'Đóng do nghiệm thu không đạt',
        'project_cancelled' => 'Hủy đề tài',
        'project_stopped' => 'Dừng đề tài',
    ];

    public function __construct(
        private ProjectProgress $progress,
        private ExecutionDocuments $execution,
        private AcceptanceFiles $files,
        private InAppNotificationPublisher $notices,
    ) {}

    public function latest(Project $project): ?Application
    {
        return $project->acceptanceRequests()->latest('attempt_number')->first();
    }

    public function result(?Application $application): ?Result
    {
        $results = $application?->results()->with('publication')->latest('version_number');

        return $results ? ((clone $results)->whereHas('publication')->first() ?? $results->first()) : null;
    }

    public function applicationContext(Project $project, ?Application $latest): ?array
    {
        if ($project->closed_at) {
            return null;
        }
        $returned = $latest && ($latest->supervisor_review_outcome === 'returned' || $latest->inspection_outcome === 'returned');
        if ($project->lifecycle_stage === ExecutionDocuments::IN_PROGRESS && (! $latest || $returned)
            && $this->progress->execution($project)) {
            return ['previous_acceptance_result_id' => null, 'authorization_decision_link_id' => null];
        }
        if ($project->lifecycle_stage !== self::FAILED || ! $latest) {
            return null;
        }
        if ($returned && $latest->previous_acceptance_result_id && $latest->authorization_decision_link_id) {
            return $latest->only(['previous_acceptance_result_id', 'authorization_decision_link_id']);
        }
        $result = $this->result($latest);
        if ($result?->result !== self::NOT_PASSED || ! $result->publication) {
            return null;
        }
        $authorization = $project->lifecycleEvents()->where('event_type', 'acceptance_reexam_authorized')
            ->where('acceptance_result_id', $result->id)->latest('id')->first();

        return $authorization ? ['previous_acceptance_result_id' => $result->id,
            'authorization_decision_link_id' => $authorization->decision_link_id] : null;
    }

    public function activeContract(Project $project): ?ProjectContract
    {
        $assignment = $this->execution->assignment($project);
        if (! $assignment?->approved_document_id || $project->documents()->whereKey($assignment->approved_document_id)->doesntExist()) {
            return null;
        }

        return $this->execution->currentContract($project, $assignment);
    }

    public function submit(User $actor, Project $project, array $input): void
    {
        $this->files->transaction($input['files'], function (array $files) use ($actor, $project, $input) {
            $locked = $this->lock($actor, $project, 'submitProgress');
            $latest = $this->latest($locked);
            $context = $this->applicationContext($locked, $latest);
            $contract = $this->activeContract($locked);
            $due = $locked->current_due_on?->toDateString();
            if ($context === null || (int) $latest?->id !== (int) $input['previous_request_id']
                || ! $contract || $contract->id !== (int) $input['contract_id'] || $due !== $input['current_due_on']) {
                $this->reject('Hồ sơ đang được xử lý hoặc căn cứ hợp đồng và thời hạn đã thay đổi.');
            }
            if ($context['authorization_decision_link_id']) {
                $this->authority($locked, $context['authorization_decision_link_id'], self::REEXAM);
            }

            $application = $locked->acceptanceRequests()->create($context + Arr::only($input, ['completion_summary', 'products_summary']) + [
                'attempt_number' => (int) $latest?->attempt_number + 1, 'contract_id' => $contract->id,
                'submitted_by_user_id' => $actor->id, 'submitted_at' => now(),
            ]);
            $this->event($locked, $actor, 'acceptance_request_submitted', [
                'sequence_number' => $application->attempt_number, 'contract_id' => $contract->id,
                'assignment_link_id' => $contract->assignment_link_id, 'reason' => $due,
            ]);
            $this->documents($application, $actor, $files);
            $this->supervisor($locked, Notice::AcceptanceSubmitted, $application->id);
        });
    }

    public function review(User $actor, Project $project, int $id, array $input): void
    {
        DB::transaction(function () use ($actor, $project, $id, $input) {
            $locked = $this->lock($actor, $project, 'superviseProgress');
            $record = $this->requireApplication($locked, $id);
            if ($record->supervisor_reviewed_at || $record->inspected_at) {
                $this->reject('GVHD đã xem xét hồ sơ này.');
            }
            $record->update([
                'supervisor_reviewed_at' => now(), 'supervisor_reviewed_by_user_id' => $actor->id,
                'supervisor_review_outcome' => $input['outcome'], 'supervisor_feedback' => $input['feedback'] ?? null,
            ]);
            $this->notices->toPrincipal(Notice::AcceptanceReviewed, $locked, $record->id);
            if ($input['outcome'] === 'confirmed') {
                $this->notices->toVerifiedStaff(Notice::AcceptanceReviewed, $locked, $record->id);
            }
        });
    }

    public function inspect(User $actor, Project $project, int $id, array $input): void
    {
        DB::transaction(function () use ($actor, $project, $id, $input) {
            $locked = $this->lock($actor, $project);
            $record = $this->requireApplication($locked, $id);
            if ($record->inspected_at || ! $record->supervisor_reviewed_at
                || $record->supervisor_review_outcome !== 'confirmed'
                || $record->supervisor_reviewed_by_user_id !== $locked->supervisor_lecturer_id) {
                $this->reject('Hồ sơ chưa được GVHD xác nhận hoặc đã được cán bộ xử lý.');
            }
            $accepted = $input['outcome'] === 'confirmed';
            if ($accepted) {
                $basis = $this->applicationBasis($locked, $record);
                if (! $basis || $basis->reason !== $locked->current_due_on?->toDateString()
                    || $record->contract_id !== $this->activeContract($locked)?->id
                    || ! $this->hasDocuments($record, null)) {
                    $this->reject('Căn cứ thời hạn, hợp đồng hoặc nhóm tệp đã thay đổi. Hãy trả hồ sơ để nộp phiên bản phù hợp.');
                }
                if ($record->authorization_decision_link_id) {
                    $this->authority($locked, $record->authorization_decision_link_id, self::REEXAM);
                }
                $this->event($locked, $actor, 'acceptance_request_received', [
                    'sequence_number' => $record->attempt_number, 'contract_id' => $record->contract_id,
                ], self::ACCEPTANCE);
            }
            $record->update([
                'inspection_outcome' => $accepted ? 'received' : 'returned', 'inspection_feedback' => $input['feedback'] ?? null,
                'inspected_by_user_id' => $actor->id, 'inspected_at' => now(),
            ]);
            $this->notices->toPrincipal(Notice::AcceptanceInspected, $locked, $record->id);
        });
    }

    public function applicationBasis(Project $project, Application $application): ?Event
    {
        return $project->lifecycleEvents()->where('event_type', 'acceptance_request_submitted')
            ->where('sequence_number', $application->attempt_number)->first();
    }

    public function council(Project $project, Application $application): ?Event
    {
        return $project->lifecycleEvents()->with('authorityDecision.decision')->where('event_type', 'acceptance_council_recorded')
            ->where('sequence_number', $application->attempt_number)->first();
    }

    public function recordAuthority(User $actor, Project $project, array $input, ?int $applicationId = null): void
    {
        $this->files->transaction(['document' => $input['file']], function (array $files) use ($actor, $project, $input, $applicationId) {
            $locked = $this->lock($actor, $project);
            $type = $applicationId ? self::COUNCIL : $input['purpose'];
            $application = $applicationId ? $this->requireReceived($locked, $applicationId) : null;
            if ($application && ($this->council($locked, $application) || $this->result($application))) {
                $this->reject('Hồ sơ đã có căn cứ hội đồng.');
            }
            $failedResult = null;
            if ($type === self::REEXAM) {
                $failedResult = $this->failedResult($locked);
                if ($input['issued_on'] < $failedResult->evaluated_on->toDateString()) {
                    $this->reject('Quyết định cho phép nghiệm thu lại phải căn cứ vào kết quả Không đạt đã ghi nhận.');
                }
                if ($locked->lifecycleEvents()->where('event_type', 'acceptance_reexam_authorized')->where('acceptance_result_id', $failedResult->id)->exists()) {
                    $this->reject('Kết quả này đã có quyết định cho phép nghiệm thu lại.');
                }
            }
            $document = ProjectDecision::create(Arr::only($input, ['decision_number', 'issuing_authority', 'subject', 'issued_on', 'effective_on'])
                + $files['document'] + ['decision_type' => $type, 'recorded_by_user_id' => $actor->id, 'recorded_at' => now()]);
            $link = $document->links()->create(['project_id' => $locked->id]);
            if ($application || $failedResult) {
                $this->event($locked, $actor, $application ? 'acceptance_council_recorded' : 'acceptance_reexam_authorized', [
                    'decision_link_id' => $link->id, 'acceptance_result_id' => $failedResult?->id, 'sequence_number' => $application?->attempt_number,
                ]);
            }
        });
    }

    public function schedule(User $actor, Project $project, int $appId, array $input): void
    {
        DB::transaction(function () use ($actor, $project, $appId, $input) {
            $locked = $this->lock($actor, $project);
            $record = $this->requireReceived($locked, $appId);
            $prior = $record->schedules()->latest('version_number')->first();
            $operation = $input['operation'];
            if ($this->result($record) || (int) $prior?->version_number !== (int) $input['expected_version']
                || ($operation === 'scheduled' && $prior && $prior->event_type !== 'cancelled')
                || ($operation !== 'scheduled' && (! $prior || $prior->event_type === 'cancelled'))) {
                $this->reject('Lịch hiện hành đã thay đổi hoặc hồ sơ đã có kết quả.');
            }
            $council = $this->council($locked, $record);
            $link = $this->authority($locked, (int) $council?->decision_link_id, self::COUNCIL);
            $time = $operation !== 'cancelled' ? CarbonImmutable::createFromFormat('Y-m-d\TH:i', $input['scheduled_at'])->second(0) : null;
            if ($time && $time->lt(now())) {
                $this->reject('Thời gian lịch mới phải từ thời điểm ghi nhận trở đi.');
            }
            $event = $record->schedules()->create([
                'council_decision_link_id' => $link->id, 'version_number' => (int) $prior?->version_number + 1,
                'event_type' => $operation, 'scheduled_at' => $time, 'location' => $time ? $input['location'] : null,
                'reason' => $input['reason'] ?? null, 'recorded_by_user_id' => $actor->id, 'recorded_at' => now(),
            ]);
            $this->inform($locked, Notice::AcceptanceScheduled, $event->id);
        });
    }

    public function recordResult(User $actor, Project $project, int $appId, array $input, ?int $resultId = null): void
    {
        $uploads = isset($input['evidence']) ? ['evidence' => $input['evidence']] : [];
        $this->files->transaction($uploads, function (array $files) use ($actor, $project, $appId, $input, $resultId) {
            $locked = $this->lock($actor, $project);
            $record = $this->requireReceived($locked, $appId);
            $draft = $resultId === null ? null : $record->results()->findOrFail($resultId);
            $current = $this->result($record);
            if ($current?->publication) {
                $this->reject('Kết quả đã công bố và bị khóa.');
            }
            if ($draft === null && ($current || empty($files['evidence']))) {
                $this->reject('Chỉ ghi nhận lần đầu khi hồ sơ chưa có kết quả và có chứng cứ.');
            }
            if ($draft !== null && (! $current?->is($draft) || ! $current->isEditableDraft())) {
                $this->reject('Chỉ có thể chỉnh sửa kết quả chưa công bố của lượt nghiệm thu hiện hành.');
            }

            $schedule = $this->validSchedule($locked, $record);
            if ((int) $input['expected_version'] !== (int) $current?->version_number
                || (int) $input['schedule_id'] !== $schedule->id
                || $input['evaluated_on'] < $schedule->scheduled_at->toDateString()) {
                $this->reject('Lịch hoặc kết quả đã đổi, hoặc ngày nghiệm thu chưa hợp lệ.');
            }
            $deadline = isset($input['finalization_due_at']) ? CarbonImmutable::createFromFormat('Y-m-d\TH:i', $input['finalization_due_at'])->second(0) : null;
            if ($deadline && $deadline->toDateString() < $input['evaluated_on']) {
                $this->reject('Hạn hoàn thiện phải từ ngày nghiệm thu trở đi.');
            }
            $values = [
                ...array_fill_keys(['classification', 'average_score', 'vote_count', 'feedback'], null),
                ...Arr::only($input, ['evaluated_on', 'result', 'classification', 'average_score', 'vote_count', 'conclusion', 'feedback', 'source_reference']),
                'acceptance_schedule_event_id' => $schedule->id, 'finalization_due_at' => $deadline,
                'recorded_by_user_id' => $actor->id, 'recorded_at' => now(),
            ];
            if ($draft) {
                $draft->update($values);
            } else {
                $draft = $record->results()->create(['version_number' => 1] + $values);
            }
            if (isset($files['evidence'])) {
                $draft->attachments()->create($files['evidence'] + [
                    'type' => 'council_evidence', 'uploaded_by_user_id' => $actor->id,
                    'upload_batch_id' => (string) \Illuminate\Support\Str::uuid(), 'status' => 'active', 'uploaded_at' => now(),
                ]);
            }
        });
    }

    public function publish(User $actor, Project $project, int $appId, int $resultId): void
    {
        DB::transaction(function () use ($actor, $project, $appId, $resultId) {
            $locked = $this->lock($actor, $project);
            $record = $this->requireReceived($locked, $appId);
            $current = $this->result($record);
            if ($current?->id !== $resultId || ! $current->isEditableDraft()
                || $current->acceptance_schedule_event_id !== $this->validSchedule($locked, $record)->id
                || ! $current->attachments()->where('status', 'active')->get()->contains(fn ($attachment) => Storage::disk('local')->exists($attachment->stored_path))) {
                $this->reject('Chỉ công bố kết quả chưa công bố có đủ căn cứ và chứng cứ.');
            }
            $current->publication()->create(['published_by_user_id' => $actor->id, 'published_at' => now()]);
            $event = $this->event($locked, $actor, 'acceptance_result_published', ['acceptance_result_id' => $current->id],
                $current->result === self::PASSED ? self::FINALIZATION : self::FAILED);
            $this->inform($locked, Notice::AcceptancePublished, $event->id);
        });
    }

    public function submitFinal(User $actor, Project $project, array $input): void
    {
        $this->files->transaction($input['files'], function (array $files) use ($actor, $project, $input) {
            $locked = $this->lock($actor, $project, 'submitProgress');
            $application = $this->latest($locked);
            $result = $this->passedResult($locked, $application);
            $previous = $this->finalizations($locked)->where('acceptance_result_id', $result->id)->latest('sequence_number')->first();
            if ($result->id !== (int) $input['result_id'] || (int) $previous?->id !== (int) $input['previous_submission_id']
                || ($previous && $previous->planReview?->event_type !== 'acceptance_finalization_returned')
                || $result->finalization_due_at?->isPast()) {
                $this->reject('Phiên bản kết quả đã đổi, đợt trước chưa được trả lại hoặc đã quá hạn hoàn thiện.');
            }
            $event = $this->event($locked, $actor, 'acceptance_finalization_submitted', [
                'acceptance_result_id' => $result->id,
                'sequence_number' => (int) $this->finalizations($locked)->max('sequence_number') + 1,
            ]);
            $this->documents($application, $actor, $files, $event);
            $this->notices->toVerifiedStaff(Notice::AcceptanceFinalSubmitted, $locked, $event->id);
        });
    }

    public function reviewFinal(User $actor, Project $project, int $submissionId, array $input): void
    {
        DB::transaction(function () use ($actor, $project, $submissionId, $input) {
            $locked = $this->lock($actor, $project);
            $application = $this->latest($locked);
            $result = $this->passedResult($locked, $application);
            $submission = $this->finalizations($locked)->findOrFail($submissionId);
            if ($submission->acceptance_result_id !== $result->id || $submission->planReview()->exists()
                || ! $this->hasDocuments($application, $submission->id)) {
                $this->reject('Đợt hoàn thiện đã xử lý, thiếu tệp hoặc thuộc kết quả đã bị thay thế.');
            }
            $confirmed = $input['outcome'] === 'confirmed';
            $event = $this->event($locked, $actor, $confirmed ? 'acceptance_finalization_accepted' : 'acceptance_finalization_returned', [
                'related_event_id' => $submission->id, 'acceptance_result_id' => $result->id, 'reason' => $input['feedback'] ?? null,
            ], $confirmed ? 'completed' : null, $confirmed);
            $this->inform($locked, Notice::AcceptanceFinalReviewed, $event->id);
        });
    }

    public function finalizations(Project $project): HasMany
    {
        return $project->lifecycleEvents()->where('event_type', 'acceptance_finalization_submitted');
    }

    public function close(User $actor, Project $project, array $input): void
    {
        DB::transaction(function () use ($actor, $project, $input) {
            $locked = $this->lock($actor, $project);
            $type = $input['closure'];
            if (! in_array($locked->lifecycle_stage, [ExecutionDocuments::IN_PROGRESS, self::ACCEPTANCE, self::FINALIZATION, self::FAILED], true)) {
                $this->reject('Chỉ ghi nhận đóng đề tài đã được cho phép thực hiện.');
            }
            $result = $type === 'closed_unsuccessful' ? $this->failedResult($locked) : null;
            $link = isset($input['decision_link_id']) ? $this->authority($locked, (int) $input['decision_link_id'], $type) : null;
            if ($result && (! $link || $link->decision->issued_on->lt($result->evaluated_on))) {
                $this->reject('Đóng do Không đạt cần liên kết văn bản hợp lệ ban hành từ ngày nghiệm thu.');
            }
            $reason = $input['reason'].($link ? '' : "\nCăn cứ: ".$input['authority_reference']);
            $event = $this->event($locked, $actor, $type, ['decision_link_id' => $link?->id,
                'acceptance_result_id' => $result?->id, 'reason' => $reason], $type, true);
            $this->inform($locked, Notice::AcceptanceClosed, $event->id);
        });
    }

    private function lock(User $actor, Project $project, string $ability = 'manageExecutionDocuments'): Project
    {
        $locked = Project::query()->lockForUpdate()->findOrFail($project->id);
        Gate::forUser($actor)->authorize($ability, $locked);
        if ($locked->closed_at) {
            $this->reject('Đề tài đã kết thúc.');
        }

        return $locked;
    }

    private function requireApplication(Project $project, int $id): Application
    {
        $application = $project->acceptanceRequests()->findOrFail($id);
        if ($this->latest($project)?->id !== $application->id) {
            $this->reject('Chỉ xử lý hồ sơ nghiệm thu hiện hành.');
        }

        return $application;
    }

    private function requireReceived(Project $project, int $id): Application
    {
        $application = $this->requireApplication($project, $id);
        if ($application->inspection_outcome !== 'received') {
            $this->reject('Cần tiếp nhận hồ sơ trước khi xử lý hội đồng.');
        }

        return $application;
    }

    private function validSchedule(Project $project, Application $record): ProjectAcceptanceScheduleEvent
    {
        $schedule = $record->schedules()->latest('version_number')->first();
        if (! $schedule || $schedule->event_type === 'cancelled' || ! $schedule->scheduled_at || $schedule->scheduled_at->isFuture()
            || $schedule->council_decision_link_id !== $this->council($project, $record)?->decision_link_id) {
            $this->reject('Cần lịch nghiệm thu hiện hành đã đến thời điểm tổ chức và đúng quyết định hội đồng.');
        }
        $this->authority($project, $schedule->council_decision_link_id, self::COUNCIL);

        return $schedule;
    }

    private function authority(Project $project, int $id, string $type): ProjectDecisionProject
    {
        $link = $project->assignmentLinks()->with('decision')->find($id);
        if (! $link || $link->decision->decision_type !== $type || $link->decision->issued_on->isFuture()
            || $link->decision->effective_on?->isFuture() || ! Storage::disk('local')->exists($link->decision->stored_path)) {
            $this->reject('Cần văn bản đúng loại, đúng đề tài, có tệp và đang có hiệu lực.');
        }

        return $link;
    }

    private function failedResult(Project $project): Result
    {
        $result = $this->result($this->latest($project));
        if ($project->lifecycle_stage !== self::FAILED || $result?->result !== self::NOT_PASSED || ! $result->publication) {
            $this->reject('Cần kết quả Không đạt hiện hành đã công bố.');
        }

        return $result;
    }

    private function passedResult(Project $project, ?Application $application): Result
    {
        $result = $this->result($application);
        if ($project->lifecycle_stage !== self::FINALIZATION || $result?->result !== self::PASSED || ! $result->publication) {
            $this->reject('Cần kết quả Đạt hiện hành đã công bố.');
        }

        return $result;
    }

    private function documents(Application $application, User $actor, array $files, ?Event $submission = null): void
    {
        foreach ($files as $type => $file) {
            $application->documents()->create($file + [
                'document_type' => $type, 'title' => $type === 'report' ? 'Báo cáo' : 'Sản phẩm',
                'finalization_submission_event_id' => $submission?->id,
                'uploaded_by_user_id' => $actor->id, 'uploaded_at' => now(),
            ]);
        }
    }

    private function hasDocuments(Application $application, ?int $submission): bool
    {
        $documents = $application->documents()->where('finalization_submission_event_id', $submission)->get()->keyBy('document_type');
        foreach (['report', 'product'] as $type) {
            if (! isset($documents[$type]) || ! Storage::disk('local')->exists($documents[$type]->stored_path)) {
                return false;
            }
        }

        return true;
    }

    private function event(Project $project, User $actor, string $type, array $data, ?string $stage = null, bool $closed = false): Event
    {
        $event = $project->lifecycleEvents()->create($data + [
            'event_type' => $type, 'from_stage' => $project->lifecycle_stage, 'to_stage' => $stage ?? $project->lifecycle_stage,
            'changed_by_user_id' => $actor->id, 'occurred_at' => now(),
        ]);
        if ($stage !== null) {
            $project->forceFill(['lifecycle_stage' => $stage] + ($closed ? ['closed_at' => now()] : []))->save();
        }

        return $event;
    }

    private function supervisor(Project $project, Notice $notice, int $source): void
    {
        $lecturer = $project->supervisorLecturer;
        if ($lecturer->role === UserRole::Lecturer && $lecturer->approved_at && $lecturer->hasVerifiedEmail()) {
            $this->notices->record($lecturer, new InAppEventNotification($notice, $source, $project->id));
        }
    }

    private function inform(Project $project, Notice $notice, int $source): void
    {
        $this->notices->toPrincipal($notice, $project, $source);
        $this->supervisor($project, $notice, $source);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['acceptance' => $message]);
    }
}
