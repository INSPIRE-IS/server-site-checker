<?php

use App\Services\CheckerConfigurationValidator;

test('incomplete SSH and application configuration is reported without secrets', function () {
    config()->set('site-checker.ssh.host', null);
    config()->set('site-checker.ssh.private_key_path', null);
    config()->set('site-checker.applications', []);

    $readiness = app(CheckerConfigurationValidator::class)->inspect();

    expect($readiness->ready())->toBeFalse()
        ->and($readiness->issues)->toContain('Set CHECKER_SSH_HOST to the Forge server IP address or SSH hostname.')
        ->and($readiness->issues)->toContain('Set CHECKER_SSH_PRIVATE_KEY_PATH to the local private-key file.')
        ->and($readiness->issues)->toContain('Enable at least one configured application.');
});

test('valid local connection settings and one configured application are ready', function () {
    $key = tempnam(sys_get_temp_dir(), 'checker-key-');
    file_put_contents($key, 'test-key-placeholder');

    try {
        $applications = config('site-checker.applications');
        $applications[0]['enabled'] = true;
        $applications[0]['path'] = '/home/forge/apply.campusafrica.co.za';

        config()->set('site-checker.ssh.host', 'server.example.test');
        config()->set('site-checker.ssh.user', 'forge');
        config()->set('site-checker.ssh.port', 22);
        config()->set('site-checker.ssh.private_key_path', $key);
        config()->set('site-checker.applications', $applications);

        expect(app(CheckerConfigurationValidator::class)->inspect()->ready())->toBeTrue();
    } finally {
        unlink($key);
    }
});

test('enabled applications cannot retain placeholder paths', function () {
    $applications = config('site-checker.applications');
    $applications[0]['enabled'] = true;
    $applications[0]['path'] = '/home/forge/EXAMPLE-campus-africa-live';
    config()->set('site-checker.applications', $applications);

    $readiness = app(CheckerConfigurationValidator::class)->inspect();

    expect($readiness->issues)->toContain('Replace the placeholder remote path for Campus Africa live.');
});
