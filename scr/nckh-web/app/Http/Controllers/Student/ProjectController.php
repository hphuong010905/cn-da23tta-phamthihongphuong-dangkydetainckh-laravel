<?php

namespace App\Http\Controllers\Student;

use App\Actions\Projects\SubmitProject;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreProjectRequest;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Services\Projects\ProposalClassifications;
use App\Models\ProjectPostReviewSubmission;
use App\Models\User;
use App\Support\PostReviewWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request, ProposalClassifications $classifications): View
    {
        $studentId = $request->user()->getKey();

        $projects = Project::query()
            ->where(function ($query) use ($studentId): void {
                $query->where('principal_student_id', $studentId)
                    ->orWhereHas('members', fn ($members) => $members->where('user_id', $studentId));
            })
            ->with('supervisorLecturer:id,name')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('student.projects.index', [
            'projects' => $projects,
            'studentId' => $studentId,
            'products' => $classifications->forProjects($projects->getCollection()->where('principal_student_id', $studentId), UserRole::Student),
            'hasUnfinishedProject' => $request->user()->principalProjects()->unfinished()->exists(),
            'unfinishedProjectMessage' => SubmitProject::UNFINISHED_PROJECT_MESSAGE,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->principalProjects()->unfinished()->exists()) {
            return redirect()->route('student.projects.index');
        }

        $lecturers = User::query()
            ->where('role', UserRole::Lecturer->value)
            ->whereNotNull('email_verified_at')
            ->whereNotNull('approved_at')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('student.projects.create', ['lecturers' => $lecturers, 'productsReady' => ProjectDocument::supportsProductClassifications()]);
    }

    public function store(StoreProjectRequest $request, SubmitProject $submitProject): RedirectResponse
    {
        $project = $submitProject->handle(
            $request->user(),
            $request->validated(),
            $request->file('proposal_file')
        );

        return redirect()->route('student.projects.show', $project)
            ->with('status', 'Đã gửi đăng ký đề tài.');
    }

    public function show(Request $request, int $project, PostReviewWorkflow $workflow, ProposalClassifications $classifications): View
    {
        $record = $request->user()->principalProjects()
            ->with([
                'principalStudent:id,name,email',
                'supervisorLecturer:id,name,email',
                'members',
                'documents',
                'openRevisionRequest',
                'reviewScheduleEvents' => fn ($query) => $query->orderBy('version_number'),
            ])
            ->findOrFail($project);

        Gate::authorize('view', $record);

        $latestSchedule = $record->reviewScheduleEvents->last();
        $publishedResult = $record->reviewResults()->with('publication')->whereHas('publication')->orderByDesc('version_number')->first();
        $completionReady = $workflow->ready() && Schema::hasColumn('project_post_review_requests', 'superseded_at');
        $publishedPostReviewRequests = Schema::hasTable('project_post_review_requests')
            ? $record->postReviewRequests()->whereNotNull('published_at')
                ->when(Schema::hasColumn('project_post_review_requests', 'superseded_at'),
                    fn ($query) => $query->whereNull('superseded_at'))
                ->orderBy('round_number')->get($completionReady
                    ? ['id', 'project_id', 'basis_review_result_id', 'baseline_document_id', 'project_review_minute_id', 'round_number', 'instructions', 'due_at', 'published_at', 'superseded_at']
                    : ['id', 'project_id', 'round_number', 'instructions', 'due_at', 'published_at'])
            : collect();

        $latestResult = $completionReady ? $workflow->latestResult($record) : null;
        $submissions = $completionReady ? ProjectPostReviewSubmission::query()
            ->whereHas('request', fn ($query) => $query->where('project_id', $record->getKey())->whereNotNull('published_at'))
            ->with(['request:id,round_number,revision_number,superseded_at', 'document.content',
                'inspection:id,project_post_review_submission_id,outcome,checked_at,content_matches_file,discrepancy_note'])
            ->orderBy('attempt_number')->orderBy('id')->get() : collect();
        $postReviewProgress = $completionReady ? $publishedPostReviewRequests->mapWithKeys(function ($item) use ($record, $submissions, $latestResult, $workflow) {
            $round = $submissions->filter(fn ($submission) => $submission->request->round_number === $item->round_number);
            $current = $workflow->isCurrent($record, $item, $latestResult);

            return [$item->id => [
                'current' => $current,
                'used' => $round->count(),
                'remaining' => max(0, PostReviewWorkflow::MAX_ATTEMPTS - $round->count()),
                'block' => $workflow->submissionBlock($item, $current, $round->count(), $round->last()),
                'lastSubmission' => $round->last(),
            ]];
        }) : collect();

        return view('student.projects.show', [
            'project' => $record,
            'productsReady' => ProjectDocument::supportsProductClassifications(),
            'productLabels' => ProposalClassifications::labels($classifications->forProjects($record->newCollection([$record]), UserRole::Student)[$record->id] ?? []),
            'currentDocument' => $record->documents->sortByDesc('version_number')->first(),
            'latestSchedule' => $latestSchedule,
            'activeSchedule' => $latestSchedule?->event_type !== \App\Enums\ReviewScheduleEventType::Cancelled ? $latestSchedule : null,
            'publishedResult' => $publishedResult,
            'publishedPostReviewRequests' => $publishedPostReviewRequests,
            'postReviewSubmissions' => $submissions,
            'postReviewProgress' => $postReviewProgress,
            'completionNotRequired' => $latestResult?->publication?->completion_not_required_at,
        ]);
    }
}
