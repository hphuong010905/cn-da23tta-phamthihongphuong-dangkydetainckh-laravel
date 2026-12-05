<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Models\User;
use App\Support\PostReviewWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ConfirmPostReviewNotRequired
{
    public function __construct(private PostReviewWorkflow $workflow) {}

    public function handle(User $staff, Project $project, int $resultId, string $basis): void
    {
        DB::transaction(function () use ($staff, $project, $resultId, $basis): void {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
            Gate::forUser($staff)->authorize('managePostReview', $locked);
            $result = $this->workflow->latestResult($locked);
            if (! $this->workflow->isPublishedPass($locked, $result) || $result->getKey() !== $resultId
                || $result->publication->completion_not_required_at !== null
                || $locked->postReviewRequests()->where('basis_review_result_id', $resultId)->whereNull('superseded_at')->exists()) {
                throw ValidationException::withMessages(['post_review_basis' => 'Kết quả đã đổi hoặc đã có xử lý hoàn thiện cho phiên bản này.']);
            }

            $result->publication->forceFill([
                'completion_not_required_at' => now(),
                'completion_not_required_by_user_id' => $staff->getKey(),
                'completion_not_required_basis' => $basis,
            ])->save();
        }, 1);
    }
}
