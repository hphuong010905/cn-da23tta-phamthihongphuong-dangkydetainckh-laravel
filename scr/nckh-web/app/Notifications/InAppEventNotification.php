<?php

namespace App\Notifications;

use App\Enums\InAppNotificationType;
use Illuminate\Notifications\Notification;

class InAppEventNotification extends Notification
{
    public function __construct(
        public readonly InAppNotificationType $eventType,
        public readonly int $sourceEventId,
        public readonly ?int $projectId = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return $this->eventType->value;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->eventType->title(),
            'message' => $this->eventType->message($this->projectId),
            'project_id' => $this->projectId,
            'action' => $this->eventType->action(),
            'source_event_id' => $this->sourceEventId,
        ];
    }
}
