<?php

use App\Enums\CheckerRunStatus;
use App\Enums\CheckerRunType;
use App\Jobs\RunSiteChecks;
use App\Models\CheckerRun;
use App\Models\User;
use App\Services\CheckerConfigurationValidator;
use Illuminate\Support\Facades\Bus;

test('authentication is required to start a snapshot', function () {
    $this->post(route('runs.store'), ['type' => 'baseline'])
        ->assertRedirect(route('login'));
});

test('an authenticated user can queue a snapshot', function () {
    Bus::fake();
    $user = User::factory()->create();
    $this->mock(CheckerConfigurationValidator::class)
        ->shouldReceive('ensureReady')
        ->once();

    $response = $this->actingAs($user)->post(route('runs.store'), [
        'type' => CheckerRunType::Baseline->value,
        'command' => 'rm -rf /',
    ]);

    $run = CheckerRun::query()->sole();

    $response->assertRedirect(route('snapshots.index', ['snapshot' => $run->id]));
    expect($run->user_id)->toBe($user->id)
        ->and($run->type)->toBe(CheckerRunType::Baseline)
        ->and($run->status)->toBe(CheckerRunStatus::Queued)
        ->and($run->getAttributes())->not->toHaveKey('command');

    Bus::assertDispatched(RunSiteChecks::class, fn (RunSiteChecks $job): bool => $job->runId === $run->id);
});

test('an operations card queues only its requested check profile', function () {
    Bus::fake();
    $this->mock(CheckerConfigurationValidator::class)->shouldReceive('ensureReady')->once();

    $this->actingAs(User::factory()->create())
        ->post(route('runs.store'), [
            'type' => CheckerRunType::Manual->value,
            'profile' => \App\Enums\CheckerRunProfile::Backups->value,
        ])
        ->assertRedirect(route('dashboard'));

    expect(CheckerRun::query()->sole()->profile)->toBe(\App\Enums\CheckerRunProfile::Backups);
});

test('snapshot type is validated against the enum', function () {
    Bus::fake();

    $this->actingAs(User::factory()->create())
        ->post(route('runs.store'), ['type' => 'unsafe'])
        ->assertSessionHasErrors('type');

    expect(CheckerRun::query()->count())->toBe(0);
    Bus::assertNothingDispatched();
});

test('a second snapshot cannot start while one is active', function () {
    Bus::fake();
    CheckerRun::factory()->create(['status' => CheckerRunStatus::Running]);
    $this->mock(CheckerConfigurationValidator::class)
        ->shouldReceive('ensureReady')
        ->once();

    $this->actingAs(User::factory()->create())
        ->post(route('runs.store'), ['type' => CheckerRunType::Manual->value])
        ->assertSessionHasErrors('run');

    expect(CheckerRun::query()->count())->toBe(1);
    Bus::assertNothingDispatched();
});

test('a snapshot cannot start with incomplete checker configuration', function () {
    Bus::fake();
    config()->set('site-checker.ssh.host', null);
    config()->set('site-checker.ssh.private_key_path', null);
    config()->set('site-checker.applications', []);

    $this->actingAs(User::factory()->create())
        ->post(route('runs.store'), ['type' => CheckerRunType::Manual->value])
        ->assertSessionHasErrors('configuration');

    expect(CheckerRun::query()->count())->toBe(0);
    Bus::assertNothingDispatched();
});

test('authenticated users can poll snapshot progress', function () {
    $run = CheckerRun::factory()->create([
        'status' => CheckerRunStatus::Running,
        'progress' => 40,
        'completed_checks' => 4,
        'total_checks' => 10,
    ]);

    $this->actingAs(User::factory()->create())
        ->getJson(route('runs.status', $run))
        ->assertOk()
        ->assertJson([
            'id' => $run->id,
            'status' => 'running',
            'progress' => 40,
            'completed_checks' => 4,
            'total_checks' => 10,
            'finished' => false,
        ]);
});
