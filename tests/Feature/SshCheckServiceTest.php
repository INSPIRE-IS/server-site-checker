<?php

use App\Contracts\SshClient;
use App\Data\CommandExecution;
use App\Data\RemoteCommand;
use App\Enums\CheckKey;
use App\Services\ConfiguredApplications;
use App\Services\SshCheckService;
use Mockery\MockInterface;

test('SSH checks execute only commands produced by the fixed builder', function () {
    $this->mock(SshClient::class, function (MockInterface $mock) {
        $mock->shouldReceive('execute')
            ->once()
            ->withArgs(function (RemoteCommand $command, ?string $user): bool {
                return $command->check === CheckKey::ConfiguredPhpVersion
                    && $command->command === "'/usr/bin/php8.2' -v"
                    && $user === null;
            })
            ->andReturn(new CommandExecution(
                exitCode: 0,
                stdout: "PHP 8.2.35\nDB_PASSWORD=not-for-storage",
                stderr: '',
                durationMs: 12,
            ));
    });

    $result = app(SshCheckService::class)->run(CheckKey::ConfiguredPhpVersion);

    expect($result->succeeded())->toBeTrue()
        ->and($result->stdout)->toContain('PHP 8.2.35')
        ->and($result->stdout)->toContain('DB_PASSWORD=[REDACTED]')
        ->and($result->stdout)->not->toContain('not-for-storage')
        ->and($result->durationMs)->toBe(12);
});

test('application checks use the configured isolated SSH user', function () {
    $application = app(ConfiguredApplications::class)->all()->first();

    $this->mock(SshClient::class, function (MockInterface $mock) use ($application) {
        $mock->shouldReceive('execute')
            ->once()
            ->withArgs(fn (RemoteCommand $command, ?string $user): bool => $command->check === CheckKey::StorageWritable
                && $user === $application->systemUser)
            ->andReturn(new CommandExecution(
                exitCode: 0,
                stdout: '',
                stderr: '',
                durationMs: 8,
            ));
    });

    $result = app(SshCheckService::class)->run(CheckKey::StorageWritable, $application);

    expect($result->succeeded())->toBeTrue();
});
