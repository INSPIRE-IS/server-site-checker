<?php

namespace App\Console\Commands;

use App\Data\ApplicationDefinition;
use App\Enums\CheckerRunStatus;
use App\Enums\CheckKey;
use App\Exceptions\SshDiagnosticException;
use App\Models\CheckerRun;
use App\Services\CheckerConfigurationValidator;
use App\Services\CheckerEnvironmentGuard;
use App\Services\ConfiguredApplications;
use App\Services\SshCheckService;
use Illuminate\Console\Command;
use Throwable;

class DiagnoseChecker extends Command
{
    protected $signature = 'checker:diagnose {--sites : Also test each configured site account and directory}';

    protected $description = 'Inspect the checker queue and test SSH directly from this host';

    public function handle(
        CheckerConfigurationValidator $configuration,
        CheckerEnvironmentGuard $guard,
        ConfiguredApplications $applications,
        SshCheckService $ssh,
    ): int {
        $connection = (string) config('queue.default');
        $driver = config("queue.connections.{$connection}.driver");
        $this->line("Queue connection: {$connection}. Checker queue: site-checker.");

        $healthy = true;

        try {
            $run = CheckerRun::query()->latest('id')->first();
            $this->line($run ? "Latest run #{$run->id}: {$run->status->value} ({$run->completed_checks}/{$run->total_checks} checks)." : 'No checker runs recorded.');

            if ($driver === 'sync') {
                $this->line('The sync connection runs checks in the web request.');
            } elseif ($driver === 'database') {
                $pending = app('queue')->connection($connection)->size('site-checker');
                $this->line("Jobs waiting or reserved on site-checker: {$pending}.");
            }

            if ($run?->status === CheckerRunStatus::Queued && $driver !== 'sync') {
                $this->warn('If this run stays queued, confirm the worker listens to site-checker and uses this app’s queue connection and database.');
            }
        } catch (Throwable) {
            $this->error('Could not read run or queue storage. Check the deployed database, queue settings and migrations.');
            $healthy = false;
        }

        $readiness = $configuration->inspect();
        foreach ($readiness->issues as $issue) {
            $this->warn($issue);
        }

        if (! $guard->allowsChecks()) {
            $this->error('Set CHECKER_ENABLED=true in the deployed environment to enable SSH checks.');

            return self::FAILURE;
        }

        $this->info('Direct SSH test from this host');
        $healthy = $this->testSsh($ssh, CheckKey::DefaultPhpVersion) && $healthy;

        if ($this->option('sites') && $readiness->ready()) {
            foreach ($applications->enabled() as $application) {
                $healthy = $this->testSsh($ssh, CheckKey::CurrentDirectory, $application) && $healthy;
            }
        }

        return $healthy && $readiness->ready() ? self::SUCCESS : self::FAILURE;
    }

    private function testSsh(SshCheckService $ssh, CheckKey $check, ?ApplicationDefinition $application = null): bool
    {
        $label = $application
            ? $application->name.' ('.$application->systemUser.')'
            : 'Server account ('.config('site-checker.ssh.user').')';

        try {
            $result = $ssh->run($check, $application);
        } catch (SshDiagnosticException $exception) {
            $this->error("{$label}: ".$exception->getMessage());

            return false;
        } catch (Throwable) {
            $this->error("{$label}: SSH check could not start. Check the configuration warnings and the local Laravel log.");

            return false;
        }

        if (! $result->succeeded()) {
            $hint = $application ? 'Check the configured application directory.' : 'Check whether php is available on the SSH account PATH.';
            $this->error("{$label}: SSH authenticated, but the command failed. {$hint}");

            return false;
        }

        $this->info("{$label}: SSH authenticated and the command passed.");

        return true;
    }
}
