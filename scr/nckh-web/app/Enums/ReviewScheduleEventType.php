<?php

namespace App\Enums;

enum ReviewScheduleEventType: string
{
    case Scheduled = 'scheduled';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Lập lịch',
            self::Rescheduled => 'Đổi lịch',
            self::Cancelled => 'Hủy lịch',
        };
    }
}
