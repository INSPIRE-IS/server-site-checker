<?php

use App\Contracts\SshClient;
use App\Data\CommandExecution;
use App\Data\RemoteCommand;
use App\Enums\CheckerRunStatus;
use App\Enums\CheckerRunType;
use App\Enums\CheckKey;
use App\Enums\CheckStatus;
use App\Jobs\RunSiteChecks;
use App\Models\CheckerRun;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;

test('a snapshot continues when one application check fails', function () {
    $applications = config('site-checker.applications');
    $applications = array_map(function (array $application): array {
        $application['enabled'] = false;

        return $application;
    }, $applications);
    $applications[0]['enabled'] = true;
    $applications[0]['url'] = 'https://campus-africa.example.test';
    $applications[0]['path'] = '/home/forge/campus-africa.example.test/current';
    config()->set('site-checker.applications', $applications);

    Http::fake(['*' => Http::response('', 200)]);

    $this->mock(SshClient::class, function (MockInterface $mock) {
        $mock->shouldReceive('execute')
            ->times(22)
            ->andReturnUsing(function (RemoteCommand $command): CommandExecution {
                if ($command->check === CheckKey::LaravelVersion) {
                    throw new RuntimeException('Simulated application failure');
                }

                $stdout = match ($command->check) {
                    CheckKey::ConfiguredPhpVersion,
                    CheckKey::DefaultPhpVersion => "PHP 8.2.35 (cli)\n",
                    CheckKey::DefaultPhpPath => "/usr/bin/php\n",
                    CheckKey::PhpModules => "[PHP Modules]\ncurl\njson\n",
                    CheckKey::QueueProcesses => "forge 123 60 php artisan queue:work\n",
                    CheckKey::MemoryUsage => "              total        used        free      shared  buff/cache   available\nMem:     8589934592  4294967296  1000000000  0  2000000000  3294967296\n",
                    CheckKey::CpuInfo => "Architecture: x86_64\nCPU(s): 4\nModel name: Example CPU\n",
                    CheckKey::DiskUsage => "Filesystem Size Used Avail Use% Mounted on\n/dev/vda1 100G 40G 60G 40% /\n",
                    CheckKey::BlockDevices => "NAME ROTA SIZE MODEL TYPE\nvda 0 107374182400 Example disk\n",
                    CheckKey::Uptime => "UPTIME_SECONDS=86400.00\nLOAD_AVERAGES=0.10 0.20 0.30\n",
                    CheckKey::OperatingSystem => "PRETTY_NAME=\"Ubuntu 24.04 LTS\"\n",
                    CheckKey::KernelVersion => "6.8.0-example\n",
                    CheckKey::BackupStatus => "MODIFIED_EPOCH=".now()->timestamp."\nVERIFIED_SUCCESS=1\nLOG_TAIL_START\nBackup and remote size verification completed successfully\n",
                    CheckKey::ResolvedPath => "/home/forge/example/releases/1\n",
                    CheckKey::Migrations => "create_example_table ........ Pending\n",
                    default => '',
                };

                return new CommandExecution(0, $stdout, '', 5);
            });
    });

    $run = CheckerRun::factory()->create([
        'type' => CheckerRunType::Baseline,
        'status' => CheckerRunStatus::Queued,
    ]);

    app()->call([new RunSiteChecks($run->id), 'handle']);

    $run->refresh();

    expect($run->status)->toBe(CheckerRunStatus::Completed)
        ->and($run->progress)->toBe(100)
        ->and($run->total_checks)->toBe(23)
        ->and($run->completed_checks)->toBe(23)
        ->and($run->summary['php_version'])->toBe('8.2.35')
        ->and($run->summary['php_modules'])->toBe(['curl', 'json'])
        ->and($run->results)->toHaveCount(23)
        ->and($run->results->where('status', CheckStatus::Failed))->toHaveCount(1)
        ->and($run->results->firstWhere('check_key', CheckKey::LaravelVersion)->status)->toBe(CheckStatus::Failed)
        ->and($run->results->firstWhere('check_key', CheckKey::Migrations)->has_pending_migrations)->toBeTrue()
        ->and($run->results->firstWhere('check_key', CheckKey::PublicUrl)->http_status_code)->toBe(200);
});

test('snapshot jobs use a global uniqueness key and overlap lock', function () {
    $job = new RunSiteChecks(123);

    expect($job->uniqueId())->toBe('site-checker-run')
        ->and($job->middleware())->toHaveCount(1)
        ->and($job->middleware()[0])->toBeInstanceOf(WithoutOverlapping::class);
});

test('a fatal job failure updates the snapshot without exposing its message', function () {
    $run = CheckerRun::factory()->create([
        'status' => CheckerRunStatus::Running,
    ]);

    (new RunSiteChecks($run->id))->failed(new RuntimeException('secret detail'));

    expect($run->fresh()->status)->toBe(CheckerRunStatus::Failed)
        ->and($run->fresh()->failure_reason)->toBe(RuntimeException::class)
        ->and($run->fresh()->failure_reason)->not->toContain('secret detail');
});
