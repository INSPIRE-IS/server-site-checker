<?php

namespace App\Support;

use InvalidArgumentException;

final class PosixShell
{
    public static function quote(string $value): string
    {
        if (str_contains($value, "\0")) {
            throw new InvalidArgumentException('Shell arguments cannot contain null bytes.');
        }

        return "'".str_replace("'", "'\"'\"'", $value)."'";
    }
}
