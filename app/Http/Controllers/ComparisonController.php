<?php

namespace App\Http\Controllers;

use App\Enums\CheckerRunStatus;
use App\Models\CheckerRun;
use App\Services\SnapshotComparisonService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComparisonController extends Controller
{
    public function __invoke(Request $request, SnapshotComparisonService $comparisons): View
    {
        $runs = CheckerRun::query()
            ->where('status', CheckerRunStatus::Completed)
            ->latest()
            ->limit(100)
            ->get();

        $beforeId = $request->integer('before') ?: $runs->get(1)?->id;
        $afterId = $request->integer('after') ?: $runs->get(0)?->id;
        $before = $beforeId ? CheckerRun::query()->where('status', CheckerRunStatus::Completed)->findOrFail($beforeId) : null;
        $after = $afterId ? CheckerRun::query()->where('status', CheckerRunStatus::Completed)->findOrFail($afterId) : null;
        $comparison = $before && $after && ! $before->is($after)
            ? $comparisons->compare($before, $after)
            : null;

        return view('comparisons.index', compact('runs', 'before', 'after', 'comparison'));
    }
}
