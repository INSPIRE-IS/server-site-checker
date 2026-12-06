<?php

use App\Data\ApplicationDefinition;
use App\Enums\CheckKey;
use App\Enums\CheckScope;
use App\Services\RemoteCommandBuilder;

beforeEach(function () {
    config()->set('site-checker.remote.php', '/usr/bin/php8.2');
    config()->set('site-checker.remote.composer', '/usr/local/bin/composer');

    $this->application = new ApplicationDefinition(
        id: 'example-app',
        name: 'Example app',
        url: 'https://example.test',
        path: '/home/forge/example.test/current',
        systemUser: 'example',
        branch: 'main',
        codebaseGroup: 'example',
        expectedHttpStatuses: [200, 302],
        enabled: true,
        backupLogPrefix: 'example-app',
    );
});

test('server commands are constructed from the fixed allowlist', function (CheckKey $check, string $expected) {
    $command = app(RemoteCommandBuilder::class)->build($check);

    expect($command->check)->toBe($check)
        ->and($command->command)->toBe($expected);
})->with([
    [CheckKey::ConfiguredPhpVersion, "'/usr/bin/php8.2' -v"],
    [CheckKey::DefaultPhpVersion, 'php -v'],
    [CheckKey::DefaultPhpPath, 'command -v php'],
    [CheckKey::PhpModules, "'/usr/bin/php8.2' -m"],
    [CheckKey::DiskUsage, 'df -h'],
    [CheckKey::QueueProcesses, "ps -eo user,pid,etimes,args | grep '[a]rtisan queue:work'"],
    [CheckKey::MemoryUsage, 'free -b'],
    [CheckKey::CpuInfo, 'lscpu'],
    [CheckKey::BlockDevices, 'lsblk -d -b -o NAME,ROTA,SIZE,MODEL,TYPE'],
    [CheckKey::Uptime, "printf 'UPTIME_SECONDS='; cut -d' ' -f1 /proc/uptime; printf 'LOAD_AVERAGES='; cut -d' ' -f1-3 /proc/loadavg"],
    [CheckKey::OperatingSystem, 'cat /etc/os-release'],
    [CheckKey::KernelVersion, 'uname -r'],
    [CheckKey::PendingUpdates, "apt list --upgradable 2>/dev/null | tail -n +2"],
]);

test('all application commands can be built without prohibited mutations', function () {
    $builder = app(RemoteCommandBuilder::class);
    $commands = collect(CheckKey::cases())
        ->filter(fn (CheckKey $check) => $check->scope() === CheckScope::Application)
        ->map(fn (CheckKey $check) => $builder->build($check, $this->application)->command);

    expect($commands)->toHaveCount(9);

    foreach ($commands as $command) {
        expect($command)
            ->not->toContain('artisan test')
            ->not->toContain('artisan migrate ')
            ->not->toContain('schedule:run')
            ->not->toContain('queue:work')
            ->not->toContain('queue:restart')
            ->not->toContain('composer install')
            ->not->toContain('composer update')
            ->not->toContain('npm ')
            ->not->toContain('sudo ');
    }
});

test('application paths cannot inject additional commands', function () {
    $application = new ApplicationDefinition(
        id: 'quoted-app',
        name: 'Quoted app',
        url: 'https://example.test',
        path: "/home/forge/O'Brien; touch /tmp/unsafe/current",
        systemUser: 'example',
        branch: 'main',
        codebaseGroup: 'example',
        expectedHttpStatuses: [200],
        enabled: true,
    );

    $command = app(RemoteCommandBuilder::class)->build(CheckKey::LaravelVersion, $application)->command;

    expect($command)->toBe(
        "cd -- '/home/forge/O'\"'\"'Brien; touch /tmp/unsafe/current' && '/usr/bin/php8.2' artisan --version --no-ansi"
    );
});

test('arbitrary command strings cannot be supplied to the command builder', function () {
    expect(fn () => app(RemoteCommandBuilder::class)->build('rm -rf /'))
        ->toThrow(TypeError::class);
});

test('application checks require an application definition', function () {
    expect(fn () => app(RemoteCommandBuilder::class)->build(CheckKey::LaravelVersion))
        ->toThrow(InvalidArgumentException::class, 'requires an application');
});

test('HTTP checks cannot be converted to shell commands', function () {
    expect(fn () => app(RemoteCommandBuilder::class)->build(CheckKey::PublicUrl, $this->application))
        ->toThrow(InvalidArgumentException::class, 'not remote shell commands');
});
