<?php

use App\Data\CommandExecution;
use App\Enums\CheckKey;
use App\Enums\CheckStatus;
use App\Services\CheckResultParser;

function execution(?int $exitCode, string $stdout = '', string $stderr = ''): CommandExecution
{
    return new CommandExecution($exitCode, $stdout, $stderr, 10);
}

test('PHP versions are parsed from version output', function () {
    $result = (new CheckResultParser)->parse(
        CheckKey::ConfiguredPhpVersion,
        execution(0, "PHP 8.2.35 (cli) (built: Sep 24 2026)\n"),
    );

    expect($result->status)->toBe(CheckStatus::Passed)
        ->and($result->data['php_version'])->toBe('8.2.35');
});

test('PHP modules are normalized and sorted', function () {
    $result = (new CheckResultParser)->parse(
        CheckKey::PhpModules,
        execution(0, "[PHP Modules]\nZend OPcache\ncurl\njson\n\n[Zend Modules]\nZend OPcache\n"),
    );

    expect($result->status)->toBe(CheckStatus::Passed)
        ->and($result->data['modules'])->toBe(['curl', 'json', 'Zend OPcache']);
});

test('queue workers are parsed into structured inventory', function () {
    $result = (new CheckResultParser)->parse(
        CheckKey::QueueProcesses,
        execution(0, "forge 1234 3600 /usr/bin/php8.2 /home/forge/example/current/artisan queue:work --sleep=3\n"),
    );

    expect($result->status)->toBe(CheckStatus::Passed)
        ->and($result->data['worker_count'])->toBe(1)
        ->and($result->data['workers'][0])->toMatchArray([
            'user' => 'forge',
            'pid' => 1234,
            'elapsed_seconds' => 3600,
        ]);
});

test('no queue workers is a warning rather than a command failure', function () {
    $result = (new CheckResultParser)->parse(CheckKey::QueueProcesses, execution(1));

    expect($result->status)->toBe(CheckStatus::Warning)
        ->and($result->data['worker_count'])->toBe(0);
});

test('pending migrations are detected without changing the database', function () {
    $result = (new CheckResultParser)->parse(
        CheckKey::Migrations,
        execution(0, "2026_01_01_000000_create_example_table ........ Pending\n"),
    );

    expect($result->status)->toBe(CheckStatus::Warning)
        ->and($result->hasPendingMigrations)->toBeTrue();
});

test('completed migrations pass', function () {
    $result = (new CheckResultParser)->parse(
        CheckKey::Migrations,
        execution(0, "2026_01_01_000000_create_example_table ........ [1] Ran\n"),
    );

    expect($result->status)->toBe(CheckStatus::Passed)
        ->and($result->hasPendingMigrations)->toBeFalse();
});

test('pending migrations are detected in the Laravel 8 Ran question format', function () {
    $output = <<<'OUTPUT'
+------+------------------------------------------+-------+
| Ran? | Migration                                | Batch |
+------+------------------------------------------+-------+
| Yes  | 2024_01_01_000000_create_example_table  | 1     |
| No   | 2026_01_01_000000_add_example_column    |       |
+------+------------------------------------------+-------+
OUTPUT;

    $result = (new CheckResultParser)->parse(CheckKey::Migrations, execution(0, $output));

    expect($result->status)->toBe(CheckStatus::Warning)
        ->and($result->hasPendingMigrations)->toBeTrue();
});

test('non-zero command exits fail before output parsing', function () {
    $result = (new CheckResultParser)->parse(
        CheckKey::ComposerRequirements,
        execution(2, '', 'requirements not satisfied'),
    );

    expect($result->status)->toBe(CheckStatus::Failed)
        ->and($result->data['exit_code'])->toBe(2);
});

test('HTTP checks cannot be parsed as SSH command output', function () {
    expect(fn () => (new CheckResultParser)->parse(CheckKey::PublicUrl, execution(0)))
        ->toThrow(InvalidArgumentException::class);
});

test('a recent verified backup log passes', function () {
    \Illuminate\Support\Carbon::setTestNow('2026-11-16 12:00:00');
    $completed = now()->subHours(8)->timestamp;

    $result = (new CheckResultParser)->parse(
        CheckKey::BackupStatus,
        execution(0, "MODIFIED_EPOCH={$completed}\nVERIFIED_SUCCESS=1\nLOG_TAIL_START\nBackup and remote size verification completed successfully\n"),
    );

    expect($result->status)->toBe(CheckStatus::Passed)
        ->and($result->data['verified'])->toBeTrue()
        ->and($result->data['age_hours'])->toBe(8.0)
        ->and($result->data['fresh'])->toBeTrue();
});

test('an old verified backup warns and an incomplete backup fails', function () {
    \Illuminate\Support\Carbon::setTestNow('2026-11-16 12:00:00');
    $old = now()->subHours(40)->timestamp;

    $stale = (new CheckResultParser)->parse(
        CheckKey::BackupStatus,
        execution(0, "MODIFIED_EPOCH={$old}\nVERIFIED_SUCCESS=1\n"),
    );
    $incomplete = (new CheckResultParser)->parse(
        CheckKey::BackupStatus,
        execution(0, "MODIFIED_EPOCH=".now()->timestamp."\nVERIFIED_SUCCESS=0\n"),
    );

    expect($stale->status)->toBe(CheckStatus::Warning)
        ->and($incomplete->status)->toBe(CheckStatus::Failed);
});

test('memory and uptime output become dashboard metrics', function () {
    $parser = new CheckResultParser;
    $memory = $parser->parse(
        CheckKey::MemoryUsage,
        execution(0, "              total        used        free      shared  buff/cache   available\nMem:     8589934592  4294967296  1000000000  0  2000000000  3294967296\n"),
    );
    $uptime = $parser->parse(
        CheckKey::Uptime,
        execution(0, "UPTIME_SECONDS=90000.00\nLOAD_AVERAGES=0.10 0.20 0.30\n"),
    );

    expect($memory->data['used_percent'])->toBe(50.0)
        ->and($uptime->data)->toMatchArray([
            'uptime_seconds' => 90000,
            'load_1' => 0.1,
            'load_5' => 0.2,
            'load_15' => 0.3,
        ]);
});
