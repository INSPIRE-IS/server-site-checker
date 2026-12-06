<?php

namespace App\Exceptions;

use RuntimeException;

class CheckerDisabledException extends RuntimeException
{
    public static function forEnvironment(string $environment): self
    {
        return new self(
            "Server Site Checker is disabled in the [{$environment}] environment. "
            .'Set CHECKER_ENABLED=true only when remote checks are intentionally enabled.'
        );
    }
}
