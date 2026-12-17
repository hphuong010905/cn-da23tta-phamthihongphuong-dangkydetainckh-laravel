<?php

namespace App\Services\Projects;

use App\Enums\InAppNotificationType;
use App\Enums\PostReviewInspectionOutcome;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectContract;
use App\Models\ProjectDecision;
use App\Models\ProjectDecisionProject;
use App\Models\ProjectLifecycleEvent;
use App\Models\ProjectPostReviewInspection;
use App\Models\ProjectReviewResult;
use App\Models\User;
use App\Notifications\InAppEventNotification;
use App\Services\Notifications\InAppNotificationPublisher;
use App\Support\PostReviewWorkflow;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ExecutionDocuments
{
    public const IN_PROGRESS = 'in_progress';

    private const DECISION_FIELDS = ['decision_number', 'subject', 'issuing_authority', 'issued_on', 'effective_on'];
    private const CONTRACT_FIELDS = ['contract_number', 'contract_title', 'signed_on', 'research_start_on', 'research_due_on'];

    public function __construct(
        private PostReviewWorkflow $reviews,
        private InAppNotificationPublisher $notifications,
    ) {}

    /** @return array{result: ProjectReviewResult, documentId: int, inspection: ?ProjectPostReviewInspection}|null */
    public function basis(Project $project): ?array
    {
        $result = $this->reviews->latestResult($project);
        if (! $this->reviews->isPublishedPass($project, $result)) {
            return null;
        }

        $publication = $result->publication;
        if ($publication->completion_not_required_at !== null) {
            if ($publication->completion_not_required_by_user_id && filled($publication->completion_not_required_basis)
                && $project->documents()->whereKey($result->reviewed_document_id)->exists()
                && $project->postReviewRequests()->where('basis_review_result_id', $result->id)
                    ->whereNull('superseded_at')->doesntExist()) {
                return ['result' => $result, 'documentId' => $result->reviewed_document_id, 'inspection' => null];
            }

            return null;
        }

        $requests = $project->postReviewRequests()
            ->where('basis_review_result_id', $result->id)->whereNull('superseded_at')->get();
        $request = $requests->count() === 1 ? $requests->first() : null;
        if (! $request || ! $this->reviews->isCurrent($project, $request, $result)) {
            return null;
        }

        $submission = $this->reviews->attempts($request)->with('inspection')
            ->orderByDesc('attempt_number')->orderByDesc('id')->first();
        if ($submission?->project_post_review_request_id !== $request->id
            || $submission->inspection?->outcome !== PostReviewInspectionOutcome::Accepted
            || $submission->inspection->content_matches_file !== true
            || ! $project->documents()->whereKey($submission->project_document_id)->exists()) {
            return null;
        }

        return ['result' => $result, 'documentId' => $submission->project_document_id, 'inspection' => $submission->inspection];
    }

    public function assignment(Project $project, bool $effectiveOnly = true): ?ProjectDecisionProject
    {
        $today = today()->toDateString();

        return $project->assignmentLinks()->with('decision')
            ->whereHas('decision', function ($query) use ($today, $effectiveOnly) {
                $query->where('decision_type', ProjectDecision::ASSIGNMENT);
                if ($effectiveOnly) {
                    $query->whereDate('issued_on', '<=', $today)
                        ->where(fn ($dates) => $dates->whereNull('effective_on')->orWhereDate('effective_on', '<=', $today));
                }
            })->latest('id')->first();
    }

    public function currentContract(Project $project, ?ProjectDecisionProject $assignment): ?ProjectContract
    {
        if (! $assignment) {
            return null;
        }

        return $project->contracts()->where('assignment_link_id', $assignment->id)
            ->whereDate('signed_on', '<=', today()->toDateString())->latest('id')->first();
    }

    public function recordDecision(User $staff, array $data): ProjectDecision
    {
        return $this->storeFile($data['file'], function (array $file) use ($staff, $data) {
            $ids = array_map('intval', $data['project_ids']);
            sort($ids, SORT_NUMERIC);
            $projects = [];
            foreach ($ids as $id) {
                $projects[] = $this->lockProject($id);
            }

            $links = [];
            foreach ($projects as $project) {
                if ($this->assignment($project, false)) {
                    $this->reject('Đề tài đã có quyết định giao nhiệm vụ.');
                }
                $basis = $this->requireBasis($project);
                $links[] = ($data['dates'][$project->id] ?? []) + [
                    'project_id' => $project->id,
                    'approved_document_id' => $basis['documentId'],
                ];
            }

            $decision = ProjectDecision::create(Arr::only($data, self::DECISION_FIELDS) + $file + [
                'decision_type' => ProjectDecision::ASSIGNMENT,
                'recorded_by_user_id' => $staff->id,
                'recorded_at' => now(),
            ]);
            $decision->links()->createMany($links);

            return $decision;
        });
    }

    public function recordContract(User $staff, Project $project, array $data): ProjectContract
    {
        return $this->storeFile($data['file'], function (array $file) use ($staff, $project, $data) {
            $locked = $this->lockProject($project->id);
            $assignment = $this->requireAssignment($locked, (int) $data['assignment_link_id']);
            if ($locked->contracts()->where('assignment_link_id', $assignment->id)->exists()) {
                $this->reject('Quyết định này đã có hợp đồng đã ký.');
            }

            return $locked->contracts()->create(Arr::only($data, self::CONTRACT_FIELDS) + $file + [
                'assignment_link_id' => $assignment->id,
                'recorded_by_user_id' => $staff->id,
                'recorded_at' => now(),
            ]);
        });
    }

    public function decisionLocked(ProjectDecision $decision): bool
    {
        return $decision->links()->whereNotNull('published_at')->exists()
            || ProjectDecision::query()->where('supersedes_decision_id', $decision->id)->exists()
            || ProjectLifecycleEvent::query()->where('event_type', ProjectLifecycleEvent::EXECUTION_STARTED)
                ->whereIn('assignment_link_id', $decision->links()->select('id'))->exists();
    }

    public function contractLocked(Project $project, ProjectContract $contract): bool
    {
        return $contract->published_at !== null
            || $project->lifecycleEvents()->where('event_type', ProjectLifecycleEvent::EXECUTION_STARTED)
                ->where('contract_id', $contract->id)->exists();
    }

    public function updateDecision(ProjectDecision $decision, array $data): void
    {
        // This set is fixed at recording time. Publication and execution lock the same project rows.
        $projectIds = $decision->links()->orderBy('project_id')->pluck('project_id');
        DB::transaction(function () use ($decision, $data, $projectIds) {
            foreach ($projectIds as $projectId) {
                $this->lockProject($projectId);
            }
            if ($this->decisionLocked($decision)) {
                $this->reject('Quyết định đã công bố, đã dùng làm căn cứ hoặc thuộc lịch sử nên không thể chỉnh sửa.');
            }
            if (array_diff(array_keys($data['dates'] ?? []), $projectIds->all()) !== []) {
                $this->reject('Chỉ chỉnh sửa ngày của các đề tài đã liên kết với quyết định.');
            }

            $decision->update(Arr::only($data, self::DECISION_FIELDS) + ['effective_on' => null]);
            foreach ($data['dates'] ?? [] as $projectId => $dates) {
                $decision->links()->where('project_id', $projectId)->update($dates);
            }
        });
    }

    public function updateContract(Project $project, int $contractId, array $data): void
    {
        DB::transaction(function () use ($project, $contractId, $data) {
            $locked = $this->lockProject($project->id);
            $contract = $locked->contracts()->findOrFail($contractId);
            $assignment = $this->assignment($locked);
            if ($this->contractLocked($locked, $contract) || $this->currentContract($locked, $assignment)?->id !== $contract->id) {
                $this->reject('Hợp đồng đã công bố, đã dùng làm căn cứ hoặc thuộc lịch sử nên không thể chỉnh sửa.');
            }

            $contract->update(Arr::only($data, self::CONTRACT_FIELDS) + [
                'research_start_on' => null,
                'research_due_on' => null,
            ]);
        });
    }

    public function publishDecision(User $staff, Project $project, int $linkId): void
    {
        DB::transaction(function () use ($staff, $project, $linkId) {
            $locked = $this->lockProject($project->id);
            $link = $locked->assignmentLinks()->findOrFail($linkId);
            $assignment = $this->requireAssignment($locked, $link->id);
            $this->publish($staff, $locked, $assignment, $assignment->decision, InAppNotificationType::AssignmentPublished);
        });
    }

    public function publishContract(User $staff, Project $project, int $contractId): void
    {
        DB::transaction(function () use ($staff, $project, $contractId) {
            $locked = $this->lockProject($project->id);
            $candidate = $locked->contracts()->findOrFail($contractId);
            $assignment = $this->requireAssignment($locked, (int) $candidate->assignment_link_id);
            $contract = $this->currentContract($locked, $assignment);
            if ($contract?->id !== $candidate->id) {
                $this->reject('Hợp đồng này không phải văn bản hiện hành hoặc chưa có hiệu lực.');
            }
            $this->publish($staff, $locked, $contract, $contract, InAppNotificationType::ContractPublished);
        });
    }

    public function start(User $staff, Project $project, array $data): void
    {
        DB::transaction(function () use ($staff, $project, $data) {
            $locked = $this->lockProject($project->id);
            if (! $this->canStart($locked)) {
                $this->reject('Đề tài đã được xác nhận thực hiện hoặc đang ở giai đoạn không cho phép thao tác này.');
            }

            $basis = $this->requireBasis($locked);
            if ((int) $data['review_result_id'] !== $basis['result']->id) {
                $this->reject('Kết quả xét duyệt đã thay đổi. Vui lòng tải lại trang.');
            }
            $assignment = $this->requireAssignment($locked, (int) $data['assignment_link_id'], $basis);
            $contract = $this->currentContract($locked, $assignment);
            if ($contract?->id !== (int) $data['contract_id']) {
                $this->reject('Phải có hợp đồng đã ký đang hiệu lực và gắn với đúng quyết định giao nhiệm vụ.');
            }
            foreach ([$assignment->decision, $contract] as $document) {
                if (! Storage::disk('local')->exists($document->stored_path)) {
                    $this->reject('Không tìm thấy tệp văn bản làm căn cứ.');
                }
            }

            $reason = $data['reason'] ?? null;
            $this->checkDate($data['execution_started_on'], $assignment->assigned_start_on, $contract->research_start_on, $reason, 'ngày bắt đầu');
            $this->checkDate($data['current_due_on'], $assignment->assigned_due_on, $contract->research_due_on, $reason, 'hạn thực hiện');

            $event = $locked->lifecycleEvents()->create([
                'event_type' => ProjectLifecycleEvent::EXECUTION_STARTED,
                'from_stage' => $locked->lifecycle_stage,
                'to_stage' => self::IN_PROGRESS,
                'review_result_id' => $basis['result']->id,
                'inspection_id' => $basis['inspection']?->id,
                'assignment_link_id' => $assignment->id,
                'contract_id' => $contract->id,
                'changed_by_user_id' => $staff->id,
                'reason' => $reason,
                'occurred_at' => now(),
            ]);
            $locked->forceFill([
                'lifecycle_stage' => self::IN_PROGRESS,
                'execution_started_on' => $data['execution_started_on'],
                'original_due_on' => $data['current_due_on'],
                'current_due_on' => $data['current_due_on'],
            ])->save();

            $this->notify($locked, InAppNotificationType::ExecutionStarted, $event->id);
        });
    }

    public function canStart(Project $project): bool
    {
        return in_array($project->lifecycle_stage, [null, 'registration', 'post_review_completion', 'ready_for_execution'], true)
            && ! $project->execution_started_on && ! $project->closed_at
            && $project->lifecycleEvents()->where('event_type', ProjectLifecycleEvent::EXECUTION_STARTED)->doesntExist();
    }

    private function checkDate(
        string $selected,
        ?CarbonInterface $decision,
        ?CarbonInterface $contract,
        ?string $reason,
        string $label,
    ): void {
        $dates = array_values(array_unique(array_filter([$decision?->toDateString(), $contract?->toDateString()])));
        if ($dates !== [] && ! in_array($selected, $dates, true)) {
            $this->reject('Giá trị '.$label.' phải căn cứ vào một trong các văn bản đang hiệu lực.');
        }
        if (count($dates) !== 1 && blank($reason)) {
            $this->reject('Vui lòng ghi căn cứ và lý do chọn '.$label.' khi hai văn bản không thống nhất hoặc chưa ghi ngày.');
        }
    }

    private function lockProject(int $id): Project
    {
        $project = Project::query()->lockForUpdate()->findOrFail($id);
        if ($project->closed_at || in_array($project->lifecycle_stage,
            [ProjectAcceptance::ACCEPTANCE, ProjectAcceptance::FINALIZATION, ProjectAcceptance::FAILED], true)) {
            $this->reject('Đề tài đang nghiệm thu hoặc đã kết thúc.');
        }

        return $project;
    }

    private function requireBasis(Project $project): array
    {
        return $this->basis($project) ?? $this->reject('Đề tài chưa có kết quả Đạt đã công bố và căn cứ hoàn thiện hợp lệ.');
    }

    private function requireAssignment(Project $project, int $id, ?array $basis = null): ProjectDecisionProject
    {
        $assignment = $this->assignment($project);
        if ($assignment?->id !== $id) {
            $this->reject('Quyết định giao nhiệm vụ không đúng đề tài hoặc chưa có hiệu lực.');
        }

        if ($assignment->approved_document_id !== ($basis ?? $this->requireBasis($project))['documentId']) {
            $this->reject('Thuyết minh gắn với quyết định không còn là căn cứ được chấp nhận.');
        }

        return $assignment;
    }

    private function publish(
        User $staff,
        Project $project,
        ProjectDecisionProject|ProjectContract $record,
        ProjectDecision|ProjectContract $document,
        InAppNotificationType $event,
    ): void {
        if ($record->published_at !== null) {
            $this->reject('Văn bản đã được công bố cho đề tài này.');
        }
        if (! Storage::disk('local')->exists($document->stored_path)) {
            $this->reject('Không tìm thấy tệp văn bản để công bố.');
        }

        $record->update(['published_at' => now(), 'published_by_user_id' => $staff->id]);
        $this->notify($project, $event, $record->id);
    }

    private function notify(Project $project, InAppNotificationType $type, int $id): void
    {
        $this->notifications->toPrincipal($type, $project, $id);
        $lecturer = $project->supervisorLecturer;
        if ($lecturer->role === UserRole::Lecturer && $lecturer->approved_at && $lecturer->hasVerifiedEmail()) {
            $this->notifications->record($lecturer, new InAppEventNotification($type, $id, $project->id));
        }
    }

    private function storeFile(UploadedFile $file, Closure $save): mixed
    {
        $disk = Storage::disk('local');
        $name = Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
        $path = 'execution-documents/'.$name;
        try {
            if ($file->storeAs('execution-documents', $name, 'local') !== $path) {
                $this->reject('Không thể lưu tệp văn bản. Vui lòng thử lại.');
            }

            return DB::transaction(fn () => $save([
                'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                'stored_path' => $path,
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
            ]));
        } catch (Throwable $error) {
            try {
                if (! $disk->delete($path) && $disk->exists($path)) {
                    report(new \RuntimeException('Không thể dọn tệp văn bản BE-05 sau khi giao dịch thất bại.'));
                }
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }
            throw $error;
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['execution' => $message]);
    }
}
