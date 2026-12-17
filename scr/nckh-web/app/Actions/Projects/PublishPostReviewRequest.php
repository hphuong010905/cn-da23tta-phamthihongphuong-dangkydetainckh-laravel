<?php

namespace App\Actions\Projects;

use App\Enums\InAppNotificationType;
use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Models\Project;
use App\Models\ProjectPostReviewRequest;
use App\Models\User;
use App\Services\Notifications\InAppNotificationPublisher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PublishPostReviewRequest
{
    public function __construct(private readonly InAppNotificationPublisher $notifications) {}

    public function handle(User $staff, Project $project, ProjectPostReviewRequest $request): void
    {
        DB::transaction(function () use ($staff, $project, $request): void {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
            Gate::forUser($staff)->authorize('managePostReview', $locked);
            $requests = $locked->postReviewRequests()->orderBy('revision_number')->lockForUpdate()->get();
            $item = $requests->firstWhere('id', $request->getKey());
            abort_unless($item, 404);

            if ($item->published_at !== null) {
                $this->reject('Yêu cầu này đã được công bố.');
            }
            if ($item->superseded_at !== null || $requests->whereNull('superseded_at')->count() !== 1
                || $requests->whereNull('superseded_at')->first()->getKey() !== $item->getKey()) {
                $this->reject('Yêu cầu đã bị thay thế hoặc không còn là bản hiện hành.');
            }
            $latest = $locked->reviewResults()->whereHas('publication')->with('publication')->orderByDesc('version_number')->first();
            if ($locked->status !== ProjectStatus::Received || ! $latest
                || $latest->getKey() !== $item->basis_review_result_id
                || $latest->outcome !== ReviewOutcome::Passed || $latest->publication === null
                || $latest->publication->completion_not_required_at !== null
                || $latest->reviewed_document_id !== $item->baseline_document_id
                || ! $locked->documents()->whereKey($item->baseline_document_id)->exists()
                || ! $latest->minuteLinks()->where('project_review_minute_id', $item->project_review_minute_id)->exists()
                || trim($item->instructions) === '') {
                $this->reject('Căn cứ của yêu cầu đã thay đổi hoặc chưa hợp lệ. Vui lòng kiểm tra lại.');
            }

            $item->published_by_user_id = $staff->getKey();
            $item->published_at = now();
            $item->save();
            $this->notifications->toPrincipal(InAppNotificationType::PostReviewRequestPublished, $locked, $item->getKey());
        }, 1);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['post_review_request' => $message]);
    }
}
