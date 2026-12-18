<?php

namespace App\Http\Controllers;

use App\Enums\CheckKey;
use App\Exceptions\SshDiagnosticException;
use App\Jobs\ConfirmCheckerWorker;
use App\Services\CheckerEnvironmentGuard;
use App\Services\SshCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

class CheckerDiagnosticsController extends Controller
{
    public function store(Request $request, CheckerEnvironmentGuard $guard, SshCheckService $ssh): JsonResponse
    {
        $queue = $this->startWorkerTest($request);

        return response()->json([
            'queue' => $queue,
            'ssh' => $this->testSsh($guard, $ssh),
        ]);
    }

    public function status(Request $request, string $probe): JsonResponse
    {
        try {
            $state = Cache::get($this->cacheKey($request, $probe));
        } catch (Throwable) {
            return response()->json(['state' => 'unavailable'], 503);
        }

        abort_if($state === null, 404);

        return response()->json(['state' => $state]);
    }

    private function startWorkerTest(Request $request): array
    {
        $driver = config('queue.connections.'.config('queue.default').'.driver');
        if ($driver === 'sync') {
            return ['message' => 'The sync connection runs refreshes in the web request. A separate worker is unnecessary.'];
        }
        if ($driver === null || $driver === 'null') {
            return ['message' => 'No usable queue connection is configured. Check QUEUE_CONNECTION in the deployed environment.'];
        }

        $cacheDriver = config('cache.stores.'.config('cache.default').'.driver');
        if (in_array($cacheDriver, [null, 'array', 'null', 'failover'], true)) {
            return ['message' => 'The worker test needs a cache shared by the web app and worker, such as the database cache.'];
        }

        try {
            $probe = (string) Str::uuid();
            $cacheKey = $this->cacheKey($request, $probe);
            Cache::put($cacheKey, 'queued', now()->addMinutes(5));
            ConfirmCheckerWorker::dispatch($cacheKey)->onQueue('site-checker');

            return ['status_url' => route('checker.diagnostics.status', $probe)];
        } catch (Throwable) {
            return ['message' => 'Could not submit a worker test. Check the deployed queue and cache configuration and database migrations.'];
        }
    }

    private function testSsh(CheckerEnvironmentGuard $guard, SshCheckService $ssh): string
    {
        if (! $guard->allowsChecks()) {
            return 'SSH checks are disabled. Set CHECKER_ENABLED=true in the deployed environment.';
        }

        try {
            $result = $ssh->run(CheckKey::DefaultPhpVersion);

            return $result->succeeded()
                ? 'SSH authenticated and the PHP check passed for the server account.'
                : 'SSH authenticated, but the PHP command failed. Check the SSH account’s PHP path.';
        } catch (SshDiagnosticException $exception) {
            return $exception->getMessage();
        } catch (Throwable) {
            return 'SSH check could not start. Check the configuration warnings and the deployed Laravel log.';
        }
    }

    private function cacheKey(Request $request, string $probe): string
    {
        return 'checker:worker-probe:'.$request->user()->getAuthIdentifier().':'.$probe;
    }
}
