<?php

namespace App\Services\Notifications;

use App\Enums\InAppNotificationType;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Notifications\InAppEventNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Notifications\DatabaseNotification;
use LogicException;
use Ramsey\Uuid\Uuid;

class InAppNotificationPublisher
{
    public function toVerifiedStaff(InAppNotificationType $type, Project $project, int $sourceEventId): void
    {
        User::query()
            ->where('role', UserRole::SchoolStaff->value)
            ->whereNotNull('email_verified_at')
            ->orderBy('id')
            ->chunkById(100, function ($staff) use ($type, $project, $sourceEventId): void {
                foreach ($staff as $recipient) {
                    $this->record($recipient, new InAppEventNotification($type, $sourceEventId, $project->getKey()));
                }
            });
    }

    public function toPrincipal(InAppNotificationType $type, Project $project, int $sourceEventId): void
    {
        $this->record(
            $project->principalStudent,
            new InAppEventNotification($type, $sourceEventId, $project->getKey()),
        );
    }

    public function toApprovedLecturer(User $lecturer): void
    {
        $this->record($lecturer, new InAppEventNotification(InAppNotificationType::LecturerApproved, $lecturer->getKey()));
    }

    public function record(User $recipient, InAppEventNotification $notification): DatabaseNotification
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('Thông báo nghiệp vụ phải được ghi trong transaction.');
        }

        // Laravel's default DatabaseChannel uses a random UUID and create(). A stable
        // UUID plus createOrFirst() keeps one row per source event and recipient, even
        // when concurrent requests race. This still uses Laravel's DatabaseNotification.
        $id = Uuid::uuid5(
            Uuid::NAMESPACE_URL,
            'nckh:notification:v1:'.$notification->eventType->value.':'.$notification->sourceEventId.':'.$recipient->getKey(),
        )->toString();

        return $recipient->notifications()->createOrFirst(['id' => $id], [
            'type' => $notification->databaseType($recipient),
            'data' => $notification->toDatabase($recipient),
            'read_at' => null,
        ]);
    }
}
