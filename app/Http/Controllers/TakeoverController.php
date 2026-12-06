<?php

namespace App\Http\Controllers;

use App\Enums\CheckerRunStatus;
use App\Jobs\RunTakeoverInventory;
use App\Models\TakeoverRun;
use App\Services\BackupCostAnalysisService;
use App\Services\TakeoverReadinessService;
use App\Services\TakeoverWorkspaceService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TakeoverController extends Controller
{
    public function index(
        Request $request,
        TakeoverReadinessService $readiness,
        TakeoverWorkspaceService $workspace,
    ): View {
        $runs = TakeoverRun::query()->latest()->limit(25)->get();
        $selectedRun = $request->integer('inventory')
            ? TakeoverRun::query()->with('items')->findOrFail($request->integer('inventory'))
            : TakeoverRun::query()->with('items')->latest()->first();

        return view('takeover.index', [
            'runs' => $runs,
            'selectedRun' => $selectedRun,
            'items' => $selectedRun?->items
                ->sortBy(fn ($item): string => ($item->application_name ?? 'Server').'|'.$item->key->value)
                ->values() ?? collect(),
            'inventoryReadiness' => $readiness->inventory(),
            'backupReadiness' => $readiness->backup(),
            'workspaceConfiguration' => $workspace->configuration(),
            'artifacts' => $workspace->artifacts(),
        ]);
    }

    public function howTo(TakeoverWorkspaceService $workspace): View
    {
        return view('takeover.how-to', [
            'workspaceConfiguration' => $workspace->configuration(),
            'artifacts' => $workspace->artifacts(),
        ]);
    }

    public function backupOptions(BackupCostAnalysisService $costs): View
    {
        return view('takeover.backup-options', $costs->analysis());
    }

    public function store(Request $request, TakeoverReadinessService $readiness): RedirectResponse
    {
        $readiness->ensureInventoryReady();

        try {
            $run = Cache::lock('takeover:start-inventory', 10)->block(3, function () use ($request): ?TakeoverRun {
                if (TakeoverRun::query()->whereIn('status', [CheckerRunStatus::Queued, CheckerRunStatus::Running])->exists()) {
                    return null;
                }

                $run = TakeoverRun::query()->create([
                    'user_id' => $request->user()->id,
                    'status' => CheckerRunStatus::Queued,
                ]);

                RunTakeoverInventory::dispatch($run->id);

                return $run;
            });
        } catch (LockTimeoutException) {
            $run = null;
        }

        if ($run === null) {
            return back()->withErrors(['run' => 'A takeover inventory is already queued or running.']);
        }

        return redirect()
            ->route('takeover.index', ['inventory' => $run->id])
            ->with('status', 'Read-only takeover inventory queued. Keep the takeover queue worker running.');
    }

    public function status(TakeoverRun $takeoverRun): JsonResponse
    {
        return response()->json([
            'id' => $takeoverRun->id,
            'status' => $takeoverRun->status->value,
            'progress' => $takeoverRun->progress,
            'completed_checks' => $takeoverRun->completed_steps,
            'total_checks' => $takeoverRun->total_steps,
            'finished' => ! $takeoverRun->status->isActive(),
            'dashboard_url' => route('takeover.index', ['inventory' => $takeoverRun->id]),
        ]);
    }
}
