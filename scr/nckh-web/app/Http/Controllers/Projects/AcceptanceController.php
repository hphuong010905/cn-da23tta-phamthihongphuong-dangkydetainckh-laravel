<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\AcceptanceRequest;
use App\Models\Project;
use App\Services\Projects\ProjectAcceptance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AcceptanceController extends Controller
{
    public function __construct(private ProjectAcceptance $workflow) {}

    public function show(Project $project): View
    {
        Gate::authorize('viewProgress', $project);
        $participant = Gate::allows('viewExecutionDocuments', $project);
        $staff = Gate::allows('manageExecutionDocuments', $project);
        $principal = Gate::allows('submitProgress', $project);
        $supervisor = Gate::allows('superviseProgress', $project);
        $applications = $project->acceptanceRequests()->latest('attempt_number')->with([
            'results' => fn ($q) => $q->when(! $staff, fn ($onlyPublished) => $onlyPublished->whereHas('publication'))
                ->with('publication')->latest('version_number'),
            ...($staff ? ['results.attachments'] : []),
            ...($participant ? ['documents', 'schedules.council.decision'] : []),
        ])->get();
        $latest = $applications->first();
        $current = $staff ? $this->workflow->result($latest) : ($participant ? $latest?->results->first() : null);
        $context = $principal ? $this->workflow->applicationContext($project, $latest) : null;
        $contract = $context !== null ? $this->workflow->activeContract($project) : null;
        $approvedDocument = $contract?->load('assignment.approvedDocument.content')->assignment->approvedDocument;
        $submissionHistory = $participant ? $this->workflow->finalizations($project)->with('planReview')->latest('sequence_number')->get() : collect();
        $previousFinal = $submissionHistory->firstWhere('acceptance_result_id', $current?->id);
        $finalOpen = $principal && ! $project->closed_at && $current?->publication
            && $current->result === ProjectAcceptance::PASSED && $project->lifecycle_stage === ProjectAcceptance::FINALIZATION
            && ! $current->finalization_due_at?->isPast() && (! $previousFinal || $previousFinal->planReview?->event_type === 'acceptance_finalization_returned');
        $council = $staff && $latest ? $this->workflow->council($project, $latest) : null;
        $authorization = $staff && $current ? $project->lifecycleEvents()->where('event_type', 'acceptance_reexam_authorized')
            ->where('acceptance_result_id', $current->id)->first() : null;
        $authorities = $staff ? $project->assignmentLinks()->with('decision')
            ->whereHas('decision', fn ($q) => $q->whereIn('decision_type', array_keys(ProjectAcceptance::CLOSURES)))->get() : collect();
        $closure = $staff && $project->closed_at ? $project->lifecycleEvents()->with('authorityDecision.decision')
            ->whereIn('event_type', [...array_keys(ProjectAcceptance::CLOSURES), 'acceptance_finalization_accepted'])->latest('id')->first() : null;
        $basis = $participant && $latest ? $this->workflow->applicationBasis($project, $latest) : null;

        return view('projects.acceptance.show', compact('project', 'participant', 'staff', 'principal', 'supervisor',
            'applications', 'latest', 'current', 'context', 'contract', 'approvedDocument', 'submissionHistory', 'previousFinal',
            'finalOpen', 'council', 'authorization', 'authorities', 'closure', 'basis'));
    }

    public function submit(AcceptanceRequest $request, Project $project): RedirectResponse
    {
        $this->workflow->submit($request->user(), $project, $request->validated());

        return to_route('acceptance.show', $project)->with('status', 'Đã nộp hồ sơ nghiệm thu.');
    }

    public function review(AcceptanceRequest $request, Project $project, int $application): RedirectResponse
    {
        $this->workflow->review($request->user(), $project, $application, $request->validated());

        return to_route('acceptance.show', $project)->with('status', 'Đã lưu xác nhận của GVHD.');
    }

    public function inspect(AcceptanceRequest $request, Project $project, int $application): RedirectResponse
    {
        $this->workflow->inspect($request->user(), $project, $application, $request->validated());

        return to_route('acceptance.show', $project)->with('status', 'Đã lưu kết quả kiểm tra hồ sơ.');
    }

    public function authority(AcceptanceRequest $request, Project $project): RedirectResponse
    {
        $this->workflow->recordAuthority($request->user(), $project, $request->validated());

        return to_route('acceptance.show', $project)->with('status', 'Đã ghi nhận văn bản thẩm quyền.');
    }

    public function council(AcceptanceRequest $request, Project $project, int $application): RedirectResponse
    {
        $this->workflow->recordAuthority($request->user(), $project, $request->validated(), $application);

        return to_route('acceptance.show', $project)->with('status', 'Đã ghi nhận quyết định hội đồng.');
    }

    public function schedule(AcceptanceRequest $request, Project $project, int $application): RedirectResponse
    {
        $this->workflow->schedule($request->user(), $project, $application, $request->validated());

        return to_route('acceptance.show', $project)->with('status', 'Đã lưu lịch nghiệm thu.');
    }

    public function recordResult(AcceptanceRequest $request, Project $project, int $application): RedirectResponse
    {
        $this->workflow->recordResult($request->user(), $project, $application, $request->validated());

        return to_route('acceptance.show', $project)->with('status', 'Đã ghi nhận kết quả nội bộ.');
    }

    public function updateResult(AcceptanceRequest $request, Project $project, int $application, int $result): RedirectResponse
    {
        $this->workflow->recordResult($request->user(), $project, $application, $request->validated(), $result);

        return to_route('acceptance.show', $project)->with('status', 'Đã lưu chỉnh sửa kết quả chưa công bố.');
    }

    public function publish(AcceptanceRequest $request, Project $project, int $application, int $result): RedirectResponse
    {
        $this->workflow->publish($request->user(), $project, $application, $result);

        return to_route('acceptance.show', $project)->with('status', 'Đã công bố kết quả nghiệm thu.');
    }

    public function submitFinal(AcceptanceRequest $request, Project $project): RedirectResponse
    {
        $this->workflow->submitFinal($request->user(), $project, $request->validated());

        return to_route('acceptance.show', $project)->with('status', 'Đã nộp nhóm tệp hoàn thiện.');
    }

    public function reviewFinal(AcceptanceRequest $request, Project $project, int $submission): RedirectResponse
    {
        $this->workflow->reviewFinal($request->user(), $project, $submission, $request->validated());

        return to_route('acceptance.show', $project)->with('status', 'Đã ghi nhận kết luận hoàn thiện.');
    }

    public function close(AcceptanceRequest $request, Project $project): RedirectResponse
    {
        $this->workflow->close($request->user(), $project, $request->validated());

        return to_route('acceptance.show', $project)->with('status', 'Đã đóng đề tài theo căn cứ ghi nhận.');
    }

    public function downloadDocument(Project $project, int $application, int $document): StreamedResponse
    {
        Gate::authorize('viewExecutionDocuments', $project);
        $record = $project->acceptanceRequests()->findOrFail($application)->documents()->findOrFail($document);

        return $this->download($record->stored_path, $record->original_name);
    }

    public function downloadEvidence(Project $project, int $application, int $result, int $attachment): StreamedResponse
    {
        Gate::authorize('manageExecutionDocuments', $project);
        $record = $project->acceptanceRequests()->findOrFail($application)->results()->findOrFail($result)
            ->attachments()->where('status', 'active')->findOrFail($attachment);

        return $this->download($record->stored_path, $record->original_name);
    }

    public function downloadAuthority(Project $project, int $link): StreamedResponse
    {
        Gate::authorize('manageExecutionDocuments', $project);
        $decision = $project->assignmentLinks()->with('decision')->whereHas('decision', fn ($q) =>
            $q->whereIn('decision_type', [ProjectAcceptance::COUNCIL, ProjectAcceptance::REEXAM, ...array_keys(ProjectAcceptance::CLOSURES)]))
            ->findOrFail($link)->decision;

        return $this->download($decision->stored_path, $decision->original_name);
    }

    private function download(string $path, string $name): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, $name, [
            'Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
