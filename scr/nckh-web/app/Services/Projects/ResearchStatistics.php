<?php

namespace App\Services\Projects;

use App\Enums\ProjectStatus;
use App\Enums\ResearchProductType;
use App\Enums\ReviewOutcome;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDecision;
use App\Models\ProjectLifecycleEvent as Event;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ResearchStatistics
{
    public const TABS = ['overview' => 'Tổng quan và xét duyệt', 'products' => 'Sản phẩm NCKH',
        'progress' => 'Tiến độ thực hiện', 'acceptance' => 'Nghiệm thu'];

    public const STAGES = [
        'unassigned' => 'Chưa xác lập giai đoạn', 'registration' => 'Giai đoạn đăng ký',
        'post_review_completion' => 'Hoàn thiện sau xét duyệt', 'ready_for_execution' => 'Chờ xác nhận thực hiện',
        ExecutionDocuments::IN_PROGRESS => 'Đang thực hiện', ProjectAcceptance::ACCEPTANCE => 'Đang nghiệm thu',
        ProjectAcceptance::FINALIZATION => 'Chờ hoàn thiện sau nghiệm thu',
        ProjectAcceptance::FAILED => 'Không đạt · Chờ xử lý có thẩm quyền',
        'completed' => 'Đã hoàn thành', 'closed_unsuccessful' => 'Đã đóng do không đạt',
        'project_cancelled' => 'Đã hủy', 'project_stopped' => 'Đã dừng',
    ];

    public function __construct(private ProposalClassifications $classifications, private ProjectProgress $progress) {}

    public function scope(User $actor): Builder
    {
        $query = Project::query();

        return match ($actor->role) {
            UserRole::SchoolStaff => $query,
            UserRole::Lecturer => $query->where('supervisor_lecturer_id', $actor->id),
            UserRole::Student => $query->where(fn ($scope) => $scope->where('principal_student_id', $actor->id)
                ->orWhereHas('members', fn ($members) => $members->where('user_id', $actor->id))),
            default => abort(403),
        };
    }

    public function projects(User $actor, array $filters): Collection
    {
        $query = $this->scope($actor);
        if (isset($filters['from']) || isset($filters['to'])) {
            $query->when(isset($filters['from']), fn ($q) => $q->where('submitted_at', '>=', $filters['from'].' 00:00:00'))
                ->when(isset($filters['to']), fn ($q) => $q->where('submitted_at', '<', CarbonImmutable::parse($filters['to'])->addDay()));
        } elseif (isset($filters['year'])) {
            $year = (int) $filters['year'];
            $query->where('submitted_at', '>=', sprintf('%04d-01-01', $year));
            if ($year < 9999) {
                $query->where('submitted_at', '<', sprintf('%04d-01-01', $year + 1));
            }
        }

        if (($filters['stage'] ?? null) === 'unassigned') {
            $query->whereNull('lifecycle_stage');
        } elseif (isset($filters['stage'])) {
            $query->where('lifecycle_stage', $filters['stage']);
        }

        $query->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']));
        foreach (['principal' => 'principalStudent', 'supervisor' => 'supervisorLecturer'] as $key => $relation) {
            if (isset($filters[$key])) {
                $query->whereHas($relation, fn ($person) => $person->where('name', 'like', '%'.$filters[$key].'%'));
            }
        }

        $records = $query->with([
            'principalStudent:id,name', 'supervisorLecturer:id,name',
            'reviewResults' => fn ($results) => $results->whereHas('publication')->with('publication')
                ->orderByDesc('version_number')->limit(1),
            'acceptanceRequests' => fn ($applications) => $applications->orderByDesc('attempt_number')->limit(1)
                ->with(['results' => fn ($results) => $results->whereHas('publication')->with('publication')
                    ->orderByDesc('version_number')->limit(1)]),
            'progressPeriods' => fn ($periods) => $periods->whereNotNull('published_at')
                ->with(['reports' => fn ($reports) => $reports->orderByDesc('attempt_number')->limit(1)->with('reviews')]),
        ])->withExists([
            'assignmentLinks as assigned' => fn ($links) => $links->whereHas('decision',
                fn ($decisions) => $decisions->where('decision_type', ProjectDecision::ASSIGNMENT)),
            'lifecycleEvents as extended' => fn ($events) => $events->where('event_type', Event::EXTENSION_APPROVED),
        ])->orderByDesc('submitted_at')->orderByDesc('id')->get();

        $products = $this->classifications->forProjects($records, $actor->role);

        return $records->map(function (Project $project) use ($actor, $products, $filters) {
            $application = $project->acceptanceRequests->first();
            $acceptance = $application?->results->first();
            $review = $project->reviewResults->first();
            $periods = $project->progressPeriods->filter(fn ($period) =>
                (! isset($filters['period_id']) || $period->id === (int) $filters['period_id'])
                && (! isset($filters['period']) || ($period->period_start_on->format('Y-m') <= $filters['period']
                    && $period->period_end_on->format('Y-m') >= $filters['period'])))
                ->sortBy('due_at')->values()->map(function ($period) {
                    $report = $period->reports->first();

                    return ['id' => $period->id, 'name' => $period->period_name, 'due' => $period->due_at,
                        'published_at' => $period->published_at, 'cancelled' => $period->cancelled_at !== null,
                        'submitted' => $report !== null, 'overdue' => ! $period->cancelled_at && ! $report && $period->due_at->lt(now()),
                        'state' => $report ? $this->progress->reportStatus($report) : null];
                });

            return [
                'project' => $project, 'products' => array_key_exists($project->id, $products) ? $products[$project->id] : [],
                'review' => $actor->role === UserRole::SchoolStaff ? $review : null,
                'acceptance' => $acceptance, 'application' => $application, 'periods' => $periods,
            ];
        })->filter(fn ($row) => ProposalClassifications::matches($row['products'], $filters['product'] ?? null)
            && (! isset($filters['review']) || $filters['review'] === ($row['review']?->outcome->value ?? 'unpublished'))
            && (! isset($filters['acceptance']) || $filters['acceptance'] === ($row['acceptance']?->result ?? 'unpublished'))
            && ((! isset($filters['period']) && ! isset($filters['period_id'])) || $row['periods']->isNotEmpty()))->values();
    }

    public function products(Collection $rows): array
    {
        $groups = [];
        $types = [];
        foreach (ResearchProductType::cases() as $type) {
            $matches = $rows->pluck('products')->filter(fn ($entries) => is_array($entries) && ProposalClassifications::matches($entries, $type->value));
            $quantities = $matches->map(fn ($entries) => collect($entries)->firstWhere('type', $type->value)['quantity'] ?? null)
                ->reject(fn ($quantity) => $quantity === null);
            $groups[$type->group()] = ($groups[$type->group()] ?? collect())->merge($matches->keys());
            $types[$type->value] = ['label' => $type->label(), 'group' => $type->group(),
                'count' => $matches->count(), 'quantity' => $quantities->isEmpty() ? null : $quantities->sum()];
        }

        return [
            'groups' => collect($groups)->map(fn ($ids) => $ids->unique()->count()),
            'types' => $types, 'unclassified' => $rows->whereStrict('products', [])->count(),
            'unpublished' => $rows->whereNull('products')->count(),
        ];
    }

    public function stages(Collection $rows): Collection
    {
        return $rows->countBy(fn ($row) => $row['project']->lifecycle_stage ?? 'unassigned')
            ->mapWithKeys(fn ($count, $stage) => [self::STAGES[$stage] ?? $stage => $count]);
    }

    public function metrics(Collection $rows, string $tab, bool $lecturer = false): array
    {
        $countStage = fn ($stage) => $rows->where('project.lifecycle_stage', $stage)->count();
        $countReview = fn (ReviewOutcome $outcome) => $rows->whereStrict('review.outcome', $outcome)->count();
        $countAcceptance = fn ($result) => $rows->where('acceptance.result', $result)->count();
        $countPeriodProjects = fn ($test) => $rows->filter(fn ($row) => $row['periods']->where('cancelled', false)->contains($test))->count();
        $countQueue = fn ($state) => $countPeriodProjects(fn ($period) => $period['state'] === $state);

        if ($lecturer) {
            $running = $rows->where('project.lifecycle_stage', ExecutionDocuments::IN_PROGRESS);
            $pending = $this->lecturerWork($running->pluck('project.id')->all());

            return ['Tổng đề tài hướng dẫn' => $rows->count(), 'Đang thực hiện' => $running->count(),
                'Đã hoàn thành' => $countStage('completed'), 'Đang nghiệm thu' => $countStage(ProjectAcceptance::ACCEPTANCE),
                'Kế hoạch chờ xem xét' => $pending['plans'], 'Cập nhật mốc chờ phản hồi' => $pending['updates'],
                'Đề tài có báo cáo chờ GVHD' => $running->filter(fn ($row) => $row['periods']->contains(
                    fn ($period) => ! $period['cancelled'] && $period['state'] === ProjectProgress::AWAITING_LECTURER))->count()];
        }

        return match ($tab) {
            'progress' => ['Đề tài đang thực hiện' => $countStage(ExecutionDocuments::IN_PROGRESS),
                'Kỳ đã công bố' => $rows->sum(fn ($row) => $row['periods']->count()),
                'Kỳ đã công bố sau đó bị hủy' => $rows->sum(fn ($row) => $row['periods']->where('cancelled', true)->count()),
                'Đề tài có kỳ đã nộp' => $countPeriodProjects(fn ($p) => $p['submitted']),
                'Đề tài có kỳ chưa nộp' => $countPeriodProjects(fn ($p) => ! $p['submitted']),
                'Đề tài có kỳ quá hạn chưa nộp' => $countPeriodProjects(fn ($p) => $p['overdue']),
                'Đề tài có báo cáo chờ GVHD' => $countQueue(ProjectProgress::AWAITING_LECTURER),
                'Đề tài có báo cáo chờ cán bộ' => $countQueue(ProjectProgress::AWAITING_STAFF),
                'Đề tài đã được gia hạn' => $rows->where('project.extended', true)->count()],
            'acceptance' => ['Đã nộp hồ sơ nghiệm thu' => $rows->whereNotNull('application')->count(),
                'Chờ nghiệm thu' => $rows->where('project.lifecycle_stage', ProjectAcceptance::ACCEPTANCE)->whereNull('acceptance')->count(),
                'Kết quả nghiệm thu Đạt' => $countAcceptance(ProjectAcceptance::PASSED),
                'Kết quả nghiệm thu Không đạt' => $countAcceptance(ProjectAcceptance::NOT_PASSED),
                'Chờ hoàn thiện' => $countStage(ProjectAcceptance::FINALIZATION), 'Đã hoàn thành' => $countStage('completed'),
                'Đã đóng do không đạt' => $countStage('closed_unsuccessful'), 'Đã hủy' => $countStage('project_cancelled'),
                'Đã dừng' => $countStage('project_stopped')],
            'products' => ['Tổng đề tài trong phạm vi' => $rows->count(),
                'Đề tài chưa phân loại' => $rows->whereStrict('products', [])->count()],
            default => ['Tổng đề tài đăng ký' => $rows->count(), 'Đã tiếp nhận' => $rows->whereStrict('project.status', ProjectStatus::Received)->count(),
                'Đang cần bổ sung' => $rows->whereStrict('project.status', ProjectStatus::SupplementationRequested)->count(),
                'Chưa có kết quả công bố' => $rows->whereNull('review')->count(), 'Xét duyệt Đạt' => $countReview(ReviewOutcome::Passed),
                'Xét duyệt Không đạt' => $countReview(ReviewOutcome::Failed), 'Đã giao nhiệm vụ' => $rows->where('project.assigned', true)->count()],
        };
    }

    private function lecturerWork(array $ids): array
    {
        return [
            'plans' => Event::query()->whereIn('project_id', $ids)->where('event_type', Event::PLAN_SUBMITTED)
                ->whereDoesntHave('planReview')->count(),
            'updates' => \App\Models\ProjectMilestoneUpdate::query()
                ->whereNull('reviewed_at')->whereHas('milestone', fn ($milestones) => $milestones->whereIn('project_id', $ids))
                ->count(),
        ];
    }
}
