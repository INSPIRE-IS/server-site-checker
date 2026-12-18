<?php

namespace App\Jobs;

use App\Data\ApplicationDefinition;
use App\Enums\CheckerRunStatus;
use App\Enums\CheckerRunProfile;
use App\Enums\CheckKey;
use App\Enums\CheckScope;
use App\Enums\CheckStatus;
use App\Exceptions\SshDiagnosticException;
use App\Models\CheckerResult;
use App\Models\CheckerRun;
use App\Services\CheckCatalog;
use App\Services\CheckerEnvironmentGuard;
use App\Services\CheckResultParser;
use App\Services\ConfiguredApplications;
use App\Services\HttpCheckService;
use App\Services\SshCheckService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class RunSiteChecks implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout;

    public int $uniqueFor;

    public function __construct(public readonly int $runId)
    {
        $applicationCount = count(array_filter(
            config('site-checker.applications', []),
            fn (array $application): bool => (bool) ($application['enabled'] ?? false),
        ));

        $checks = 14 + ($applicationCount * 10);
        $this->timeout = max(120, $checks * ((int) config('site-checker.ssh.timeout', 30) + 5));
        $this->uniqueFor = $this->timeout + 300;
        $this->onQueue('site-checker');
    }

    public function uniqueId(): string
    {
        return 'site-checker-run';
    }

    /** @return list<WithoutOverlapping> */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('site-checker-run'))
                ->releaseAfter(10)
                ->expireAfter($this->timeout + 60),
        ];
    }

    public function handle(
        CheckerEnvironmentGuard $guard,
        ConfiguredApplications $configuredApplications,
        CheckCatalog $catalog,
        SshCheckService $ssh,
        HttpCheckService $http,
        CheckResultParser $parser,
    ): void {
        $run = CheckerRun::query()->findOrFail($this->runId);
        $guard->ensureChecksAreAllowed();
        $applications = $configuredApplications->enabled();
        $backupApplications = $applications->filter(fn (ApplicationDefinition $application): bool => $application->backupLogPrefix !== null)->values();
        $serverChecks = match ($run->profile) {
            CheckerRunProfile::Resources => $catalog->resourceChecks(),
            CheckerRunProfile::Sites => $catalog->siteServerChecks(),
            CheckerRunProfile::Backups => [],
            CheckerRunProfile::Full => collect($catalog->serverChecks())->merge($catalog->resourceChecks())->unique()->values()->all(),
        };
        $siteApplications = in_array($run->profile, [CheckerRunProfile::Full, CheckerRunProfile::Sites], true)
            ? $applications
            : collect();
        $selectedBackupApplications = in_array($run->profile, [CheckerRunProfile::Full, CheckerRunProfile::Backups], true)
            ? $backupApplications
            : collect();
        $totalChecks = count($serverChecks)
            + ($siteApplications->count() * (count($catalog->applicationChecks()) + 1))
            + $selectedBackupApplications->count();

        $run->update([
            'status' => CheckerRunStatus::Running,
            'progress' => 0,
            'total_checks' => $totalChecks,
            'completed_checks' => 0,
            'started_at' => now(),
            'completed_at' => null,
            'failure_reason' => null,
        ]);

        $summary = [];

        foreach ($serverChecks as $check) {
            $result = $this->runSshCheck($run, $ssh, $parser, $check);

            if ($check === CheckKey::ConfiguredPhpVersion) {
                $summary['php_version'] = $result->data['php_version'] ?? null;
            }

            if ($check === CheckKey::PhpModules) {
                $summary['php_modules'] = $result->data['modules'] ?? [];
            }

            $this->advanceProgress($run, $totalChecks);
        }

        foreach ($siteApplications as $application) {
            foreach ($catalog->applicationChecks() as $check) {
                $this->runSshCheck($run, $ssh, $parser, $check, $application);
                $this->advanceProgress($run, $totalChecks);
            }

            $this->runHttpCheck($run, $http, $application);
            $this->advanceProgress($run, $totalChecks);
        }

        foreach ($selectedBackupApplications as $application) {
            $this->runSshCheck($run, $ssh, $parser, CheckKey::BackupStatus, $application);
            $this->advanceProgress($run, $totalChecks);
        }

        $run->update([
            'status' => CheckerRunStatus::Completed,
            'progress' => 100,
            'summary' => $summary,
            'completed_at' => now(),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        CheckerRun::query()->whereKey($this->runId)->update([
            'status' => CheckerRunStatus::Failed,
            'failure_reason' => $exception ? $exception::class : 'Unknown failure',
            'completed_at' => now(),
        ]);
    }

    private function runSshCheck(
        CheckerRun $run,
        SshCheckService $ssh,
        CheckResultParser $parser,
        CheckKey $check,
        ?ApplicationDefinition $application = null,
    ): CheckerResult {
        $startedAt = now();

        try {
            $execution = $ssh->run($check, $application);
            $parsed = $parser->parse($check, $execution);

            return $run->results()->create([
                'scope' => $check->scope(),
                'check_key' => $check,
                'status' => $parsed->status,
                'application_id' => $application?->id,
                'application_name' => $application?->name,
                'exit_code' => $execution->exitCode,
                'duration_ms' => $execution->durationMs,
                'has_pending_migrations' => $parsed->hasPendingMigrations,
                'stdout' => $execution->stdout,
                'stderr' => $execution->stderr,
                'data' => $parsed->data,
                'started_at' => $startedAt,
                'completed_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Site check failed; snapshot will continue.', [
                'run_id' => $run->id,
                'check' => $check->value,
                'application_id' => $application?->id,
                'exception' => $exception::class,
            ]);

            return $run->results()->create([
                'scope' => $check->scope(),
                'check_key' => $check,
                'status' => CheckStatus::Failed,
                'application_id' => $application?->id,
                'application_name' => $application?->name,
                'data' => [
                    'exception' => $exception::class,
                    'diagnostic' => $exception instanceof SshDiagnosticException ? $exception->getMessage() : null,
                ],
                'started_at' => $startedAt,
                'completed_at' => now(),
            ]);
        }
    }

    private function runHttpCheck(
        CheckerRun $run,
        HttpCheckService $http,
        ApplicationDefinition $application,
    ): CheckerResult {
        $startedAt = now();

        try {
            $result = $http->run($application);

            return $run->results()->create([
                'scope' => CheckScope::Http,
                'check_key' => CheckKey::PublicUrl,
                'status' => $result->status,
                'application_id' => $application->id,
                'application_name' => $application->name,
                'http_status_code' => $result->statusCode,
                'redirect_count' => $result->redirectCount,
                'response_time_ms' => $result->responseTimeMs,
                'final_url' => $result->finalUrl,
                'data' => $result->error ? ['error' => $result->error] : null,
                'started_at' => $startedAt,
                'completed_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('HTTP check failed; snapshot will continue.', [
                'run_id' => $run->id,
                'application_id' => $application->id,
                'exception' => $exception::class,
            ]);

            return $run->results()->create([
                'scope' => CheckScope::Http,
                'check_key' => CheckKey::PublicUrl,
                'status' => CheckStatus::Failed,
                'application_id' => $application->id,
                'application_name' => $application->name,
                'data' => ['exception' => $exception::class],
                'started_at' => $startedAt,
                'completed_at' => now(),
            ]);
        }
    }

    private function advanceProgress(CheckerRun $run, int $totalChecks): void
    {
        $completedChecks = $run->completed_checks + 1;

        $run->update([
            'completed_checks' => $completedChecks,
            'progress' => $totalChecks > 0
                ? min(100, (int) floor(($completedChecks / $totalChecks) * 100))
                : 100,
        ]);
    }
}
