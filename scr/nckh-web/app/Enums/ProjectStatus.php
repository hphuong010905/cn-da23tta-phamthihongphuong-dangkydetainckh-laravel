<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Submitted = 'submitted';
    case Received = 'received';
    case SupplementationRequested = 'supplementation_requested';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Đã gửi',
            self::Received => 'Đã tiếp nhận',
            self::SupplementationRequested => 'Cần bổ sung',
        };
    }
}
