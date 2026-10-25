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
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $projects = $request->user()->principalProjects()
            ->with('supervisorLecturer:id,name')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('student.projects.index', ['projects' => $projects]);
    }

    public function create(): View
    {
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
            ->with(['principalStudent:id,name,email', 'supervisorLecturer:id,name,email', 'members', 'documents'])
            ->findOrFail($project);

        Gate::authorize('view', $record);

        return view('student.projects.show', [
            'project' => $record,
            'currentDocument' => $record->documents->sortByDesc('version_number')->first(),
        ]);
    }

    public function download(Request $request, int $project, int $document): StreamedResponse
    {
        $record = $request->user()->principalProjects()->findOrFail($project);
        Gate::authorize('download', $record);

        $file = $record->documents()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->stored_path), 404);

        return Storage::disk('local')->download($file->stored_path, $file->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
