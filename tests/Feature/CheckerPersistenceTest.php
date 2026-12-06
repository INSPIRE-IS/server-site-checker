<?php

use App\Enums\CheckerRunStatus;
use App\Enums\CheckerRunType;
use App\Enums\CheckKey;
use App\Enums\CheckScope;
use App\Enums\CheckStatus;
use App\Models\CheckerResult;
use App\Models\CheckerRun;

test('checker runs and results persist typed snapshot data', function () {
    $run = CheckerRun::factory()->create([
        'type' => CheckerRunType::Baseline,
        'status' => CheckerRunStatus::Running,
        'summary' => ['php_version' => '8.2.35'],
        'started_at' => now(),
    ]);

    $result = CheckerResult::factory()->for($run, 'run')->create([
        'scope' => CheckScope::Application,
        'check_key' => CheckKey::Migrations,
        'status' => CheckStatus::Warning,
        'application_id' => 'example-app',
        'application_name' => 'Example app',
        'exit_code' => 0,
        'duration_ms' => 125,
        'has_pending_migrations' => true,
        'data' => ['pending_count' => 1],
    ]);

    expect($run->fresh()->type)->toBe(CheckerRunType::Baseline)
        ->and($run->fresh()->status)->toBe(CheckerRunStatus::Running)
        ->and($run->fresh()->summary)->toBe(['php_version' => '8.2.35'])
        ->and($result->fresh()->scope)->toBe(CheckScope::Application)
        ->and($result->fresh()->check_key)->toBe(CheckKey::Migrations)
        ->and($result->fresh()->status)->toBe(CheckStatus::Warning)
        ->and($result->fresh()->has_pending_migrations)->toBeTrue()
        ->and($run->results()->count())->toBe(1);
});

test('deleting a run also deletes its results', function () {
    $run = CheckerRun::factory()->create();
    $result = CheckerResult::factory()->for($run, 'run')->create();

    $run->delete();

    expect(CheckerResult::find($result->id))->toBeNull();
});
