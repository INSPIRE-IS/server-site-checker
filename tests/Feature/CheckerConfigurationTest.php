<?php

test('configured applications are complete and contain no placeholder paths', function () {
    $applications = config('site-checker.applications');

    expect($applications)->toHaveCount(6);

    foreach ($applications as $application) {
        expect($application)
            ->toHaveKeys([
                'id',
                'name',
                'url',
                'path',
                'system_user',
                'branch',
                'codebase_group',
                'expected_http_statuses',
                'enabled',
            ])
            ->and($application['enabled'])->toBeTrue()
            ->and(filter_var($application['url'], FILTER_VALIDATE_URL))->not->toBeFalse()
            ->and($application['path'])->not->toContain('EXAMPLE')
            ->and($application['expected_http_statuses'])->toBe([200, 302]);
    }
});

test('private key configuration stores only a path', function () {
    expect(config('site-checker.ssh'))->toHaveKey('private_key_path')
        ->and(config('site-checker'))->not->toHaveKey('private_key')
        ->and(config('site-checker'))->not->toHaveKey('password');
});
