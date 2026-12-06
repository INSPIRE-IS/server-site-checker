<?php

use App\Enums\CheckerRunStatus;
use App\Enums\CheckerRunType;
use App\Models\CheckerRun;
use App\Models\User;

test('comparison page requires authentication', function () {
    $this->get(route('comparisons.index'))->assertRedirect(route('login'));
});

test('completed snapshots can be compared in the dashboard', function () {
    $before = CheckerRun::factory()->create([
        'type' => CheckerRunType::Baseline,
        'status' => CheckerRunStatus::Completed,
        'summary' => ['php_version' => '8.2.27', 'php_modules' => ['curl']],
        'completed_at' => now()->subHour(),
    ]);
    $after = CheckerRun::factory()->create([
        'type' => CheckerRunType::PostUpdate,
        'status' => CheckerRunStatus::Completed,
        'summary' => ['php_version' => '8.2.35', 'php_modules' => ['curl', 'intl']],
        'completed_at' => now(),
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('comparisons.index', ['before' => $before->id, 'after' => $after->id]))
        ->assertOk()
        ->assertSee('8.2.27')
        ->assertSee('8.2.35')
        ->assertSee('Extension added')
        ->assertSee('intl')
        ->assertSee('Markdown summary');
});
