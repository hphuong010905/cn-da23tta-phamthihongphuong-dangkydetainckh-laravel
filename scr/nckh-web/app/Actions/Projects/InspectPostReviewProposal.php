<?php

namespace App\Actions\Projects;

use App\Enums\InAppNotificationType;
use App\Enums\PostReviewInspectionOutcome;
use App\Models\Project;
use App\Models\ProjectPostReviewInspection;
use App\Models\User;
use App\Services\Notifications\InAppNotificationPublisher;
use App\Support\PostReviewWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InspectPostReviewProposal
{
    public function __construct(private PostReviewWorkflow $workflow, private InAppNotificationPublisher $notifications) {}

    public function handle(User $staff, Project $project, int $requestId, int $submissionId, array $data): ProjectPostReviewInspection
    {
        return DB::transaction(function () use ($staff, $project, $requestId, $submissionId, $data) {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
            Gate::forUser($staff)->authorize('managePostReview', $locked);
            $request = $locked->postReviewRequests()->lockForUpdate()->findOrFail($requestId);
            $submission = $request->submissions()->lockForUpdate()->findOrFail($submissionId);
            abort_unless($locked->documents()->whereKey($submission->project_document_id)->exists(), 404);

            $round = $this->workflow->attempts($request)->orderByDesc('attempt_number')->orderByDesc('id')->get();
            if (! $this->workflow->isCurrent($locked, $request, $this->workflow->latestResult($locked))
                || $round->first()?->getKey() !== $submission->getKey() || $submission->inspection()->exists()) {
                throw ValidationException::withMessages(['post_review_inspection' => 'Lượt nộp đã được xử lý hoặc không còn đủ điều kiện kiểm tra.']);
            }

            $matches = (bool) $data['content_matches_file'];
            $accepted = $data['decision'] === 'accept';
            if ($accepted && ! $matches) {
                throw ValidationException::withMessages(['content_matches_file' => 'Chỉ xác nhận hoàn thiện khi nội dung khai báo khớp tệp thuyết minh.']);
            }
            $canRetry = ! $this->workflow->deadlinePassed($request) && $round->count() < PostReviewWorkflow::MAX_ATTEMPTS;
            $outcome = $accepted ? PostReviewInspectionOutcome::Accepted
                : ($canRetry ? PostReviewInspectionOutcome::Returned : PostReviewInspectionOutcome::Unresolved);
            $inspection = $submission->inspection()->create([
                'checked_by_user_id' => $staff->getKey(),
                'checked_at' => now(),
                'content_matches_file' => $matches,
                'outcome' => $outcome,
                'discrepancy_note' => $data['discrepancy_note'] ?? null,
                'internal_note' => $data['internal_note'] ?? null,
            ]);
            $this->notifications->toPrincipal(InAppNotificationType::PostReviewProposalInspected, $locked, $inspection->getKey());

            return $inspection;
        }, 1);
    }
}
