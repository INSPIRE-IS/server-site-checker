<?php

use App\Contracts\SshClient;
use App\Data\CommandExecution;
use App\Data\RemoteCommand;
use App\Enums\CheckerRunStatus;
use App\Enums\CheckStatus;
use App\Enums\TakeoverInventoryKey;
use App\Jobs\RunTakeoverInventory;
use App\Models\TakeoverRun;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Mockery\MockInterface;

test('takeover inventory records sanitized metadata and completes with optional warnings', function () {
    $keyPath = tempnam(sys_get_temp_dir(), 'takeover-key-');
    file_put_contents($keyPath, 'test-key-placeholder');

    try {
        $applications = config('site-checker.applications');
        $applications = array_map(function (array $application): array {
            $application['enabled'] = false;

            return $application;
        }, $applications);
        $applications[0]['enabled'] = true;

        config()->set('takeover.enabled', true);
        config()->set('site-checker.ssh.host', 'server.example.test');
        config()->set('site-checker.ssh.private_key_path', $keyPath);
        config()->set('site-checker.applications', $applications);

        $this->mock(SshClient::class, function (MockInterface $mock) {
            $mock->shouldReceive('execute')
                ->times(16)
                ->andReturnUsing(function (RemoteCommand $command, ?string $user): CommandExecution {
                    $stdout = match ($command->check) {
                        TakeoverInventoryKey::GitRemote => "https://deploy:private-token@example.test/owner/repository.git\n",
                        TakeoverInventoryKey::GitBranch => "main\n",
                        TakeoverInventoryKey::GitCommit => str_repeat('a', 40)."\n",
                        TakeoverInventoryKey::DirectorySizes => "80000000000\t/home/app/storage\n1000000\t/home/app/public\n",
                        TakeoverInventoryKey::DatabaseIdentity => '{"driver":"mysql","database":"campus"}',
                        TakeoverInventoryKey::UserCron => '',
                        default => "ok\n",
                    };
                    $exitCode = $command->check === TakeoverInventoryKey::UserCron ? 1 : 0;

                    if ($command->check->scope()->value === 'application') {
                        expect($user)->not->toBeNull();
                    }

                    return new CommandExecution($exitCode, $stdout, '', 5);
                });
        });

        $run = TakeoverRun::query()->create(['status' => CheckerRunStatus::Queued]);
        app()->call([new RunTakeoverInventory($run->id), 'handle']);
        $run->refresh();

        expect($run->status)->toBe(CheckerRunStatus::Completed)
            ->and($run->progress)->toBe(100)
            ->and($run->total_steps)->toBe(16)
            ->and($run->completed_steps)->toBe(16)
            ->and($run->items)->toHaveCount(16)
            ->and($run->items->where('status', CheckStatus::Warning))->toHaveCount(1)
            ->and($run->summary['repository_count'])->toBe(1);

        $remote = $run->items->firstWhere('key', TakeoverInventoryKey::GitRemote)->stdout;
        expect($remote)
            ->toContain('https://[REDACTED]@example.test')
            ->not->toContain('private-token');
    } finally {
        unlink($keyPath);
    }
});

test('takeover inventory jobs use a dedicated uniqueness key and overlap lock', function () {
    $job = new RunTakeoverInventory(123);

    expect($job->uniqueId())->toBe('takeover-inventory')
        ->and($job->middleware())->toHaveCount(1)
        ->and($job->middleware()[0])->toBeInstanceOf(WithoutOverlapping::class);
});
