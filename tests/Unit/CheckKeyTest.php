<?php

use App\Enums\CheckKey;
use App\Enums\CheckScope;

test('each fixed check key has the expected scope', function () {
    expect(CheckKey::ConfiguredPhpVersion->scope())->toBe(CheckScope::Server)
        ->and(CheckKey::QueueProcesses->scope())->toBe(CheckScope::Server)
        ->and(CheckKey::LaravelVersion->scope())->toBe(CheckScope::Application)
        ->and(CheckKey::Migrations->scope())->toBe(CheckScope::Application)
        ->and(CheckKey::PublicUrl->scope())->toBe(CheckScope::Http);
});
