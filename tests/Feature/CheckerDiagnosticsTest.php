<?php

use App\Enums\CheckKey;
use App\Data\CommandExecution;
use App\Exceptions\SshDiagnosticException;
use App\Jobs\ConfirmCheckerWorker;
use App\Models\User;
use App\Services\SshCheckService;
use Illuminate\Support\Facades\Queue;

test('the diagnostic checks SSH directly and reports rejected keys separately from queue state', function () {
    $this->mock(SshCheckService::class)
        ->shouldReceive('run')
        ->once()
        ->with(CheckKey::DefaultPhpVersion, null)
        ->andThrow(new SshDiagnosticException('SSH rejected the key for this account.'));

    $this->artisan('checker:diagnose')
        ->expectsOutputToContain('Checker queue: site-checker')
        ->expectsOutputToContain('SSH rejected the key for this account.')
        ->assertFailed();
});

test('a dashboard diagnostic reports direct SSH and confirms a worker through its queue job', function () {
    config()->set('queue.default', 'database');
    config()->set('cache.default', 'database');
    Queue::fake();
    $this->mock(SshCheckService::class)->shouldReceive('run')->once()
        ->with(CheckKey::DefaultPhpVersion)
        ->andReturn(new CommandExecution(0, '', '', 2));

    $operator = User::factory()->create();
    $response = $this->actingAs($operator)->postJson(route('checker.diagnostics.store'))
        ->assertOk()
        ->assertJsonPath('ssh', 'SSH authenticated and the PHP check passed for the server account.');
    $statusUrl = $response->json('queue.status_url');
    $this->getJson($statusUrl)->assertJsonPath('state', 'queued');
    Queue::assertPushedOn('site-checker', ConfirmCheckerWorker::class);

    Queue::pushed(ConfirmCheckerWorker::class)->sole()->handle();
    $this->getJson($statusUrl)->assertJsonPath('state', 'processed');
    $this->actingAs(User::factory()->create())->getJson($statusUrl)->assertNotFound();
});
