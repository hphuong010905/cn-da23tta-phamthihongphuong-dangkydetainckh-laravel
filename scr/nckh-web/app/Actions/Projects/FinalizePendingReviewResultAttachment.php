<?php

namespace App\Actions\Projects;

use App\Enums\ReviewResultAttachmentStatus;
use App\Models\Project;
use App\Models\ProjectReviewResultAttachment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class FinalizePendingReviewResultAttachment
{
    public function handle(int $attachmentId, ReviewResultAttachmentStatus $expected = ReviewResultAttachmentStatus::PendingDeletion): bool
    {
        try {
            $attachment = ProjectReviewResultAttachment::query()->find($attachmentId);
            if ($attachment === null || $attachment->status !== $expected) {
                return true;
            }

            return DB::transaction(function () use ($attachment, $attachmentId, $expected): bool {
                $projectId = $attachment->result?->project_id;
                if ($projectId === null) {
                    Log::critical('Chứng cứ chờ dọn không còn kết quả hoặc đề tài.', ['attachment_id' => $attachmentId]);

                    return false;
                }

                $project = Project::query()->lockForUpdate()->findOrFail($projectId);
                $current = ProjectReviewResultAttachment::query()->lockForUpdate()->find($attachmentId);
                if ($current === null || $current->status !== $expected) {
                    return true;
                }
                $result = $current->result;
                if (! $result?->isEditableDraft() || $project->reviewResults()->whereHas('publication')->exists()
                    || $project->reviewResults()->latest('version_number')->value('id') !== $result->getKey()) {
                    Log::critical('Chứng cứ chờ dọn thuộc kết quả đã khóa hoặc hồ sơ lịch sử; cần kiểm tra thủ công.', ['attachment_id' => $attachmentId]);

                    return false;
                }

                $prefix = 'review-result-attachments/'.$current->project_review_result_id.'/';
                if (! str_starts_with($current->stored_path, $prefix)
                    || str_contains(substr($current->stored_path, strlen($prefix)), '/')) {
                    Log::critical('Đường dẫn chứng cứ chờ dọn không khớp phiên bản kết quả.', ['attachment_id' => $attachmentId]);

                    return false;
                }

                $disk = Storage::disk('local');
                if ($disk->exists($current->stored_path) && ! $disk->delete($current->stored_path)) {
                    Log::error('Chưa xóa được tệp chứng cứ; sẽ thử lại.', ['attachment_id' => $attachmentId]);

                    return false;
                }
                $current->delete();

                return true;
            }, 1);
        } catch (Throwable $exception) {
            Log::error('Dọn chứng cứ chờ xử lý thất bại; sẽ thử lại.', [
                'attachment_id' => $attachmentId,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
