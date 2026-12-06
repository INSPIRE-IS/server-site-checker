<?php

use App\Exceptions\CheckerDisabledException;
use App\Services\CheckerEnvironmentGuard;

test('checks are allowed in local and testing environments without explicit enablement', function (string $environment) {
    $this->app->detectEnvironment(fn () => $environment);
    config()->set('site-checker.enabled', false);

    expect(app(CheckerEnvironmentGuard::class)->allowsChecks())->toBeTrue();
})->with(['local', 'testing']);

test('checks are refused outside local environments unless explicitly enabled', function () {
    $this->app->detectEnvironment(fn () => 'production');
    config()->set('site-checker.enabled', false);

    expect(fn () => app(CheckerEnvironmentGuard::class)->ensureChecksAreAllowed())
        ->toThrow(CheckerDisabledException::class);

    config()->set('site-checker.enabled', true);

    expect(app(CheckerEnvironmentGuard::class)->allowsChecks())->toBeTrue();
});
