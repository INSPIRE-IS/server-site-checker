<?php

use App\Services\OutputSanitizer;

test('sensitive values and private keys are redacted', function () {
    $output = <<<'OUTPUT'
DB_PASSWORD=super-secret
API_KEY: "abc123"
-----BEGIN OPENSSH PRIVATE KEY-----
private-material
-----END OPENSSH PRIVATE KEY-----
OUTPUT;

    $sanitized = app(OutputSanitizer::class)->sanitize($output);

    expect($sanitized)
        ->toContain('DB_PASSWORD=[REDACTED]')
        ->toContain('API_KEY=[REDACTED]')
        ->toContain('[REDACTED PRIVATE KEY]')
        ->not->toContain('super-secret')
        ->not->toContain('abc123')
        ->not->toContain('private-material');
});

test('output is truncated to the configured byte limit', function () {
    config()->set('site-checker.output_limit_bytes', 256);

    $sanitized = app(OutputSanitizer::class)->sanitize(str_repeat('é', 300));

    expect(strlen($sanitized))->toBeLessThanOrEqual(256)
        ->and($sanitized)->toEndWith("\n...[output truncated]")
        ->and(mb_check_encoding($sanitized, 'UTF-8'))->toBeTrue();
});

test('credentials embedded in git remote URLs are redacted', function () {
    $sanitized = app(OutputSanitizer::class)->sanitize(
        'https://deploy-user:private-token@example.test/owner/repository.git'
    );

    expect($sanitized)
        ->toBe('https://[REDACTED]@example.test/owner/repository.git')
        ->not->toContain('deploy-user')
        ->not->toContain('private-token');
});
