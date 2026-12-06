<?php

test('root configuration export is disabled unless the sensitive export gate is enabled', function () {
    config()->set('takeover.enabled', true);
    config()->set('takeover.allow_secret_export', false);

    $this->artisan('takeover:export-root-config')
        ->expectsOutputToContain('Set TAKEOVER_ALLOW_SECRET_EXPORT=true')
        ->assertFailed();
});

test('root configuration export validates connection settings before asking for a password', function () {
    config()->set('takeover.enabled', true);
    config()->set('takeover.allow_secret_export', true);
    config()->set('site-checker.ssh.host', null);

    $this->artisan('takeover:export-root-config')
        ->expectsOutputToContain('SSH host is not configured')
        ->assertFailed();
});
