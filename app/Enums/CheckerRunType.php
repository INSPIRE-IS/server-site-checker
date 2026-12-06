<?php

namespace App\Enums;

enum CheckerRunType: string
{
    case Baseline = 'baseline';
    case PostUpdate = 'post_update';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Baseline => 'Baseline',
            self::PostUpdate => 'Post-update',
            self::Manual => 'Manual',
        };
    }
}
