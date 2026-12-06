<?php

use App\Data\ApplicationDefinition;
use App\Enums\CheckStatus;
use App\Services\HttpCheckService;
use Illuminate\Support\Facades\Http;

function httpApplication(array $expectedStatuses = [200, 302]): ApplicationDefinition
{
    return new ApplicationDefinition(
        id: 'example-app',
        name: 'Example app',
        url: 'https://example.test/health',
        path: '/home/forge/example.test/current',
        systemUser: 'example',
        branch: 'main',
        codebaseGroup: 'example',
        expectedHttpStatuses: $expectedStatuses,
        enabled: true,
    );
}

test('an expected public HTTP status passes', function () {
    Http::fake([
        'example.test/*' => Http::response('', 302, [
            'X-Guzzle-Redirect-History' => ['https://www.example.test/final'],
        ]),
    ]);

    $result = app(HttpCheckService::class)->run(httpApplication());

    expect($result->status)->toBe(CheckStatus::Passed)
        ->and($result->statusCode)->toBe(302)
        ->and($result->finalUrl)->toBe('https://www.example.test/final')
        ->and($result->redirectCount)->toBe(1)
        ->and($result->responseTimeMs)->toBeGreaterThanOrEqual(0);

    Http::assertSentCount(1);
});

test('an unexpected public HTTP status fails', function () {
    Http::fake(['*' => Http::response('Unavailable', 503)]);

    $result = app(HttpCheckService::class)->run(httpApplication());

    expect($result->status)->toBe(CheckStatus::Failed)
        ->and($result->statusCode)->toBe(503)
        ->and($result->redirectCount)->toBe(0);
});

test('connection failures are captured as failed checks', function () {
    Http::fake(['*' => Http::failedConnection()]);

    $result = app(HttpCheckService::class)->run(httpApplication());

    expect($result->status)->toBe(CheckStatus::Failed)
        ->and($result->statusCode)->toBeNull()
        ->and($result->error)->toBe('Connection failed.');
});
