<?php

namespace App\Http\Controllers;

use App\Services\CheckerConfigurationValidator;
use App\Services\OperationsDashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(
        OperationsDashboardService $dashboard,
        CheckerConfigurationValidator $configuration,
    ): View {
        return view('dashboard', [
            ...$dashboard->dashboard(),
            'readiness' => $configuration->inspect(),
        ]);
    }
}
