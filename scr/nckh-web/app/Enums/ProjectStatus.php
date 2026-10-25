<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Submitted = 'submitted';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Đã gửi',
        };
    }
}
