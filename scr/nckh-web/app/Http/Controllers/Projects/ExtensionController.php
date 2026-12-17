<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\ExtensionRequest;
use App\Models\Project;
use App\Models\ProjectExtensionDecision;
use App\Models\ProjectExtensionRequest;
use App\Services\Projects\ProjectExtensions;
use App\Services\Projects\ProjectProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExtensionController extends Controller
{
    public function __construct(private ProjectExtensions $extensions) {}

    public function show(Project $project, ProjectProgress $progress): View
    {
        Gate::authorize('viewExecutionDocuments', $project);
        $staff = Gate::allows('manageExecutionDocuments', $project);
        $principal = Gate::allows('submitProgress', $project);
        $supervisor = Gate::allows('superviseProgress', $project);
        $running = $progress->execution($project) !== null;
        $contract = $running ? $this->extensions->contract($project) : null;
        $applications = $project->extensionRequests()->with([
            'contract', 'supervisor:id,name',
            'decisions' => fn ($query) => $query->when(! $staff, fn ($q) => $q->whereNotNull('published_at'))
                ->orderByDesc('version_number')->with(['recorder:id,name', 'publisher:id,name']),
        ])->orderByDesc('request_number')->get();
        $active = $applications->first();
        $canSubmit = $principal && $running && $contract && (! $active || $active->latestDecision?->published_at);
        $warnFrequency = $this->extensions->hasPriorGrant($project);
        $warnForDecision = $this->extensions->hasPriorGrant($project, $active?->id);

        return view('projects.extensions.show', compact(
            'project', 'staff', 'supervisor', 'running', 'contract', 'applications', 'active',
            'canSubmit', 'warnFrequency', 'warnForDecision',
        ));
    }

    public function submit(ExtensionRequest $request, Project $project): RedirectResponse
    {
        $this->extensions->submit($request->user(), $project, $request->validated());

        return $this->done($project, 'Đã nộp đơn đề nghị gia hạn.');
    }

    public function review(ExtensionRequest $request, Project $project, int $application): RedirectResponse
    {
        $this->extensions->review($request->user(), $project, $application, $request->validated());

        return $this->done($project, 'Đã lưu kết quả xem xét của GVHD.');
    }

    public function record(ExtensionRequest $request, Project $project, int $application): RedirectResponse
    {
        $this->extensions->record($request->user(), $project, $application, $request->validated());

        return $this->done($project, 'Đã ghi nhận phiên bản quyết định. Nội dung đang chờ công bố.');
    }

    public function publish(ExtensionRequest $request, Project $project, int $application, int $decision): RedirectResponse
    {
        $this->extensions->publish($request->user(), $project, $application, $decision, $request->boolean('confirm_deadline_change'));

        return $this->done($project, 'Đã công bố quyết định gia hạn.');
    }

    public function downloadApplication(Project $project, int $application): StreamedResponse
    {
        Gate::authorize('viewExecutionDocuments', $project);

        return $this->download($project->extensionRequests()->findOrFail($application));
    }

    public function downloadDecision(Project $project, int $application, int $decision): StreamedResponse
    {
        Gate::authorize('viewExecutionDocuments', $project);
        $record = $project->extensionRequests()->findOrFail($application)->decisions()->findOrFail($decision);
        abort_unless($record->published_at || Gate::allows('manageExecutionDocuments', $project), 404);

        return $this->download($record);
    }

    private function download(ProjectExtensionRequest|ProjectExtensionDecision $record): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($record->stored_path && $disk->exists($record->stored_path), 404);

        return $disk->download($record->stored_path, $record->original_name, [
            'Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function done(Project $project, string $status): RedirectResponse
    {
        return to_route('extensions.show', $project)->with('status', $status);
    }
}
