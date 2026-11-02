<?php

namespace App\Actions\Projects;

use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Models\Project;
use App\Models\ProjectReviewResult;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RecordProjectReviewResult
{
    public function handle(User $staff, Project $project, array $data, bool $correction): ProjectReviewResult
    {
        try {
            return DB::transaction(function () use ($staff, $project, $data, $correction): ProjectReviewResult {
                $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
                Gate::forUser($staff)->authorize('manageReviewResult', $locked);

                if ($locked->status !== ProjectStatus::Received) {
                    $this->reject('Chỉ có thể ghi kết quả cho hồ sơ đã tiếp nhận.');
                }

                $latest = $locked->reviewResults()->orderByDesc('version_number')->first();
                $version = $latest?->version_number ?? 0;
                if ((int) $data['expected_version'] !== $version) {
                    $this->reject('Kết quả đã thay đổi sau khi bạn mở trang. Vui lòng tải lại trang.');
                }
                if ($correction && ! $latest) {
                    $this->reject('Chưa có kết quả để hiệu chỉnh. Vui lòng tải lại trang.');
                }
                if (! $correction && $latest) {
                    $this->reject('Hồ sơ đã có kết quả. Vui lòng tải lại trang.');
                }

                $reviewedOn = CarbonImmutable::parse($data['reviewed_on'], config('app.timezone'));
                if ($reviewedOn->isAfter(CarbonImmutable::today(config('app.timezone')))) {
                    throw ValidationException::withMessages(['reviewed_on' => 'Ngày đánh giá không được ở tương lai.']);
                }

                $documentId = $data['reviewed_document_id'] ?? null;
                if ($documentId !== null && ! $locked->documents()->whereKey($documentId)->exists()) {
                    throw ValidationException::withMessages(['reviewed_document_id' => 'Tệp thuyết minh được chọn không thuộc hồ sơ này.']);
                }

                return $locked->reviewResults()->create([
                    'version_number' => $version + 1,
                    'reviewed_on' => $data['reviewed_on'],
                    'outcome' => ReviewOutcome::from($data['outcome']),
                    'conclusion' => $data['conclusion'],
                    'recommendation_note' => $data['recommendation_note'] ?? null,
                    'source_reference' => $data['source_reference'],
                    'reviewed_document_id' => $documentId,
                    'recorded_by_user_id' => $staff->getKey(),
                    'recorded_at' => now(),
                    'correction_reason' => $correction ? $data['correction_reason'] : null,
                ]);
            }, 1);
        } catch (UniqueConstraintViolationException $exception) {
            $this->reject('Kết quả vừa được người khác cập nhật. Vui lòng tải lại trang.');
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['review_result' => $message]);
    }
}
