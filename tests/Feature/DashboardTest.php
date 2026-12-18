<?php

use App\Enums\CheckerRunStatus;
use App\Enums\CheckKey;
use App\Enums\CheckScope;
use App\Enums\CheckStatus;
use App\Models\CheckerResult;
use App\Models\CheckerRun;
use App\Models\User;

test('the authenticated dashboard renders its empty state', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('snapshots.index'))
        ->assertOk()
        ->assertSee('No snapshots yet')
        ->assertSee('Read-only operational checks')
        ->assertSee('value="baseline" class="mt-1" checked', false);
});

test('the dashboard renders dense application results and collapsed output', function () {
    $run = CheckerRun::factory()->create([
        'status' => CheckerRunStatus::Completed,
        'progress' => 100,
        'completed_at' => now(),
    ]);

    $application = config('site-checker.applications.0');

    CheckerResult::factory()->for($run, 'run')->create([
        'scope' => CheckScope::Server,
        'check_key' => CheckKey::QueueProcesses,
        'status' => CheckStatus::Passed,
        'data' => ['workers' => [['command' => $application['path'].'/artisan queue:work']]],
    ]);

    foreach ([
        [CheckKey::PublicUrl, CheckScope::Http],
        [CheckKey::LaravelVersion, CheckScope::Application],
        [CheckKey::ComposerRequirements, CheckScope::Application],
        [CheckKey::Migrations, CheckScope::Application],
        [CheckKey::Scheduler, CheckScope::Application],
    ] as [$check, $scope]) {
        CheckerResult::factory()->for($run, 'run')->create([
            'scope' => $scope,
            'check_key' => $check,
            'status' => CheckStatus::Passed,
            'application_id' => $application['id'],
            'application_name' => $application['name'],
            'stdout' => $check === CheckKey::LaravelVersion ? 'Laravel Framework 12.0.0' : null,
        ]);
    }

    $this->actingAs(User::factory()->create())
        ->get(route('snapshots.index', ['snapshot' => $run->id]))
        ->assertOk()
        ->assertSee($application['name'])
        ->assertSeeInOrder(['HTTP', 'Laravel boot', 'Composer', 'Database', 'Scheduler', 'Queue', 'Overall'])
        ->assertSee('View details')
        ->assertSee('Laravel Framework 12.0.0');
});

test('dashboard filters can restrict results to one application', function () {
    $run = CheckerRun::factory()->create(['status' => CheckerRunStatus::Completed]);

    foreach (['first-app' => 'First App', 'second-app' => 'Second App'] as $id => $name) {
        CheckerResult::factory()->for($run, 'run')->create([
            'scope' => CheckScope::Http,
            'check_key' => CheckKey::PublicUrl,
            'status' => CheckStatus::Passed,
            'application_id' => $id,
            'application_name' => $name,
            'stdout' => $id.'-only-output',
        ]);
    }

    $this->actingAs(User::factory()->create())
        ->get(route('snapshots.index', ['snapshot' => $run->id, 'application' => 'second-app']))
        ->assertOk()
        ->assertSee('second-app-only-output')
        ->assertDontSee('first-app-only-output');
});

test('every failed application check contributes to the overall status', function () {
    $run = CheckerRun::factory()->create([
        'status' => CheckerRunStatus::Completed,
        'progress' => 100,
    ]);
    $application = config('site-checker.applications.0');

    CheckerResult::factory()->for($run, 'run')->create([
        'scope' => CheckScope::Application,
        'check_key' => CheckKey::StorageWritable,
        'status' => CheckStatus::Failed,
        'application_id' => $application['id'],
        'application_name' => $application['name'],
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('snapshots.index', [
            'snapshot' => $run->id,
            'status' => CheckStatus::Failed->value,
        ]))
        ->assertOk()
        ->assertSee($application['name'])
        ->assertDontSee('No application results match the selected filters.');
});

test('the operations overview loads saved results without starting a remote check', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Server overview')
        ->assertSee('B2 backups')
        ->assertSee('Refresh backups')
        ->assertSee('Refresh resources')
        ->assertSee('Refresh sites')
        ->assertSee('One server configured');

    expect(CheckerRun::query()->count())->toBe(0);
});

test('the operations overview tolerates legacy unstructured resource results', function () {
    $run = CheckerRun::factory()->create([
        'profile' => \App\Enums\CheckerRunProfile::Full,
        'status' => CheckerRunStatus::Completed,
        'completed_at' => now(),
    ]);

    CheckerResult::factory()->for($run, 'run')->create([
        'scope' => CheckScope::Server,
        'check_key' => CheckKey::DiskUsage,
        'status' => CheckStatus::Passed,
        'data' => null,
        'stdout' => "Filesystem Size Used Avail Use% Mounted on\n/dev/vda1 100G 40G 60G 40% /\n",
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Root disk')
        ->assertSee('Not checked');
});

test('the dashboard opens SSH setup instructions when the configured key is missing', function () {
    config()->set('site-checker.ssh.private_key_path', base_path('missing-checker-key'));

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('The configured SSH private-key file is not readable.')
        ->assertSee('Set up the checker SSH key')
        ->assertSee('php artisan checker:ssh-key');
});
