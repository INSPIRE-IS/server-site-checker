<?php

namespace App\Http\Controllers;

use App\Enums\CheckerRunStatus;
use App\Http\Requests\StoreCheckerRunRequest;
use App\Jobs\RunSiteChecks;
use App\Models\CheckerRun;
use App\Services\CheckerConfigurationValidator;
use App\Services\CheckerEnvironmentGuard;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;

class CheckerRunController extends Controller
{
    public function store(
        StoreCheckerRunRequest $request,
        CheckerEnvironmentGuard $guard,
        CheckerConfigurationValidator $configuration,
    ): RedirectResponse {
        $guard->ensureChecksAreAllowed();
        $configuration->ensureReady();

        try {
            $run = Cache::lock('site-checker:start-run', 10)->block(3, function () use ($request): ?CheckerRun {
                $activeRunExists = CheckerRun::query()
                    ->whereIn('status', [CheckerRunStatus::Queued, CheckerRunStatus::Running])
                    ->exists();

                if ($activeRunExists) {
                    return null;
                }

                $run = CheckerRun::query()->create([
                    'user_id' => $request->user()->id,
                    'type' => $request->runType(),
                    'profile' => $request->profile(),
                    'status' => CheckerRunStatus::Queued,
                ]);

                RunSiteChecks::dispatch($run->id);

                return $run;
            });
        } catch (LockTimeoutException) {
            $run = null;
        }

        if ($run === null) {
            return back()->withErrors([
                'run' => 'A snapshot is already queued or running.',
            ]);
        }

        $route = $run->profile === \App\Enums\CheckerRunProfile::Full ? 'snapshots.index' : 'dashboard';

        return redirect()
            ->route($route, $route === 'snapshots.index' ? ['snapshot' => $run->id] : [])
            ->with('status', $run->profile->label().' refresh queued. Keep the queue worker running to process it.');
    }

    public function status(CheckerRun $checkerRun): JsonResponse
    {
        return response()->json([
            'id' => $checkerRun->id,
            'status' => $checkerRun->status->value,
            'progress' => $checkerRun->progress,
            'completed_checks' => $checkerRun->completed_checks,
            'total_checks' => $checkerRun->total_checks,
            'finished' => ! $checkerRun->status->isActive(),
            'dashboard_url' => $checkerRun->profile === \App\Enums\CheckerRunProfile::Full
                ? route('snapshots.index', ['snapshot' => $checkerRun->id])
                : route('dashboard'),
        ]);
    }
}
