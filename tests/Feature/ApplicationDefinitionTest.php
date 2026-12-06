<?php

use App\Data\ApplicationDefinition;
use App\Services\ConfiguredApplications;

test('configured applications are converted to immutable definitions', function () {
    $application = app(ConfiguredApplications::class)->all()->first();

    expect($application)->toBeInstanceOf(ApplicationDefinition::class)
        ->and($application->id)->toBe('campus-africa-live')
        ->and($application->systemUser)->toBe('campusafrica')
        ->and($application->enabled)->toBeTrue()
        ->and($application->expectedHttpStatuses)->toBe([200, 302]);
});

test('only enabled applications are returned for checks', function () {
    $configuration = config('site-checker.applications');
    $configuration = array_map(function (array $application): array {
        $application['enabled'] = false;

        return $application;
    }, $configuration);
    $configuration[1]['enabled'] = true;
    config()->set('site-checker.applications', $configuration);

    $enabled = app(ConfiguredApplications::class)->enabled();

    expect($enabled)->toHaveCount(1)
        ->and($enabled->sole()->id)->toBe('campus-africa-staging');
});

test('unsafe application paths are refused', function () {
    $configuration = config('site-checker.applications.0');
    $configuration['path'] = 'relative/path';

    expect(fn () => ApplicationDefinition::fromArray($configuration))
        ->toThrow(InvalidArgumentException::class, 'absolute POSIX');
});

test('unsafe application system users are refused', function () {
    $configuration = config('site-checker.applications.0');
    $configuration['system_user'] = 'root; id';

    expect(fn () => ApplicationDefinition::fromArray($configuration))
        ->toThrow(InvalidArgumentException::class, 'valid POSIX usernames');
});

test('application IDs must be unique', function () {
    $configuration = config('site-checker.applications');
    $configuration[1]['id'] = $configuration[0]['id'];
    config()->set('site-checker.applications', $configuration);

    expect(fn () => app(ConfiguredApplications::class)->all())
        ->toThrow(InvalidArgumentException::class, 'must be unique');
});
