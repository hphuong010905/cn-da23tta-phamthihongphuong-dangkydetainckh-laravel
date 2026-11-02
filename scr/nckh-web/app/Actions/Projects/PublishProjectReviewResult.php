<?php

namespace App\Actions\Projects;

use App\Enums\InAppNotificationType;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectReviewResult;
use App\Models\ProjectReviewResultPublication;
use App\Models\User;
use App\Services\Notifications\InAppNotificationPublisher;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PublishProjectReviewResult
{
    public function __construct(private readonly InAppNotificationPublisher $notifications) {}

    public function handle(User $staff, Project $project, ProjectReviewResult $result, int $expectedVersion): ProjectReviewResultPublication
    {
        try {
            return DB::transaction(function () use ($staff, $project, $result, $expectedVersion): ProjectReviewResultPublication {
                $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
                Gate::forUser($staff)->authorize('manageReviewResult', $locked);
                abort_unless($result->project_id === $locked->getKey(), 404);

                if ($locked->status !== ProjectStatus::Received) {
                    $this->reject('Chỉ có thể công bố kết quả cho hồ sơ đã tiếp nhận.');
                }

                $latest = $locked->reviewResults()->orderByDesc('version_number')->first();
                if (! $latest || $expectedVersion !== $latest->version_number || $result->getKey() !== $latest->getKey()) {
                    $this->reject('Kết quả đã thay đổi sau khi bạn mở trang. Vui lòng tải lại trang.');
                }
                if ($latest->publication()->exists()) {
                    $this->reject('Kết quả này đã được công bố. Vui lòng tải lại trang.');
                }

                $publication = $latest->publication()->create([
                    'published_by_user_id' => $staff->getKey(),
                    'published_at' => now(),
                ]);
                $this->notifications->toPrincipal(InAppNotificationType::ReviewResultPublished, $locked, $publication->getKey());

                return $publication;
            }, 1);
        } catch (UniqueConstraintViolationException $exception) {
            $this->reject('Kết quả vừa được công bố từ một thao tác khác. Vui lòng tải lại trang.');
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['review_result' => $message]);
    }
}
