<?php

use App\Services\BackupCostAnalysisService;
use Tests\TestCase;

uses(TestCase::class);

test('backup cost models calculate transparent monthly estimates', function () {
    $service = app(BackupCostAnalysisService::class);

    expect($service->monthlyCost([
        'type' => 'per_gb_usd',
        'usd_per_gb' => 0.015,
        'free_gb' => 10,
    ], 100, 18))
        ->toBe(['zar' => 24.30, 'native' => '$1.35'])
        ->and($service->monthlyCost([
            'type' => 'bundle_usd',
            'base_usd' => 5,
            'included_gb' => 250,
            'extra_usd_per_gb' => 0.02,
        ], 100, 18))
        ->toBe(['zar' => 90.0, 'native' => '$5.00'])
        ->and($service->monthlyCost([
            'type' => 'minimum_per_gb_usd',
            'usd_per_gb' => 0.0078,
            'minimum_gb' => 1024,
        ], 100, 18)['zar'])
        ->toBe(143.77);
});

test('the comparison includes current planning assumptions and official provider links', function () {
    $analysis = app(BackupCostAnalysisService::class)->analysis();

    expect($analysis['assumptions']['planning_data_gb'])->toBe(100)
        ->and($analysis['options'])->toHaveCount(7)
        ->and(collect($analysis['options'])->firstWhere('id', 'backblaze-b2')['url'])
        ->toStartWith('https://');
});
