<?php

namespace App\Http\Controllers\SchoolStaff;

use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Enums\ResearchProductType;
use App\Enums\UserRole;
use App\Services\Projects\ProposalClassifications;
use App\Enums\ReviewResultAttachmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectPostReviewSubmission;
use App\Support\PostReviewWorkflow;
use App\Support\ReviewResultSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request, PostReviewWorkflow $workflow, ProposalClassifications $classifications): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(array_column(ProjectStatus::cases(), 'value'))],
            'awaiting_inspection' => ['nullable', 'boolean'],
            'product' => ['nullable', Rule::in([...array_column(ResearchProductType::cases(), 'value'), ProposalClassifications::UNCLASSIFIED])],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? null;
        $inspectionFilterAvailable = $workflow->ready();
        $awaitingInspection = $inspectionFilterAvailable && $request->boolean('awaiting_inspection');

        $product = $filters['product'] ?? null;
        $query = Project::query()
            ->with(['principalStudent:id,name,email', 'supervisorLecturer:id,name'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhereHas('principalStudent', fn ($student) => $student
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%'));
            }))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($awaitingInspection, fn ($query) => $workflow->awaitingInspection($query))
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');
        [$projects, $products] = $classifications->paginate($query, UserRole::SchoolStaff, $product, 15);

        return view('school-staff.projects.index', compact('projects', 'search', 'status', 'inspectionFilterAvailable', 'awaitingInspection', 'product', 'products'));
    }

    public function show(int $project, ReviewResultSchedule $scheduleEligibility, PostReviewWorkflow $workflow, ProposalClassifications $classifications): View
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
        $latestPublishedResult = $record->reviewResults->filter(fn ($result) => $result->publication !== null)->last();
        $latestResult = $latestPublishedResult ?? $record->reviewResults->last();
        $canEditResult = $latestPublishedResult === null && $latestResult?->isEditableDraft()
            && $record->status === ProjectStatus::Received;
        $resultScheduleBlock = $latestResult === null ? $scheduleEligibility->blockingReason($latestSchedule) : null;
        $resultAttachmentsReady = Schema::hasTable('project_review_result_attachments');
        if ($resultAttachmentsReady) {
            $record->reviewResults->load('attachments.uploadedBy:id,name');
        }
        $pendingAttachmentCount = $resultAttachmentsReady && $latestResult
            ? \App\Models\ProjectReviewResultAttachment::query()
                ->where('project_review_result_id', $latestResult->getKey())
                ->whereIn('status', [
                    ReviewResultAttachmentStatus::PendingUpload->value,
                    ReviewResultAttachmentStatus::PendingDeletion->value,
                ])->count()
            : 0;

        $postReviewReady = Schema::hasTable('project_post_review_requests')
            && Schema::hasTable('project_review_minute_results')
            && Schema::hasColumns('project_post_review_requests',
                ['revision_number', 'superseded_at', 'superseded_by_user_id', 'supersedes_request_id']);
        if ($postReviewReady) {
            $record->load([
                'postReviewRequests' => fn ($query) => $query
                    ->with(['createdBy:id,name', 'publishedBy:id,name', 'supersededBy:id,name',
                        'basisReviewResult:id,project_id,version_number', 'reviewMinute:id,reference_code,original_name'])
                    ->orderBy('round_number')->orderBy('revision_number'),
                'reviewMinuteLinks.minute:id,reference_code,original_name',
            ]);
        }
        $currentResultMinutes = $postReviewReady && $latestResult
            ? $record->reviewMinuteLinks->where('project_review_result_id', $latestResult->getKey())
                ->pluck('minute')->unique('id')->values()
            : collect();
        $activeRequests = $postReviewReady ? $record->postReviewRequests->whereNull('superseded_at') : collect();
        $activeRequest = $activeRequests->count() === 1 ? $activeRequests->first() : null;
        $validNewBasis = $postReviewReady && $record->status === ProjectStatus::Received
            && $latestResult?->outcome === ReviewOutcome::Passed && $latestResult->publication !== null
            && $latestResult->publication->completion_not_required_at === null
            && $latestResult->reviewed_document_id !== null
            && $record->documents->contains('id', $latestResult->reviewed_document_id)
            && $currentResultMinutes->isNotEmpty();
        $replaceablePostReviewRequest = $validNewBasis && $activeRequest !== null
            && $activeRequest->basis_review_result_id !== $latestResult->getKey()
            && $activeRequest->basisReviewResult !== null
            && $activeRequest->basisReviewResult->version_number < $latestResult->version_number
            ? $activeRequest : null;
        // Presentation hint only; the publish Action rechecks these conditions under a lock.
        $publishablePostReviewRequestIds = $validNewBasis && $activeRequest !== null
            ? $record->postReviewRequests->filter(fn ($item) => $item->published_at === null
                && $item->superseded_at === null && $item->getKey() === $activeRequest->getKey()
                && $item->basis_review_result_id === $latestResult->getKey()
                && $item->baseline_document_id === $latestResult->reviewed_document_id
                && $record->documents->contains('id', $item->baseline_document_id)
                && $currentResultMinutes->contains('id', $item->project_review_minute_id)
                && trim($item->instructions) !== '')->pluck('id')
            : collect();

        $completionReady = $postReviewReady && $workflow->ready();
        $submissions = $completionReady ? ProjectPostReviewSubmission::query()
            ->whereHas('request', fn ($query) => $query->where('project_id', $record->getKey()))
            ->with(['request', 'inspection.checkedBy:id,name', 'document.content', 'submittedBy:id,name'])
            ->orderBy('attempt_number')->orderBy('id')->get() : collect();
        $latestAttempt = $activeRequest ? $submissions->filter(
            fn ($item) => $item->request->round_number === $activeRequest->round_number,
        )->last() : null;
        $inspectable = $latestAttempt !== null && $latestAttempt->inspection === null
            && $latestAttempt->project_post_review_request_id === $activeRequest->getKey()
            && $workflow->isCurrent($record, $activeRequest, $latestResult) ? $latestAttempt : null;
        $canConfirmNotRequired = $completionReady && $workflow->isPublishedPass($record, $latestResult)
            && $latestResult->publication->completion_not_required_at === null
            && ! $record->postReviewRequests->contains(fn ($item) => $item->superseded_at === null
                && $item->basis_review_result_id === $latestResult->getKey());

        return view('school-staff.projects.show', [
            'project' => $record,
            'productLabels' => ProposalClassifications::labels($classifications->forProjects($record->newCollection([$record]), UserRole::SchoolStaff)[$record->id] ?? []),
            'latestSchedule' => $latestSchedule,
            'resultScheduleBlock' => $resultScheduleBlock,
            'resultAttachmentsReady' => $resultAttachmentsReady,
            'pendingAttachmentCount' => $pendingAttachmentCount,
            'activeSchedule' => $latestSchedule?->event_type !== \App\Enums\ReviewScheduleEventType::Cancelled ? $latestSchedule : null,
            'latestResult' => $latestResult,
            'canEditResult' => $canEditResult,
            'postReviewReady' => $postReviewReady,
            'currentResultMinutes' => $currentResultMinutes,
            'publishablePostReviewRequestIds' => $publishablePostReviewRequestIds,
            'canCreatePostReviewRequest' => $validNewBasis && $record->postReviewRequests->isEmpty(),
            'replaceablePostReviewRequest' => $replaceablePostReviewRequest,
            'completionReady' => $completionReady,
            'postReviewSubmissions' => $submissions,
            'inspectablePostReviewSubmission' => $inspectable,
            'canConfirmPostReviewNotRequired' => $canConfirmNotRequired,
            'completionConfirmedByName' => $completionReady && $latestResult?->publication?->completion_not_required_at
                ? $latestResult->publication->completionConfirmedBy?->name : null,
            'postReviewMaxAttempts' => PostReviewWorkflow::MAX_ATTEMPTS,
        ]);
    }
}
