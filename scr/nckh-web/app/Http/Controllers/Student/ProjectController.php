<?php

namespace App\Http\Controllers\Student;

use App\Actions\Projects\SubmitProject;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreProjectRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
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

        return view('student.projects.create', ['lecturers' => $lecturers]);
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

    public function show(Request $request, int $project): View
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
        $publishedResult = $record->reviewResults()->whereHas('publication')->orderByDesc('version_number')->first();
        $publishedPostReviewRequests = Schema::hasTable('project_post_review_requests')
            ? $record->postReviewRequests()->whereNotNull('published_at')
                ->when(Schema::hasColumn('project_post_review_requests', 'superseded_at'),
                    fn ($query) => $query->whereNull('superseded_at'))
                ->orderBy('round_number')->get(['id', 'project_id', 'round_number', 'instructions', 'due_at', 'published_at'])
            : collect();

        return view('student.projects.show', [
            'project' => $record,
            'currentDocument' => $record->documents->sortByDesc('version_number')->first(),
            'latestSchedule' => $latestSchedule,
            'activeSchedule' => $latestSchedule?->event_type !== \App\Enums\ReviewScheduleEventType::Cancelled ? $latestSchedule : null,
            'publishedResult' => $publishedResult,
            'publishedPostReviewRequests' => $publishedPostReviewRequests,
        ]);
    }
}
