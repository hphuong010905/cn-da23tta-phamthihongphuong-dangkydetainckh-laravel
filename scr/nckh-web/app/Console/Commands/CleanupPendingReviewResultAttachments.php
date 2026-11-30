<?php

namespace App\Console\Commands;

use App\Actions\Projects\FinalizePendingReviewResultAttachment;
use App\Enums\ReviewResultAttachmentStatus;
use App\Models\ProjectReviewResultAttachment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class CleanupPendingReviewResultAttachments extends Command
{
    protected $signature = 'review-results:cleanup-pending-attachments';

    protected $description = 'Đối soát chứng cứ hội đồng tải lên dở và chứng cứ chờ xóa';

    public function handle(FinalizePendingReviewResultAttachment $finalize): int
    {
        if (! Schema::hasTable('project_review_result_attachments')) {
            $this->error('Bảng chứng cứ hội đồng chưa tồn tại.');

            return self::FAILURE;
        }

        $completed = 0;
        $failed = 0;
        $skipped = 0;
        $pendingStatuses = [
            ReviewResultAttachmentStatus::PendingUpload->value,
            ReviewResultAttachmentStatus::PendingDeletion->value,
        ];
        ProjectReviewResultAttachment::query()->whereIn('status', $pendingStatuses)
            ->chunkById(100, function ($items) use ($finalize, &$completed, &$failed, &$skipped): void {
                foreach ($items as $item) {
                    if ($finalize->handle($item->getKey(), $item->status)) {
                        if (ProjectReviewResultAttachment::query()->whereKey($item->getKey())->exists()) {
                            $skipped++;
                        } else {
                            $completed++;
                        }
                    } else {
                        $failed++;
                    }
                }
            });

        $remaining = ProjectReviewResultAttachment::query()->whereIn('status', $pendingStatuses)->count();
        $this->info("Đã dọn {$completed} tệp; bỏ qua {$skipped} bản ghi đã đổi trạng thái; {$failed} lượt lỗi; còn {$remaining} tệp chờ xử lý.");

        return $failed === 0 && $remaining === 0 ? self::SUCCESS : self::FAILURE;
    }
}
