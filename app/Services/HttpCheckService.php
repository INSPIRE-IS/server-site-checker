<?php

namespace App\Services;

use App\Data\ApplicationDefinition;
use App\Data\HttpCheckResult;
use App\Enums\CheckStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HttpCheckService
{
    public function __construct(private readonly CheckerEnvironmentGuard $guard) {}

    public function run(ApplicationDefinition $application): HttpCheckResult
    {
        $this->guard->ensureChecksAreAllowed();
        $startedAt = hrtime(true);

        try {
            $response = Http::timeout((int) config('site-checker.ssh.timeout', 30))
                ->withOptions([
                    'allow_redirects' => [
                        'max' => 10,
                        'strict' => true,
                        'referer' => false,
                        'track_redirects' => true,
                    ],
                ])
                ->get($application->url);

            $responseTimeMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
            $redirectHistory = $response->headers()['X-Guzzle-Redirect-History'] ?? [];
            $finalUrl = $redirectHistory !== []
                ? (string) end($redirectHistory)
                : (string) ($response->effectiveUri() ?? $application->url);
            $status = in_array($response->status(), $application->expectedHttpStatuses, true)
                ? CheckStatus::Passed
                : CheckStatus::Failed;

            Log::info('Public URL check completed.', [
                'application_id' => $application->id,
                'status_code' => $response->status(),
                'redirect_count' => count($redirectHistory),
                'duration_ms' => $responseTimeMs,
            ]);

            return new HttpCheckResult(
                status: $status,
                statusCode: $response->status(),
                finalUrl: $finalUrl,
                redirectCount: count($redirectHistory),
                responseTimeMs: $responseTimeMs,
            );
        } catch (ConnectionException $exception) {
            $responseTimeMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

            Log::warning('Public URL check failed to connect.', [
                'application_id' => $application->id,
                'exception' => $exception::class,
                'duration_ms' => $responseTimeMs,
            ]);

            return new HttpCheckResult(
                status: CheckStatus::Failed,
                statusCode: null,
                finalUrl: $application->url,
                redirectCount: 0,
                responseTimeMs: $responseTimeMs,
                error: 'Connection failed.',
            );
        }
    }
}
