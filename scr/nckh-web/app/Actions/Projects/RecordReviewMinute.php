<?php

namespace App\Actions\Projects;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectReviewMinute;
use App\Models\ProjectReviewResult;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class RecordReviewMinute
{
    public function handle(User $staff, array $data, UploadedFile $file): ProjectReviewMinute
    {
        abort_unless($staff->role === UserRole::SchoolStaff && $staff->hasVerifiedEmail(), 403);
        $storedPath = null;

        try {
            return DB::transaction(function () use ($staff, $data, $file, &$storedPath): ProjectReviewMinute {
                $ids = array_values(array_unique(array_map('intval', $data['review_result_ids'])));
                $candidates = ProjectReviewResult::query()->whereIn('id', $ids)->get();
                if ($candidates->count() !== count($ids)) {
                    $this->reject('Có kết quả hội đồng không tồn tại. Vui lòng tải lại trang.');
                }

                $projects = Project::query()->whereIn('id', $candidates->pluck('project_id'))
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $results = ProjectReviewResult::query()->whereIn('id', $ids)
                    ->orderBy('id')->lockForUpdate()->get();

                foreach ($results as $result) {
                    $project = $projects->get($result->project_id);
                    if (! $project || ! Gate::forUser($staff)->allows('managePostReview', $project)
                        || $project->status !== ProjectStatus::Received
                        || ! $project->reviewResults()->currentForMinutes()->whereKey($result->getKey())->exists()) {
                        $this->reject('Chỉ liên kết kết quả hiện hành của hồ sơ đã tiếp nhận.');
                    }
                }

                $storedPath = $file->storeAs(
                    'review-minutes',
                    Str::uuid().'.'.mb_strtolower($file->getClientOriginalExtension()),
                    'local',
                );
                if ($storedPath === false) {
                    throw new RuntimeException('Không thể lưu tệp biên bản.');
                }

                $minute = ProjectReviewMinute::create([
                    'reference_code' => $data['reference_code'] ?? null,
                    'source_reference' => $data['source_reference'] ?? null,
                    'meeting_on' => $data['meeting_on'] ?? null,
                    'meeting_location' => $data['meeting_location'] ?? null,
                    'original_name' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255),
                    'stored_path' => $storedPath,
                    'mime_type' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                    'recorded_by_user_id' => $staff->getKey(),
                    'recorded_at' => now(),
                ]);

                foreach ($results as $result) {
                    $minute->resultLinks()->create([
                        'project_review_result_id' => $result->getKey(),
                        'linked_by_user_id' => $staff->getKey(),
                        'linked_at' => now(),
                    ]);
                }

                return $minute;
            }, 1);
        } catch (Throwable $exception) {
            if (is_string($storedPath) && $storedPath !== '') {
                try {
                    if (! Storage::disk('local')->delete($storedPath)) {
                        Log::critical('Không thể dọn tệp biên bản sau khi giao dịch thất bại.', ['path' => $storedPath]);
                    }
                } catch (Throwable $cleanupException) {
                    Log::critical('Dọn tệp biên bản gặp lỗi sau khi giao dịch thất bại.', [
                        'path' => $storedPath,
                        'error' => $cleanupException->getMessage(),
                    ]);
                }
            }
            throw $exception;
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['review_minute' => $message]);
    }
}
