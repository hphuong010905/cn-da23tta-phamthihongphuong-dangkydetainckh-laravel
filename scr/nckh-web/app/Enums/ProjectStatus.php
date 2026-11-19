<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Submitted = 'submitted';
    case Received = 'received';
    case SupplementationRequested = 'supplementation_requested';

    /** @return list<string> */
    public static function finishedValues(): array
    {
        // No project completion status has been approved in the current workflow.
        return [];
    }

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Đã gửi',
            self::Received => 'Đã tiếp nhận',
            self::SupplementationRequested => 'Cần bổ sung',
        };
    }
}
