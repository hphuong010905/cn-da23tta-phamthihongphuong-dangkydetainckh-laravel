<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\ProgressRequest;
use App\Models\Project;
use App\Models\ProjectMilestoneUpdate;
use App\Models\ProjectProgressReport;
use App\Services\Projects\ExecutionDocuments;
use App\Services\Projects\ProjectProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProgressController extends Controller
{
    public function __construct(private ProjectProgress $progress) {}

    public function index(): View
    {
        Gate::authorize('manageExecutionDocuments', Project::class);
        $projects = Project::query()->where('lifecycle_stage', ExecutionDocuments::IN_PROGRESS)
            ->withCount('progressPeriods')->orderBy('title')->paginate(20);

        return view('projects.progress.index', compact('projects'));
    }

    public function show(Project $project): View
    {
        Gate::authorize('viewProgress', $project);
        $staff = Gate::allows('manageExecutionDocuments', $project);
        $principal = Gate::allows('submitProgress', $project);
        $supervisor = Gate::allows('superviseProgress', $project);
        $member = ! ($staff || $principal || $supervisor);
        $execution = $this->progress->execution($project);
        $active = $this->progress->activePlan($project);
        $plans = $this->progress->plans($project)
            ->when($member, fn ($query) => $query->whereKey($active?->id ?? 0))
            ->with(['planReview', 'milestones' => fn ($query) => $query->orderBy('sequence_number'),
                'milestones.updates' => fn ($query) => $query->latest('id')->when($member, fn ($updates) =>
                    $updates->where('review_outcome', ProjectProgress::CONFIRMED))])->get();
        $periods = $project->progressPeriods()->orderBy('period_start_on')->orderBy('period_number')
            ->when(! $staff, fn ($query) => $query->whereNotNull('published_at'))
            ->with(['publisher:id,name', 'canceller:id,name', 'reports.reviews', 'reports.items',
                'reports' => fn ($query) => $query->orderByDesc('attempt_number')->when($member, fn ($reports) =>
                    $reports->whereHas('reviews', fn ($reviews) => $reviews->where('outcome', ProjectProgress::RECEIVED)))])->get();
        $suggestions = $staff && $execution ? $this->progress->periodSuggestions($project, $periods) : [];
        $states = [];
        $openPeriods = [];
        foreach ($periods as $period) {
            foreach ($period->reports as $report) {
                $states[$report->id] = $this->progress->reportStatus($report);
            }
            $openPeriods[$period->id] = $principal && $execution && $active
                && $this->progress->reportOpen($period, $period->reports->first());
        }

        return view('projects.progress.show', compact('project', 'execution', 'active', 'plans', 'periods',
            'suggestions', 'states', 'openPeriods', 'staff', 'principal', 'supervisor', 'member'));
    }

    public function submitPlan(ProgressRequest $request, Project $project): RedirectResponse
    {
        $this->progress->submitPlan($request->user(), $project, $request->validated());

        return $this->done($project, 'Đã nộp đợt kế hoạch.');
    }

    public function reviewPlan(ProgressRequest $request, Project $project, int $plan): RedirectResponse
    {
        $this->progress->reviewPlan($request->user(), $project, $plan, $request->validated());

        return $this->done($project, 'Đã ghi kết luận kế hoạch.');
    }

    public function submitUpdate(ProgressRequest $request, Project $project, int $milestone): RedirectResponse
    {
        $this->progress->submitUpdate($request->user(), $project, $milestone, $request->validated());

        return $this->done($project, 'Đã ghi lượt cập nhật mốc.');
    }

    public function reviewUpdate(ProgressRequest $request, Project $project, int $milestone, int $update): RedirectResponse
    {
        $this->progress->reviewUpdate($request->user(), $project, $milestone, $update, $request->validated());

        return $this->done($project, 'Đã lưu phản hồi mốc công việc.');
    }

    public function createPeriod(ProgressRequest $request, Project $project): RedirectResponse
    {
        $this->progress->createPeriod($request->user(), $project, $request->validated());

        return $this->done($project, 'Đã tạo kỳ báo cáo.');
    }

    public function publishPeriod(ProgressRequest $request, Project $project, int $period): RedirectResponse
    {
        $this->progress->publishPeriod($request->user(), $project, $period);

        return $this->done($project, 'Đã công bố kỳ báo cáo.');
    }

    public function cancelPeriod(ProgressRequest $request, Project $project, int $period): RedirectResponse
    {
        $this->progress->cancelPeriod($request->user(), $project, $period, $request->validated('reason'));

        return $this->done($project, 'Đã hủy kỳ báo cáo.');
    }

    public function submitReport(ProgressRequest $request, Project $project, int $period): RedirectResponse
    {
        $this->progress->submitReport($request->user(), $project, $period, $request->validated());

        return $this->done($project, 'Đã nộp báo cáo tiến độ.');
    }

    public function reviewReport(ProgressRequest $request, Project $project, int $period, int $report): RedirectResponse
    {
        $this->progress->reviewReport($request->user(), $project, $period, $report, $request->validated());

        return $this->done($project, 'Đã ghi kết luận báo cáo tiến độ.');
    }

    public function downloadUpdate(Project $project, int $milestone, int $update): StreamedResponse
    {
        Gate::authorize('viewExecutionDocuments', $project);
        $entry = $this->progress->milestone($project, $milestone)->updates()->findOrFail($update);

        return $this->download($entry);
    }

    public function downloadReport(Project $project, int $period, int $report): StreamedResponse
    {
        Gate::authorize('viewExecutionDocuments', $project);
        $entry = $project->progressPeriods()->findOrFail($period)->reports()->findOrFail($report);

        return $this->download($entry);
    }

    private function download(ProjectMilestoneUpdate|ProjectProgressReport $entry): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($entry->stored_path && $disk->exists($entry->stored_path), 404);

        return $disk->download($entry->stored_path, $entry->original_name, [
            'Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function done(Project $project, string $message): RedirectResponse
    {
        return to_route('progress.show', $project)->with('status', $message);
    }
}
