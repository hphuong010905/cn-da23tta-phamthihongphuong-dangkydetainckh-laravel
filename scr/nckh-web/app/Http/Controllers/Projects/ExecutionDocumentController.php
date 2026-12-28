<?php

namespace App\Http\Controllers\Projects;

use App\Enums\ProjectStatus;
use App\Enums\ResearchProductType;
use App\Services\Projects\ProposalClassifications;
use Illuminate\Validation\Rule;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolStaff\ExecutionDocumentRequest;
use App\Models\Project;
use App\Models\ProjectContract;
use App\Models\ProjectDecision;
use App\Models\ProjectDecisionProject;
use App\Models\ProjectLifecycleEvent;
use App\Services\Projects\ExecutionDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExecutionDocumentController extends Controller
{
    public function __construct(private ExecutionDocuments $documents) {}

    public function supervised(Request $request, ProposalClassifications $classifications): View
    {
        $filters = $request->validate(['product' => ['nullable', Rule::in([
            ...array_column(ResearchProductType::cases(), 'value'), ProposalClassifications::UNCLASSIFIED,
        ])]]);
        $product = $filters['product'] ?? null;
        $query = Project::query()->where('supervisor_lecturer_id', $request->user()->id)->latest('id');
        [$projects, $products] = $classifications->paginate($query, UserRole::Lecturer, $product, 15);

        return view('projects.execution.supervised', compact('projects', 'product', 'products'));
    }

    public function show(Request $request, Project $project, ProposalClassifications $classifications): View
    {
        Gate::authorize('viewExecutionDocuments', $project);
        $staff = Gate::allows('manageExecutionDocuments', $project);
        $links = $project->assignmentLinks()->with(['decision', 'approvedDocument'])
            ->whereHas('decision', fn ($q) => $q->where('decision_type', ProjectDecision::ASSIGNMENT))
            ->when(! $staff, fn ($q) => $q->whereNotNull('published_at'))->latest('id')->get();
        $contracts = $project->contracts()
            ->when(! $staff, fn ($q) => $q->whereNotNull('published_at'))->latest('id')->get();
        $assignment = $staff ? $this->documents->assignment($project) : null;
        $currentContract = $staff ? $this->documents->currentContract($project, $assignment) : null;
        $basis = $staff ? $this->documents->basis($project) : null;
        $validAssignment = $assignment !== null && $basis !== null && $assignment->approved_document_id === $basis['documentId'];
        $lockedDecisions = $staff ? $links->filter(fn ($link) => $this->documents->decisionLocked($link->decision))->pluck('id') : collect();
        $hasContract = $assignment !== null && $contracts->contains('assignment_link_id', $assignment->id);
        $canEditContract = $currentContract && ! $this->documents->contractLocked($project, $currentContract);
        $canStart = $staff && $validAssignment && $currentContract && $this->documents->canStart($project);
        $execution = $staff ? $project->lifecycleEvents()->with(['assignment.decision', 'contract', 'changedBy'])
            ->where('event_type', ProjectLifecycleEvent::EXECUTION_STARTED)->latest('id')->first() : null;
        $back = match ($request->user()->role) {
            UserRole::Student => route('student.projects.show', $project),
            UserRole::Lecturer => route('execution.supervised'),
            default => route('school-staff.projects.show', $project),
        };

        $classified = $classifications->forProjects($project->newCollection([$project]), $request->user()->role);
        $productLabels = ProposalClassifications::labels(array_key_exists($project->id, $classified) ? $classified[$project->id] : []);

        return view('projects.execution.show', compact(
            'project', 'productLabels', 'staff', 'links', 'contracts', 'assignment', 'currentContract',
            'basis', 'validAssignment', 'canStart', 'execution', 'back', 'lockedDecisions', 'hasContract', 'canEditContract',
        ));
    }

    public function createDecision(Request $request): View
    {
        Gate::authorize('manageExecutionDocuments', Project::class);
        abort_if($request->has('replace'), 404);
        $selection = $request->validate(['project' => ['nullable', 'integer', 'min:1']]);
        $projects = Project::query()->where('status', ProjectStatus::Received)
            ->whereDoesntHave('assignmentLinks.decision', fn ($query) => $query->where('decision_type', ProjectDecision::ASSIGNMENT))
            ->orderBy('title')->get(['id', 'title']);
        $selected = (int) ($selection['project'] ?? 0);

        return view('projects.execution.decision', compact('projects', 'selected') + ['decision' => null]);
    }

    public function storeDecision(ExecutionDocumentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->documents->recordDecision($request->user(), $data);

        return to_route('execution.show', (int) $data['project_ids'][0])->with('status', 'Đã ghi nhận quyết định giao nhiệm vụ.');
    }

    public function editDecision(Project $project, int $link): View
    {
        Gate::authorize('manageExecutionDocuments', $project);
        $decision = $this->decisionLink($project, $link)->decision;
        abort_if($this->documents->decisionLocked($decision), 409, 'Quyết định đã khóa.');
        $selected = $project->id;
        $links = $decision->links()->with('project:id,title')->orderBy('project_id')->get()->keyBy('project_id');
        $projects = $links->pluck('project');
        $updateUrl = route('execution.decisions.update', [$project, $link]);

        return view('projects.execution.decision', compact('decision', 'selected', 'links', 'projects', 'updateUrl'));
    }

    public function updateDecision(ExecutionDocumentRequest $request, Project $project, int $link): RedirectResponse
    {
        $this->documents->updateDecision($this->decisionLink($project, $link)->decision, $request->validated());

        return to_route('execution.show', $project)->with('status', 'Đã lưu thông tin quyết định nội bộ.');
    }

    public function storeContract(ExecutionDocumentRequest $request, Project $project): RedirectResponse
    {
        $this->documents->recordContract($request->user(), $project, $request->validated());

        return to_route('execution.show', $project)->with('status', 'Đã ghi nhận hợp đồng đã ký.');
    }

    public function updateContract(ExecutionDocumentRequest $request, Project $project, int $contract): RedirectResponse
    {
        $this->documents->updateContract($project, $contract, $request->validated());

        return to_route('execution.show', $project)->with('status', 'Đã lưu thông tin hợp đồng nội bộ.');
    }

    public function publishDecision(ExecutionDocumentRequest $request, Project $project, int $link): RedirectResponse
    {
        $this->documents->publishDecision($request->user(), $project, $link);

        return to_route('execution.show', $project)->with('status', 'Đã công bố quyết định cho đề tài này.');
    }

    public function publishContract(ExecutionDocumentRequest $request, Project $project, int $contract): RedirectResponse
    {
        $this->documents->publishContract($request->user(), $project, $contract);

        return to_route('execution.show', $project)->with('status', 'Đã công bố hợp đồng.');
    }

    public function start(ExecutionDocumentRequest $request, Project $project): RedirectResponse
    {
        $this->documents->start($request->user(), $project, $request->validated());

        return to_route('execution.show', $project)->with('status', 'Đã xác nhận cho phép thực hiện đề tài.');
    }

    public function downloadDecision(Project $project, int $link): StreamedResponse
    {
        Gate::authorize('viewExecutionDocuments', $project);
        $record = $this->decisionLink($project, $link);
        abort_unless(Gate::allows('manageExecutionDocuments', $project) || $record->published_at !== null, 404);

        return $this->download($record->decision);
    }

    public function downloadContract(Project $project, int $contract): StreamedResponse
    {
        Gate::authorize('viewExecutionDocuments', $project);
        $record = $project->contracts()->findOrFail($contract);
        abort_unless(Gate::allows('manageExecutionDocuments', $project) || $record->published_at !== null, 404);

        return $this->download($record);
    }

    private function decisionLink(Project $project, int $link): ProjectDecisionProject
    {
        return $project->assignmentLinks()->with('decision')
            ->whereHas('decision', fn ($query) => $query->where('decision_type', ProjectDecision::ASSIGNMENT))->findOrFail($link);
    }

    private function download(ProjectDecision|ProjectContract $document): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->stored_path), 404);

        return $disk->download($document->stored_path, $document->original_name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
