<?php

namespace App\Http\Controllers\SchoolStaff;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(array_column(ProjectStatus::cases(), 'value'))],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? null;

        $projects = Project::query()
            ->with(['principalStudent:id,name,email', 'supervisorLecturer:id,name'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhereHas('principalStudent', fn ($student) => $student
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%'));
            }))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('school-staff.projects.index', compact('projects', 'search', 'status'));
    }

    public function show(int $project): View
    {
        $record = Project::query()->with([
            'principalStudent:id,name,email',
            'supervisorLecturer:id,name,email',
            'members',
            'documents' => fn ($query) => $query->with('uploadedBy:id,name')->orderByDesc('version_number'),
            'revisionRequests' => fn ($query) => $query->with('requestedBy:id,name')->orderByDesc('requested_at')->orderByDesc('id'),
            'statusHistories' => fn ($query) => $query->with('changedBy:id,name')->orderBy('created_at')->orderBy('id'),
            'openRevisionRequest',
            'reviewScheduleEvents' => fn ($query) => $query->with('recordedBy:id,name')->orderBy('version_number'),
            'reviewResults' => fn ($query) => $query->with(['recordedBy:id,name', 'reviewedDocument:id,project_id,version_number,original_name', 'publication.publishedBy:id,name'])->orderBy('version_number'),
        ])->findOrFail($project);
        Gate::authorize('view', $record);

        $latestSchedule = $record->reviewScheduleEvents->last();
        $latestResult = $record->reviewResults->last();
        $latestPublishedResult = $record->reviewResults->filter(fn ($result) => $result->publication !== null)->last();

        return view('school-staff.projects.show', [
            'project' => $record,
            'latestSchedule' => $latestSchedule,
            'activeSchedule' => $latestSchedule?->event_type !== \App\Enums\ReviewScheduleEventType::Cancelled ? $latestSchedule : null,
            'latestResult' => $latestResult,
            'latestPublishedResult' => $latestPublishedResult,
        ]);
    }
}
