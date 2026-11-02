<?php

namespace App\Enums;

enum ReviewOutcome: string
{
    case Passed = 'passed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Passed => 'Đạt',
            self::Failed => 'Không đạt',
        };
    }
}
