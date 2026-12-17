<?php

namespace App\Actions\Projects;

use App\Enums\ReviewResultAttachmentStatus;
use App\Models\Project;
use App\Models\ProjectReviewResult;
use App\Models\ProjectReviewResultAttachment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RemoveReviewResultAttachment
{
    public function __construct(private readonly FinalizePendingReviewResultAttachment $finalize) {}

    public function handle(User $staff, Project $project, ProjectReviewResult $result, ProjectReviewResultAttachment $attachment): bool
    {
        $id = DB::transaction(function () use ($staff, $project, $result, $attachment): int {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
            Gate::forUser($staff)->authorize('manageReviewResult', $locked);
            abort_unless($result->project_id === $locked->getKey()
                && $attachment->project_review_result_id === $result->getKey(), 404);

            $latest = $locked->reviewResults()->with('publication')->latest('version_number')->first();
            if (! $latest?->is($result) || ! $latest->isEditableDraft() || $locked->reviewResults()->whereHas('publication')->exists()) {
                throw ValidationException::withMessages([
                    'attachments' => 'Chỉ có thể xóa chứng cứ của bản kết quả hiện hành chưa công bố.',
                ]);
            }

            $current = ProjectReviewResultAttachment::query()->lockForUpdate()->findOrFail($attachment->getKey());
            if ($current->status === ReviewResultAttachmentStatus::PendingDeletion) {
                return $current->getKey();
            }
            if ($current->status !== ReviewResultAttachmentStatus::Active) {
                throw ValidationException::withMessages([
                    'attachments' => 'Chứng cứ chưa tải lên hoàn tất hoặc không thể xóa ở trạng thái hiện tại.',
                ]);
            }

            $current->deletion_requested_at = now();
            $current->status = ReviewResultAttachmentStatus::PendingDeletion;
            $current->save();

            return $current->getKey();
        }, 1);

        // The pending marker commits before any physical file deletion.
        return $this->finalize->handle($id);
    }
}
