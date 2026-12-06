<?php

namespace App\Http\Controllers;

use App\Services\CheckerConfigurationValidator;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SnapshotController extends Controller
{
    public function __invoke(
        Request $request,
        DashboardService $dashboard,
        CheckerConfigurationValidator $configuration,
    ): View {
        $runId = $request->integer('snapshot') ?: null;
        $status = $request->string('status')->toString() ?: null;
        $application = $request->string('application')->toString() ?: null;

        return view('snapshots.index', [
            ...$dashboard->dashboard($runId, $status, $application),
            'filters' => compact('status', 'application'),
            'readiness' => $configuration->inspect(),
        ]);
    }
}
