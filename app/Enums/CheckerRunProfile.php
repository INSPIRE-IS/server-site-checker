<?php

namespace App\Enums;

enum CheckerRunProfile: string
{
    case Full = 'full';
    case Backups = 'backups';
    case Sites = 'sites';
    case Resources = 'resources';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Full snapshot',
            self::Backups => 'Backups',
            self::Sites => 'Sites',
            self::Resources => 'Server resources',
        };
    }
}
