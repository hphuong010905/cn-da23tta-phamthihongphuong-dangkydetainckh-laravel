<?php

namespace App\Enums;

enum PostReviewInspectionOutcome: string
{
    case Accepted = 'accepted';
    case Returned = 'returned';
    case Unresolved = 'unresolved';

    public function label(): string
    {
        return match ($this) {
            self::Accepted => 'Đã xác nhận hoàn thiện',
            self::Returned => 'Trả hồ sơ để hoàn thiện lại',
            self::Unresolved => 'Chưa đáp ứng · chờ cán bộ xem xét',
        };
    }
}
