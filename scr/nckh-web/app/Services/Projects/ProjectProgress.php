<?php

namespace App\Services\Projects;

use App\Enums\InAppNotificationType as Notice;
use App\Enums\UserRole;
use App\Models\ProgressReportPeriod;
use App\Models\Project;
use App\Models\ProjectLifecycleEvent as Event;
use App\Models\ProjectMilestone;
use App\Models\ProjectProgressReport;
use App\Models\User;
use App\Notifications\InAppEventNotification;
use App\Services\Notifications\InAppNotificationPublisher;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProjectProgress
{
    public const CONFIRMED = 'confirmed';
    public const RETURNED = 'returned';
    public const RECEIVED = 'received';
    public const AWAITING_LECTURER = 'awaiting_lecturer';
    public const AWAITING_STAFF = 'awaiting_staff';
    public const MILESTONE_STATUSES = [
        'not_started' => 'Chưa bắt đầu', 'in_progress' => 'Đang thực hiện', 'completed' => 'Hoàn thành',
    ];

    public function __construct(private InAppNotificationPublisher $notifications) {}

    public function execution(Project $project): ?Event
    {
        if ($project->lifecycle_stage !== ExecutionDocuments::IN_PROGRESS || $project->closed_at
            || ! $project->execution_started_on || ! $project->current_due_on
            || $project->current_due_on->lt($project->execution_started_on)) {
            return null;
        }

        return $project->lifecycleEvents()->with('assignment')->where('event_type', Event::EXECUTION_STARTED)
            ->whereNotNull('contract_id')->first();
    }

    public function plans(Project $project)
    {
        return $project->lifecycleEvents()->where('event_type', Event::PLAN_SUBMITTED)->orderByDesc('sequence_number');
    }

    public function activePlan(Project $project): ?Event
    {
        return $this->plans($project)->whereHas('planReview', fn ($q) => $q->where('event_type', Event::PLAN_CONFIRMED))->first();
    }

    public function submitPlan(User $actor, Project $project, array $data): void
    {
        DB::transaction(function () use ($actor, $project, $data) {
            [$locked, $execution] = $this->lock($project);
            $prior = $this->plans($locked)->with('planReview')->first();
            if ((int) $data['previous_plan_id'] !== (int) $prior?->id || ($prior && ! $prior->planReview)) {
                $this->reject('Đã có kế hoạch chờ xem xét hoặc phiên bản đã thay đổi. Vui lòng tải lại trang.');
            }
            $documentId = $execution->assignment?->approved_document_id;
            if ($execution->assignment?->project_id !== $locked->id || ! $documentId
                || $locked->documents()->whereKey($documentId)->doesntExist()) {
                $this->reject('Thiếu bản thuyết minh đã được duyệt trong căn cứ cho phép thực hiện.');
            }

            $plan = $this->event($locked, $actor, Event::PLAN_SUBMITTED, [
                'assignment_link_id' => $execution->assignment_link_id,
                'sequence_number' => (int) $prior?->sequence_number + 1,
            ]);
            foreach ($data['milestones'] as $index => $row) {
                if ($row['planned_start_on'] < $locked->execution_started_on->toDateString()
                    || $row['planned_due_on'] > $locked->current_due_on->toDateString()) {
                    $this->reject('Ngày của từng mốc phải nằm trong thời gian thực hiện đề tài.');
                }
                $plan->milestones()->create($row + [
                    'project_id' => $locked->id, 'baseline_document_id' => $documentId,
                    'sequence_number' => $index + 1, 'created_by_user_id' => $actor->id,
                ]);
            }

            $this->supervisor($locked, Notice::PlanSubmitted, $plan->id);
        });
    }

    public function reviewPlan(User $actor, Project $project, int $id, array $data): void
    {
        DB::transaction(function () use ($actor, $project, $id, $data) {
            [$locked] = $this->lock($project);
            $plan = $this->plans($locked)->findOrFail($id);
            if ($plan->planReview()->exists() || $this->plans($locked)->first()?->id !== $plan->id) {
                $this->reject('Đợt kế hoạch này đã có kết luận.');
            }
            $decision = $this->event($locked, $actor,
                $data['outcome'] === self::CONFIRMED ? Event::PLAN_CONFIRMED : Event::PLAN_RETURNED, [
                    'related_event_id' => $plan->id, 'reason' => $data['feedback'] ?? null,
                ]);
            $this->notifications->toPrincipal(Notice::PlanReviewed, $locked, $decision->id);
        });
    }

    public function submitUpdate(User $actor, Project $project, int $milestone, array $data): void
    {
        $this->withFile($data['file'] ?? null, function (array $file) use ($actor, $project, $milestone, $data) {
            [$locked] = $this->lock($project);
            $row = $this->milestone($locked, $milestone);
            if ($row->plan_submission_event_id !== $this->activePlan($locked)?->id) {
                $this->reject('Chỉ cập nhật mốc thuộc kế hoạch đang hiệu lực.');
            }
            $update = $row->updates()->create(Arr::only($data, ['reported_status', 'achieved_results', 'difficulties', 'next_actions']) + $file + [
                'updated_by_user_id' => $actor->id, 'reported_at' => now(),
            ]);
            $this->supervisor($locked, Notice::MilestoneUpdated, $update->id);
        });
    }

    public function reviewUpdate(User $actor, Project $project, int $milestone, int $update, array $data): void
    {
        DB::transaction(function () use ($actor, $project, $milestone, $update, $data) {
            [$locked] = $this->lock($project);
            $entry = $this->milestone($locked, $milestone)->updates()->findOrFail($update);
            if ($entry->reviewed_at) {
                $this->reject('Lượt cập nhật này đã được xem xét.');
            }
            $entry->update([
                'reviewed_at' => now(), 'reviewed_by_user_id' => $actor->id, 'review_outcome' => $data['outcome'],
                'supervisor_feedback' => $data['feedback'] ?? null,
            ]);
            $this->notifications->toPrincipal(Notice::MilestoneReviewed, $locked, $entry->id);
        });
    }

    public function months(Project $project): iterable
    {
        $start = $project->execution_started_on->toImmutable();
        $end = $project->current_due_on->toImmutable();
        for ($month = $start->startOfMonth(), $number = 1; $month->lte($end); $month = $month->addMonth(), $number++) {
            yield $month->format('Y-m') => [
                'period_number' => $number,
                'period_name' => 'Tháng '.$month->format('m/Y'),
                'period_start_on' => $month->max($start)->toDateString(),
                'period_end_on' => $month->endOfMonth()->min($end)->toDateString(),
            ];
        }
    }

    public function periodSuggestions(Project $project, iterable $existing): array
    {
        $covered = collect($existing)->sortBy('period_start_on');
        $numbers = $covered->pluck('period_number');
        $months = iterator_to_array($this->months($project));
        $next = max(count($months), (int) $numbers->max()) + 1;
        $suggestions = [];
        foreach ($months as $key => $window) {
            $cursor = CarbonImmutable::parse($window['period_start_on']);
            $end = CarbonImmutable::parse($window['period_end_on']);
            $gaps = [];
            foreach ($covered as $period) {
                if ($period->period_end_on->lt($cursor) || $period->period_start_on->gt($end)) {
                    continue;
                }
                if ($period->period_start_on->gt($cursor)) {
                    $gaps[] = [$cursor, $period->period_start_on->toImmutable()->subDay()];
                }
                $cursor = $period->period_end_on->toImmutable()->addDay();
            }
            if ($cursor->lte($end)) {
                $gaps[] = [$cursor, $end];
            }
            foreach ($gaps as [$from, $to]) {
                $full = $from->toDateString() === $window['period_start_on'] && $to->eq($end);
                $suggestions[$full ? $key : $from->toDateString()] = [
                    'period_number' => $full && ! $numbers->contains($window['period_number']) ? $window['period_number'] : $next++,
                    'period_name' => $window['period_name'].($full ? '' : ' · Bổ sung'),
                    'period_start_on' => $from->toDateString(),
                    'period_end_on' => $to->toDateString(),
                ];
            }
        }

        return $suggestions;
    }

    public function createPeriod(User $actor, Project $project, array $data): void
    {
        DB::transaction(function () use ($actor, $project, $data) {
            [$locked] = $this->lock($project);
            $window = $this->periodSuggestions($locked, $locked->progressPeriods()->get())[$data['month']] ?? null;
            if (! $window) {
                $this->reject('Kỳ này đã được tạo hoặc nằm ngoài thời gian thực hiện.');
            }
            $due = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['due_at'])->second(0);
            if ($due->lt(now()) || $due->toDateString() < $window['period_start_on']) {
                $this->reject('Hạn nộp phải còn hiệu lực và từ ngày bắt đầu kỳ trở đi.');
            }
            $locked->progressPeriods()->create($window + [
                'due_at' => $due, 'instructions' => $data['instructions'] ?? null, 'created_by_user_id' => $actor->id,
            ]);
        });
    }

    public function publishPeriod(User $actor, Project $project, int $id): void
    {
        DB::transaction(function () use ($actor, $project, $id) {
            [$locked] = $this->lock($project);
            $period = $locked->progressPeriods()->findOrFail($id);
            if ($period->published_at || $period->cancelled_at || $period->due_at->lt(now())) {
                $this->reject('Kỳ đã công bố, đã hủy hoặc đã quá hạn.');
            }
            $period->update(['published_at' => now(), 'published_by_user_id' => $actor->id]);
            $this->notifications->toPrincipal(Notice::ProgressPeriodPublished, $locked, $period->id);
            $this->supervisor($locked, Notice::ProgressPeriodPublished, $period->id);
        });
    }

    public function cancelPeriod(User $actor, Project $project, int $id, string $reason): void
    {
        DB::transaction(function () use ($actor, $project, $id, $reason) {
            [$locked] = $this->lock($project);
            $period = $locked->progressPeriods()->findOrFail($id);
            if ($period->cancelled_at) {
                $this->reject('Kỳ báo cáo đã được hủy.');
            }
            $period->update(['cancelled_at' => now(), 'cancelled_by_user_id' => $actor->id, 'cancellation_reason' => $reason]);
            if ($period->published_at) {
                $this->notifications->toPrincipal(Notice::ProgressPeriodCancelled, $locked, $period->id);
                $this->supervisor($locked, Notice::ProgressPeriodCancelled, $period->id);
            }
        });
    }

    public function reportStatus(?ProjectProgressReport $report): string
    {
        $reviews = $report?->reviews->keyBy('reviewer_role');
        $staff = $reviews?->get(UserRole::SchoolStaff->value);
        $lecturer = $reviews?->get(UserRole::Lecturer->value);

        return $staff?->outcome ?? match ($lecturer?->outcome) {
            self::RETURNED => self::RETURNED,
            self::CONFIRMED => self::AWAITING_STAFF,
            default => self::AWAITING_LECTURER,
        };
    }

    public function reportOpen(ProgressReportPeriod $period, ?ProjectProgressReport $latest): bool
    {
        return $period->published_at && ! $period->cancelled_at && ! $period->due_at->lt(now())
            && (! $latest || $this->reportStatus($latest) === self::RETURNED);
    }

    public function submitReport(User $actor, Project $project, int $id, array $data): void
    {
        $this->withFile($data['file'], function (array $file) use ($actor, $project, $id, $data) {
            [$locked] = $this->lock($project);
            $period = $locked->progressPeriods()->findOrFail($id);
            $latest = $period->reports()->with('reviews')->orderByDesc('attempt_number')->first();
            if (! $this->reportOpen($period, $latest) || (int) $data['previous_report_id'] !== (int) $latest?->id) {
                $this->reject('Kỳ chưa mở, đã hủy, đã quá hạn hoặc lượt hiện tại chưa được trả lại.');
            }
            $plan = $this->activePlan($locked);
            if (! $plan || $plan->id !== (int) $data['plan_id']) {
                $this->reject('Kế hoạch hiệu lực đã thay đổi hoặc chưa có. Vui lòng kiểm tra lại.');
            }

            $report = $period->reports()->create(Arr::only($data, ['summary', 'uncompleted_explanation', 'proposals']) + $file + [
                'attempt_number' => (int) $latest?->attempt_number + 1, 'plan_submission_event_id' => $plan->id,
                'submitted_by_user_id' => $actor->id, 'submitted_at' => now(),
            ]);
            $milestones = $plan->milestones()->with('latestUpdate')->orderBy('sequence_number')->get();
            foreach ($milestones as $milestone) {
                $update = $milestone->latestUpdate;
                $report->items()->create([
                    'project_milestone_id' => $milestone->id, 'milestone_update_id' => $update?->id,
                    'planned_work_snapshot' => [
                        'sequence' => $milestone->sequence_number, 'title' => $milestone->title,
                        'description' => $milestone->description, 'expected_output' => $milestone->expected_output,
                        'start' => $milestone->planned_start_on->toDateString(), 'due' => $milestone->planned_due_on->toDateString(),
                        'difficulties' => $update?->difficulties, 'next_actions' => $update?->next_actions,
                    ],
                    'execution_status' => $update?->reported_status ?? 'not_started',
                    'achieved_output' => $update?->achieved_results,
                ]);
            }
            $this->supervisor($locked, Notice::ProgressReportSubmitted, $report->id);
        });
    }

    public function reviewReport(User $actor, Project $project, int $periodId, int $reportId, array $data): void
    {
        DB::transaction(function () use ($actor, $project, $periodId, $reportId, $data) {
            [$locked] = $this->lock($project);
            $period = $locked->progressPeriods()->findOrFail($periodId);
            $report = $period->reports()->with('reviews')->findOrFail($reportId);
            $staff = $actor->role === UserRole::SchoolStaff;
            $expected = $staff ? self::AWAITING_STAFF : self::AWAITING_LECTURER;
            if (! $period->published_at || $period->cancelled_at || $report->id !== $period->reports()->orderByDesc('attempt_number')->value('id')
                || $this->reportStatus($report) !== $expected) {
                $this->reject('Lượt báo cáo đã đổi, đã xử lý hoặc chưa đến bước xử lý của bạn.');
            }
            $review = $report->reviews()->create([
                'reviewer_user_id' => $actor->id, 'reviewer_role' => $actor->role->value,
                'outcome' => $staff && $data['outcome'] === self::CONFIRMED ? self::RECEIVED : $data['outcome'],
                'feedback' => $data['feedback'] ?? null, 'reviewed_at' => now(),
            ]);
            $this->notifications->toPrincipal(Notice::ProgressReportReviewed, $locked, $review->id);
            if (! $staff && $data['outcome'] === self::CONFIRMED) {
                $this->notifications->toVerifiedStaff(Notice::ProgressReportReady, $locked, $review->id);
            }
        });
    }

    public function milestone(Project $project, int $id): ProjectMilestone
    {
        return ProjectMilestone::query()->where('project_id', $project->id)->findOrFail($id);
    }

    private function event(Project $project, User $actor, string $type, array $data): Event
    {
        return $project->lifecycleEvents()->create($data + [
            'event_type' => $type, 'from_stage' => $project->lifecycle_stage, 'to_stage' => $project->lifecycle_stage,
            'changed_by_user_id' => $actor->id, 'occurred_at' => now(),
        ]);
    }

    /** @return array{Project, Event} */
    private function lock(Project $project): array
    {
        $locked = Project::query()->lockForUpdate()->findOrFail($project->id);
        $event = $this->execution($locked) ?? $this->reject('Đề tài chưa được xác nhận cho phép thực hiện hoặc đã kết thúc.');

        return [$locked, $event];
    }

    private function supervisor(Project $project, Notice $type, int $source): void
    {
        $lecturer = $project->supervisorLecturer;
        if ($lecturer->role === UserRole::Lecturer && $lecturer->approved_at && $lecturer->hasVerifiedEmail()) {
            $this->notifications->record($lecturer, new InAppEventNotification($type, $source, $project->id));
        }
    }

    private function withFile(?UploadedFile $file, Closure $handle): void
    {
        if (! $file) {
            DB::transaction(fn () => $handle([]));

            return;
        }
        $disk = Storage::disk('local');
        $name = Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
        $path = 'progress/'.$name;
        try {
            if ($file->storeAs('progress', $name, 'local') !== $path) {
                $this->reject('Không lưu được tệp tiến độ.');
            }
            DB::transaction(fn () => $handle([
                'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                'stored_path' => $path, 'mime_type' => $file->getMimeType(), 'size_bytes' => $file->getSize(),
            ]));
        } catch (Throwable $error) {
            try {
                if (! $disk->delete($path) && $disk->exists($path)) {
                    report(new \RuntimeException('Không dọn được tệp tiến độ sau khi giao dịch thất bại.'));
                }
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }
            throw $error;
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['progress' => $message]);
    }
}
