<?php

namespace App\Services\Projects;

use App\Enums\ProjectStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class StudentResearchOverview
{
    public function __construct(private ResearchStatistics $statistics, private ProjectProgress $progress) {}

    public function forStudent(User $student): array
    {
        $scope = $this->statistics->scope($student);
        $principal = (clone $scope)->where('principal_student_id', $student->id);
        $total = (clone $scope)->count();
        $principalCount = (clone $principal)->count();
        $running = (clone $scope)->where('lifecycle_stage', ExecutionDocuments::IN_PROGRESS)->count();
        $complete = (clone $scope)->where('lifecycle_stage', 'completed')->count();
        $pending = (clone $scope)->whereNull('lifecycle_stage')->whereNull('closed_at')
            ->where(fn ($query) => $query->where('status', ProjectStatus::Submitted->value)
                ->orWhere(fn ($received) => $received->where('status', ProjectStatus::Received->value)
                    ->whereDoesntHave('reviewResults.publication')))->count();

        $active = $principal->unfinished()->get();
        $tasks = [];
        $upcoming = [];
        foreach ($active as $project) {
            if ($project->status === ProjectStatus::SupplementationRequested && $project->openRevisionRequest()->exists()) {
                $tasks[] = ['label' => 'Bổ sung thuyết minh đăng ký', 'project' => $project->title,
                    'url' => route('student.projects.show', $project)];
            } elseif ($project->lifecycle_stage === ProjectAcceptance::FINALIZATION) {
                $tasks[] = ['label' => 'Theo dõi hồ sơ hoàn thiện sau nghiệm thu', 'project' => $project->title,
                    'url' => route('acceptance.show', $project)];
            } elseif ($project->lifecycle_stage === ExecutionDocuments::IN_PROGRESS && $this->progress->execution($project)) {
                $plan = $this->progress->activePlan($project);
                $currentPlan = $this->progress->plans($project)->with('planReview')->first();
                if (! $plan && (! $currentPlan || $currentPlan->planReview?->event_type === \App\Models\ProjectLifecycleEvent::PLAN_RETURNED)) {
                    $tasks[] = ['label' => 'Nộp kế hoạch thực hiện', 'project' => $project->title,
                        'url' => route('progress.show', $project)];
                }
                if ($plan) {
                    $periods = $project->progressPeriods()->whereNotNull('published_at')->whereNull('cancelled_at')
                        ->where('due_at', '>=', now())->with(['reports' => fn ($query) => $query
                            ->orderByDesc('attempt_number')->limit(1)->with('reviews')])->orderBy('due_at')->get();
                    foreach ($periods as $period) {
                        if ($this->progress->reportOpen($period, $period->reports->first())) {
                            $upcoming[] = ['name' => $period->period_name, 'due' => $period->due_at,
                                'project' => $project->title, 'url' => route('progress.show', $project)];
                            break;
                        }
                    }
                }
            } elseif ($project->postReviewRequests()->whereNotNull('published_at')->whereNull('superseded_at')
                ->where(fn (Builder $query) => $query->whereNull('due_at')->orWhere('due_at', '>=', now()))->exists()) {
                $tasks[] = ['label' => 'Kiểm tra yêu cầu hoàn thiện sau xét duyệt', 'project' => $project->title,
                    'url' => route('student.projects.show', $project)];
            }
        }

        return ['metrics' => ['Tổng đề tài tham gia' => $total, 'Vai trò chủ nhiệm' => $principalCount,
            'Vai trò thành viên' => $total - $principalCount, 'Đang thực hiện' => $running,
            'Đã hoàn thành' => $complete, 'Hồ sơ chờ xử lý' => $pending],
            'tasks' => $tasks, 'upcoming' => collect($upcoming)->sortBy('due')->first()];
    }
}
