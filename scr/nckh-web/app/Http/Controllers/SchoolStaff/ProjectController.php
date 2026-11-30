<?php

namespace App\Http\Controllers\SchoolStaff;

use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Enums\ReviewResultAttachmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Support\ReviewResultSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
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

    public function show(int $project, ReviewResultSchedule $scheduleEligibility): View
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
        $resultScheduleBlock = $latestResult === null ? $scheduleEligibility->blockingReason($latestSchedule) : null;
        $latestPublishedResult = $record->reviewResults->filter(fn ($result) => $result->publication !== null)->last();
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
            && $latestResult->reviewed_document_id !== null
            && $record->documents->contains('id', $latestResult->reviewed_document_id)
            && $currentResultMinutes->isNotEmpty();
        $replaceablePostReviewRequest = $validNewBasis && $activeRequest !== null && $activeRequest->published_at === null
            && $activeRequest->basis_review_result_id !== $latestResult->getKey()
            && $activeRequest->basisReviewResult !== null
            && $activeRequest->basisReviewResult->version_number < $latestResult->version_number
            && ! $record->postReviewRequests->contains(fn ($item) => $item->published_at !== null)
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

        return view('school-staff.projects.show', [
            'project' => $record,
            'latestSchedule' => $latestSchedule,
            'resultScheduleBlock' => $resultScheduleBlock,
            'resultAttachmentsReady' => $resultAttachmentsReady,
            'pendingAttachmentCount' => $pendingAttachmentCount,
            'activeSchedule' => $latestSchedule?->event_type !== \App\Enums\ReviewScheduleEventType::Cancelled ? $latestSchedule : null,
            'latestResult' => $latestResult,
            'latestPublishedResult' => $latestPublishedResult,
            'postReviewReady' => $postReviewReady,
            'currentResultMinutes' => $currentResultMinutes,
            'publishablePostReviewRequestIds' => $publishablePostReviewRequestIds,
            'canCreatePostReviewRequest' => $validNewBasis && $record->postReviewRequests->isEmpty(),
            'replaceablePostReviewRequest' => $replaceablePostReviewRequest,
        ]);
    }
}
