<?php

namespace App\Services;

use App\Exceptions\CheckerDisabledException;
use Illuminate\Contracts\Foundation\Application;

class CheckerEnvironmentGuard
{
    public function __construct(private readonly Application $app) {}

    public function allowsChecks(): bool
    {
        return $this->app->environment('local', 'testing')
            || (bool) config('site-checker.enabled', false);
    }

    public function ensureChecksAreAllowed(): void
    {
        if (! $this->allowsChecks()) {
            throw CheckerDisabledException::forEnvironment($this->app->environment());
        }
    }
}
