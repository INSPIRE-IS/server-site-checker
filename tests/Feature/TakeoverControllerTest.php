<?php

use App\Enums\CheckerRunStatus;
use App\Jobs\RunTakeoverInventory;
use App\Models\TakeoverRun;
use App\Models\User;
use App\Services\TakeoverReadinessService;
use Illuminate\Support\Facades\Bus;

test('authentication is required for the takeover workflow', function () {
    $this->get(route('takeover.index'))->assertRedirect(route('login'));
    $this->get(route('takeover.how-to'))->assertRedirect(route('login'));
    $this->get(route('takeover.backup-options'))->assertRedirect(route('login'));
    $this->post(route('takeover.inventory.store'))->assertRedirect(route('login'));
});

test('authenticated users can compare backup costs, tradeoffs and official pricing sources', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('takeover.backup-options'))
        ->assertOk()
        ->assertSee('Backup options and monthly cost')
        ->assertSee('Backblaze B2')
        ->assertSee('Cloudflare R2 Standard')
        ->assertSee('Google One / Drive 2TB')
        ->assertSee('Official pricing')
        ->assertSee('R18.00/USD');
});

test('takeover inventory is disabled by default', function () {
    Bus::fake();
    config()->set('takeover.enabled', false);

    $this->actingAs(User::factory()->create())
        ->post(route('takeover.inventory.store'))
        ->assertSessionHasErrors('configuration');

    expect(TakeoverRun::query()->count())->toBe(0);
    Bus::assertNothingDispatched();
});

test('the takeover page documents the guarded ownership workflow', function () {
    config()->set('takeover.enabled', false);

    $this->actingAs(User::factory()->create())
        ->get(route('takeover.index'))
        ->assertOk()
        ->assertSee('Server takeover workspace')
        ->assertSee('This phase does not export secrets, dump databases or copy files.')
        ->assertSee('TAKEOVER_ENABLED=true');
});

test('the takeover how-to explains every protected phase without accepting a sudo password', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('takeover.how-to'))
        ->assertOk()
        ->assertSee('How to run a server takeover backup')
        ->assertSee('TAKEOVER_ALLOW_SECRET_EXPORT=true')
        ->assertSee('TAKEOVER_ALLOW_DATABASE_BACKUP=true')
        ->assertSee('TAKEOVER_ALLOW_FILE_BACKUP=true')
        ->assertSee('php artisan takeover:export-root-config')
        ->assertDontSee('name="sudo_password"', false);
});

test('an authenticated user can queue an explicitly enabled inventory', function () {
    Bus::fake();
    $this->mock(TakeoverReadinessService::class)
        ->shouldReceive('ensureInventoryReady')
        ->once();
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('takeover.inventory.store'), [
        'command' => 'cat /etc/shadow',
    ]);
    $run = TakeoverRun::query()->sole();

    $response->assertRedirect(route('takeover.index', ['inventory' => $run->id]));
    expect($run->user_id)->toBe($user->id)
        ->and($run->status)->toBe(CheckerRunStatus::Queued)
        ->and($run->getAttributes())->not->toHaveKey('command');
    Bus::assertDispatched(RunTakeoverInventory::class, fn (RunTakeoverInventory $job): bool => $job->runId === $run->id);
});

test('a second takeover inventory cannot start while one is active', function () {
    Bus::fake();
    TakeoverRun::query()->create(['status' => CheckerRunStatus::Running]);
    $this->mock(TakeoverReadinessService::class)
        ->shouldReceive('ensureInventoryReady')
        ->once();

    $this->actingAs(User::factory()->create())
        ->post(route('takeover.inventory.store'))
        ->assertSessionHasErrors('run');

    expect(TakeoverRun::query()->count())->toBe(1);
    Bus::assertNothingDispatched();
});

test('authenticated users can poll takeover inventory progress', function () {
    $run = TakeoverRun::query()->create([
        'status' => CheckerRunStatus::Running,
        'progress' => 40,
        'completed_steps' => 4,
        'total_steps' => 10,
    ]);

    $this->actingAs(User::factory()->create())
        ->getJson(route('takeover.inventory.status', $run))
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
