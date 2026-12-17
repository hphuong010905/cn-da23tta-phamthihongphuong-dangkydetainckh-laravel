<?php

namespace App\Actions\Projects;

use App\Enums\ReviewResultAttachmentStatus;
use App\Models\Project;
use App\Models\ProjectReviewResult;
use App\Models\ProjectReviewResultAttachment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AddReviewResultAttachments
{
    public function __construct(private readonly FinalizePendingReviewResultAttachment $finalize) {}

    public function handle(User $staff, Project $project, ProjectReviewResult $result, array $attachments): void
    {
        $batchId = (string) Str::uuid();

        // Commit every intended private path before the first storage write.
        $ids = DB::transaction(function () use ($staff, $project, $result, $attachments, $batchId): array {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
            Gate::forUser($staff)->authorize('manageReviewResult', $locked);
            abort_unless($result->project_id === $locked->getKey(), 404);
            $this->ensureCurrentUnpublishedResult($locked, $result);

            $ids = [];
            foreach ($attachments as $entry) {
                $file = $entry['file'];
                $intent = ProjectReviewResultAttachment::query()->create([
                    'project_review_result_id' => $result->getKey(),
                    'upload_batch_id' => $batchId,
                    'status' => ReviewResultAttachmentStatus::PendingUpload,
                    'type' => $entry['type'],
                    'original_name' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255),
                    'stored_path' => 'review-result-attachments/'.$result->getKey().'/'.Str::uuid().'.'.mb_strtolower($file->getClientOriginalExtension()),
                    'mime_type' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                    'uploaded_by_user_id' => $staff->getKey(),
                    'uploaded_at' => now(),
                ]);
                $ids[] = $intent->getKey();
            }

            return $ids;
        }, 1);

        try {
            $this->completePendingBatch($staff, $project, $result, $attachments, $batchId, $ids);
        } catch (Throwable $exception) {
            foreach ($ids as $id) {
                if (! $this->finalize->handle($id, ReviewResultAttachmentStatus::PendingUpload)) {
                    Log::critical('Chứng cứ tải lên thất bại vẫn còn chờ dọn.', ['attachment_id' => $id]);
                }
            }

            throw $exception;
        }
    }

    public function completePendingBatch(
        User $staff, Project $project, ProjectReviewResult $result, array $attachments, string $batchId, array $ids,
    ): void {
        if ($ids === [] || count($attachments) !== count($ids) || count($ids) !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['attachments' => 'Nhóm tải chứng cứ không hợp lệ.']);
        }

        // Upload and cleanup both lock the project before attachment rows.
        DB::transaction(function () use ($staff, $project, $result, $attachments, $batchId, $ids): void {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
            Gate::forUser($staff)->authorize('manageReviewResult', $locked);
            $this->ensureCurrentUnpublishedResult($locked, $result);

            $pending = ProjectReviewResultAttachment::query()->whereIn('id', $ids)
                ->orderBy('id')->lockForUpdate()->get();
            if ($pending->count() !== count($ids) || $pending->pluck('id')->all() !== $ids
                || $pending->contains(fn ($item) => $item->status !== ReviewResultAttachmentStatus::PendingUpload
                    || $item->upload_batch_id !== $batchId
                    || $item->project_review_result_id !== $result->getKey())) {
                throw ValidationException::withMessages([
                    'attachments' => 'Lượt tải chứng cứ đã thay đổi. Vui lòng chọn lại tệp và thử lại.',
                ]);
            }

            foreach (array_values($attachments) as $index => $entry) {
                $path = $pending[$index]->stored_path;
                $stored = $entry['file']->storeAs(dirname($path), basename($path), 'local');
                $disk = Storage::disk('local');
                if ($stored !== $path || ! $disk->exists($path)) {
                    throw new RuntimeException('Không thể lưu tệp chứng cứ.');
                }
            }

            foreach ($pending as $item) {
                $item->status = ReviewResultAttachmentStatus::Active;
                $item->save();
            }
        }, 1);
    }

    private function ensureCurrentUnpublishedResult(Project $project, ProjectReviewResult $result): void
    {
        $latest = $project->reviewResults()->with('publication')->latest('version_number')->first();
        if (! $latest?->is($result) || ! $latest->isEditableDraft() || $project->reviewResults()->whereHas('publication')->exists()) {
            throw ValidationException::withMessages([
                'attachments' => 'Chỉ có thể bổ sung chứng cứ cho bản kết quả hiện hành chưa công bố.',
            ]);
        }
    }
}
