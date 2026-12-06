<?php

use App\Data\ApplicationDefinition;
use App\Enums\CheckScope;
use App\Enums\TakeoverInventoryKey;
use App\Services\TakeoverInventoryCommandBuilder;

beforeEach(function () {
    config()->set('site-checker.remote.php', '/usr/bin/php8.2');

    $this->application = new ApplicationDefinition(
        id: 'example-app',
        name: 'Example app',
        url: 'https://example.test',
        path: '/home/example/example.test/current',
        systemUser: 'example',
        branch: 'main',
        codebaseGroup: 'example',
        expectedHttpStatuses: [200],
        enabled: true,
    );
});

test('every takeover inventory command comes from the fixed allowlist', function () {
    $builder = app(TakeoverInventoryCommandBuilder::class);

    foreach (TakeoverInventoryKey::cases() as $key) {
        $application = $key->scope() === CheckScope::Application ? $this->application : null;
        $command = $builder->build($key, $application);

        expect($command->check)->toBe($key)
            ->and($command->command)
            ->not->toContain('sudo ')
            ->not->toContain('mysqldump')
            ->not->toContain('tar ')
            ->not->toContain('rsync ')
            ->not->toContain('rm ')
            ->not->toContain('cat .env')
            ->not->toContain('artisan migrate')
            ->not->toContain('composer install');
    }
});

test('environment inventory records metadata without reading its contents', function () {
    $command = app(TakeoverInventoryCommandBuilder::class)
        ->build(TakeoverInventoryKey::EnvironmentMetadata, $this->application)
        ->command;

    expect($command)
        ->toContain('stat -c')
        ->toContain('sha256sum')
        ->not->toContain('cat ')
        ->not->toContain('grep ');
});

test('only directory sizing receives an extended bounded timeout', function () {
    $builder = app(TakeoverInventoryCommandBuilder::class);

    expect($builder->build(TakeoverInventoryKey::DirectorySizes, $this->application)->timeoutSeconds)->toBe(300)
        ->and($builder->build(TakeoverInventoryKey::GitRemote, $this->application)->timeoutSeconds)->toBeNull()
        ->and($builder->build(TakeoverInventoryKey::DiskBytes)->timeoutSeconds)->toBeNull();
});

test('application paths cannot inject inventory commands', function () {
    $application = new ApplicationDefinition(
        id: 'quoted-app',
        name: 'Quoted app',
        url: 'https://example.test',
        path: "/home/example/O'Brien; touch /tmp/unsafe/current",
        systemUser: 'example',
        branch: 'main',
        codebaseGroup: 'example',
        expectedHttpStatuses: [200],
        enabled: true,
    );

    $command = app(TakeoverInventoryCommandBuilder::class)
        ->build(TakeoverInventoryKey::GitRemote, $application)
        ->command;

    expect($command)->toBe(
        "cd -- '/home/example/O'\"'\"'Brien; touch /tmp/unsafe/current' && git config --get remote.origin.url"
    );
});

test('application inventory keys require a configured application', function () {
    expect(fn () => app(TakeoverInventoryCommandBuilder::class)->build(TakeoverInventoryKey::GitRemote))
        ->toThrow(InvalidArgumentException::class, 'requires an application');
});

test('arbitrary inventory command strings cannot be supplied', function () {
    expect(fn () => app(TakeoverInventoryCommandBuilder::class)->build('cat /etc/shadow'))
        ->toThrow(TypeError::class);
});
