<?php

namespace App\Services;

use App\Enums\CheckerRunProfile;
use App\Enums\CheckerRunStatus;
use App\Enums\CheckKey;
use App\Enums\CheckScope;
use App\Models\CheckerRun;

class OperationsDashboardService
{
    public function __construct(
        private readonly ConfiguredApplications $applications,
        private readonly DashboardService $snapshots,
    ) {}

    /** @return array<string, mixed> */
    public function dashboard(): array
    {
        $backupRun = $this->latestCompleted(CheckerRunProfile::Backups);
        $resourceRun = $this->latestCompleted(CheckerRunProfile::Resources);
        $siteRun = $this->latestCompleted(CheckerRunProfile::Sites);
        $activeRun = CheckerRun::query()
            ->whereIn('status', [CheckerRunStatus::Queued, CheckerRunStatus::Running])
            ->latest()
            ->first();
        $latestRun = CheckerRun::query()->latest('id')->first();

        $backupResults = $backupRun?->results->where('check_key', CheckKey::BackupStatus)->keyBy('application_id') ?? collect();
        $backups = $this->applications->enabled()
            ->filter(fn ($application): bool => $application->backupLogPrefix !== null)
            ->map(fn ($application): array => [
                'application' => $application,
                'result' => $backupResults->get($application->id),
            ])
            ->values();

        $resources = $resourceRun?->results
            ->where('scope', CheckScope::Server)
            ->keyBy(fn ($result): string => $result->check_key->value) ?? collect();

        $siteRows = $siteRun
            ? $this->snapshots->dashboard($siteRun->id, null, null)['rows']
            : collect();

        return compact(
            'activeRun',
            'latestRun',
            'backupRun',
            'resourceRun',
            'siteRun',
            'backups',
            'resources',
            'siteRows',
        ) + ['server' => config('site-checker.server')];
    }

    private function latestCompleted(CheckerRunProfile $profile): ?CheckerRun
    {
        $profileRun = CheckerRun::query()
            ->with('results')
            ->where('profile', $profile)
            ->where('status', CheckerRunStatus::Completed)
            ->latest()
            ->first();
        $fullRun = CheckerRun::query()
            ->with('results')
            ->where('profile', CheckerRunProfile::Full)
            ->where('status', CheckerRunStatus::Completed)
            ->latest()
            ->first();

        return collect([$profileRun, $fullRun])
            ->filter()
            ->sortByDesc('completed_at')
            ->first();
    }
}
