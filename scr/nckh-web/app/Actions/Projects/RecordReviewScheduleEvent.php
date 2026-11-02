<?php

namespace App\Actions\Projects;

use App\Enums\ProjectStatus;
use App\Enums\InAppNotificationType;
use App\Enums\ReviewScheduleEventType;
use App\Models\Project;
use App\Models\ProjectReviewScheduleEvent;
use App\Models\User;
use App\Services\Notifications\InAppNotificationPublisher;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RecordReviewScheduleEvent
{
    public function __construct(private readonly InAppNotificationPublisher $notifications) {}

    public function handle(User $staff, Project $project, ReviewScheduleEventType $type, array $data): ProjectReviewScheduleEvent
    {
        try {
            return DB::transaction(function () use ($staff, $project, $type, $data): ProjectReviewScheduleEvent {
                $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
                Gate::forUser($staff)->authorize('manageReviewSchedule', $locked);

                if ($locked->status !== ProjectStatus::Received) {
                    $this->reject('Cần tiếp nhận hồ sơ trước khi quản lý lịch thẩm định.');
                }

                $latest = $locked->reviewScheduleEvents()->orderByDesc('version_number')->first();
                $version = $latest?->version_number ?? 0;
                if ((int) $data['expected_version'] !== $version) {
                    $this->reject('Lịch đã thay đổi sau khi bạn mở trang. Vui lòng tải lại trang trước khi thao tác.');
                }

                $active = $latest && $latest->event_type !== ReviewScheduleEventType::Cancelled;
                if ($type === ReviewScheduleEventType::Scheduled && $active) {
                    $this->reject('Hồ sơ đã có lịch thẩm định hiện hành. Vui lòng tải lại trang.');
                }
                if ($type !== ReviewScheduleEventType::Scheduled && ! $active) {
                    $this->reject('Hồ sơ không có lịch hiện hành để đổi hoặc hủy. Vui lòng tải lại trang.');
                }

                $scheduledAt = null;
                $location = null;
                if ($type !== ReviewScheduleEventType::Cancelled) {
                    $scheduledAt = CarbonImmutable::parse($data['scheduled_at'], config('app.timezone'));
                    if (! $scheduledAt->isFuture()) {
                        throw ValidationException::withMessages([
                            'scheduled_at' => 'Ngày giờ thẩm định phải ở tương lai. Vui lòng tải lại trang và chọn thời gian mới.',
                        ]);
                    }
                    $location = trim($data['location']);
                }

                $event = $locked->reviewScheduleEvents()->create([
                    'version_number' => $version + 1,
                    'event_type' => $type,
                    'scheduled_at' => $scheduledAt,
                    'location' => $location,
                    'note' => $data['note'] ?? null,
                    'recorded_by_user_id' => $staff->getKey(),
                    'created_at' => now(),
                ]);

                $notificationType = match ($type) {
                    ReviewScheduleEventType::Scheduled => InAppNotificationType::ReviewScheduled,
                    ReviewScheduleEventType::Rescheduled => InAppNotificationType::ReviewRescheduled,
                    ReviewScheduleEventType::Cancelled => InAppNotificationType::ReviewCancelled,
                };
                $this->notifications->toPrincipal($notificationType, $locked, $event->getKey());

                return $event;
            }, 1);
        } catch (UniqueConstraintViolationException $exception) {
            $this->reject('Lịch vừa được người khác cập nhật. Vui lòng tải lại trang trước khi thao tác.');
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['review_schedule' => $message]);
    }
}
