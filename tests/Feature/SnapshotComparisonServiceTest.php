<?php

use App\Enums\CheckerRunStatus;
use App\Enums\CheckerRunType;
use App\Enums\CheckKey;
use App\Enums\CheckScope;
use App\Enums\CheckStatus;
use App\Models\CheckerResult;
use App\Models\CheckerRun;
use App\Services\SnapshotComparisonService;

function addComparisonResult(CheckerRun $run, array $attributes): CheckerResult
{
    return CheckerResult::factory()->for($run, 'run')->create([
        'application_id' => 'campus-africa-live',
        'application_name' => 'Campus Africa live',
        ...$attributes,
    ]);
}

test('snapshots are compared deterministically across operational signals', function () {
    $before = CheckerRun::factory()->create([
        'type' => CheckerRunType::Baseline,
        'status' => CheckerRunStatus::Completed,
        'summary' => [
            'php_version' => '8.2.27',
            'php_modules' => ['curl', 'json', 'mbstring'],
        ],
    ]);
    $after = CheckerRun::factory()->create([
        'type' => CheckerRunType::PostUpdate,
        'status' => CheckerRunStatus::Completed,
        'summary' => [
            'php_version' => '8.2.35',
            'php_modules' => ['curl', 'intl', 'json'],
        ],
    ]);

    addComparisonResult($before, ['scope' => CheckScope::Application, 'check_key' => CheckKey::LaravelVersion, 'status' => CheckStatus::Passed]);
    addComparisonResult($after, ['scope' => CheckScope::Application, 'check_key' => CheckKey::LaravelVersion, 'status' => CheckStatus::Failed]);
    addComparisonResult($before, ['scope' => CheckScope::Application, 'check_key' => CheckKey::ComposerRequirements, 'status' => CheckStatus::Passed]);
    addComparisonResult($after, ['scope' => CheckScope::Application, 'check_key' => CheckKey::ComposerRequirements, 'status' => CheckStatus::Failed]);
    addComparisonResult($before, ['scope' => CheckScope::Http, 'check_key' => CheckKey::PublicUrl, 'status' => CheckStatus::Passed, 'http_status_code' => 200, 'response_time_ms' => 100]);
    addComparisonResult($after, ['scope' => CheckScope::Http, 'check_key' => CheckKey::PublicUrl, 'status' => CheckStatus::Failed, 'http_status_code' => 503, 'response_time_ms' => 500]);
    addComparisonResult($before, ['scope' => CheckScope::Application, 'check_key' => CheckKey::Migrations, 'status' => CheckStatus::Passed, 'has_pending_migrations' => false]);
    addComparisonResult($after, ['scope' => CheckScope::Application, 'check_key' => CheckKey::Migrations, 'status' => CheckStatus::Warning, 'has_pending_migrations' => true]);
    addComparisonResult($before, [
        'scope' => CheckScope::Server,
        'application_id' => null,
        'application_name' => null,
        'check_key' => CheckKey::QueueProcesses,
        'status' => CheckStatus::Passed,
        'data' => ['workers' => [['command' => 'php /home/forge/example/artisan queue:work']]],
    ]);
    addComparisonResult($after, [
        'scope' => CheckScope::Server,
        'application_id' => null,
        'application_name' => null,
        'check_key' => CheckKey::QueueProcesses,
        'status' => CheckStatus::Warning,
        'data' => ['workers' => []],
    ]);

    $comparison = app(SnapshotComparisonService::class)->compare($before, $after);

    expect($comparison->phpVersion)->toBe([
        'before' => '8.2.27',
        'after' => '8.2.35',
        'changed' => true,
    ])->and($comparison->extensions)->toBe([
        'added' => ['intl'],
        'removed' => ['mbstring'],
    ])->and($comparison->passToFail)->toHaveCount(1)
        ->and($comparison->composerChanges)->toHaveCount(1)
        ->and($comparison->httpStatusChanges)->toHaveCount(1)
        ->and($comparison->responseRegressions[0]['increase_percent'])->toBe(400)
        ->and($comparison->missingQueueWorkers)->toBe([['command' => 'php /home/forge/example/artisan queue:work']])
        ->and($comparison->newPendingMigrations)->toBe([['application' => 'Campus Africa live']])
        ->and($comparison->plainText)->toContain('PHP: 8.2.27 -> 8.2.35')
        ->and($comparison->plainText)->toContain('Response regression: Campus Africa live 100ms -> 500ms (+400%)')
        ->and($comparison->markdown)->toContain('# Snapshot comparison: #'.$before->id.' → #'.$after->id)
        ->and($comparison->markdown)->toContain('New pending migrations: Campus Africa live');
});

test('a snapshot cannot be compared with itself', function () {
    $run = CheckerRun::factory()->create(['status' => CheckerRunStatus::Completed]);

    expect(fn () => app(SnapshotComparisonService::class)->compare($run, $run))
        ->toThrow(InvalidArgumentException::class, 'different snapshots');
});
