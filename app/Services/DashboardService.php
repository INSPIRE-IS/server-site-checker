<?php

namespace App\Services;

use App\Data\ApplicationDefinition;
use App\Enums\CheckerRunStatus;
use App\Enums\CheckerRunType;
use App\Enums\CheckKey;
use App\Enums\CheckStatus;
use App\Models\CheckerResult;
use App\Models\CheckerRun;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(private readonly ConfiguredApplications $applications) {}

    /**
     * @return array{
     *     runs: EloquentCollection<int, CheckerRun>,
     *     selectedRun: CheckerRun|null,
     *     rows: Collection<int, array<string, mixed>>,
     *     details: Collection<int, CheckerResult>,
     *     applicationOptions: Collection<string, string>,
     *     defaultRunType: CheckerRunType
     * }
     */
    public function dashboard(?int $runId, ?string $statusFilter, ?string $applicationFilter): array
    {
        $runs = CheckerRun::query()->latest()->limit(50)->get();
        $selectedRun = $runId
            ? CheckerRun::query()->with('results')->findOrFail($runId)
            : CheckerRun::query()->with('results')->latest()->first();

        $rows = $this->rows($selectedRun);
        $applicationOptions = $rows->pluck('name', 'id')->sort();

        if ($statusFilter) {
            $rows = $rows->where('overall.value', $statusFilter);
        }

        if ($applicationFilter) {
            $rows = $rows->where('id', $applicationFilter);
        }

        $details = $selectedRun?->results ?? collect();
        $hasBaseline = CheckerRun::query()
            ->where('type', CheckerRunType::Baseline)
            ->where('status', CheckerRunStatus::Completed)
            ->exists();
        $defaultRunType = $hasBaseline ? CheckerRunType::Manual : CheckerRunType::Baseline;

        if ($applicationFilter) {
            $details = $details->where('application_id', $applicationFilter);
        }

        return compact('runs', 'selectedRun', 'rows', 'details', 'applicationOptions', 'defaultRunType');
    }

    /** @return Collection<int, array<string, mixed>> */
    private function rows(?CheckerRun $run): Collection
    {
        $configured = $this->applications->all()->keyBy('id');
        $resultApplications = $run?->results
            ->whereNotNull('application_id')
            ->groupBy('application_id') ?? collect();

        $ids = $resultApplications->keys();

        if ($run === null || $run->status->isActive()) {
            $ids = $ids->merge($configured->filter->enabled->keys());
        }

        return $ids->unique()->map(function (string $id) use ($configured, $resultApplications, $run): array {
            /** @var ApplicationDefinition|null $definition */
            $definition = $configured->get($id);
            /** @var Collection<int, CheckerResult> $results */
            $results = $resultApplications->get($id, collect());
            $name = $results->first()?->application_name ?? $definition?->name ?? $id;

            $statuses = [
                'http' => $this->resultStatus($results, CheckKey::PublicUrl),
                'laravel' => $this->resultStatus($results, CheckKey::LaravelVersion),
                'composer' => $this->resultStatus($results, CheckKey::ComposerRequirements),
                'database' => $this->resultStatus($results, CheckKey::Migrations),
                'scheduler' => $this->resultStatus($results, CheckKey::Scheduler),
                'queue' => $this->queueStatus($run, $results, $definition),
            ];

            $overallStatuses = $results->pluck('status')->all();
            $overallStatuses[] = $statuses['queue'];

            return [
                'id' => $id,
                'name' => $name,
                ...$statuses,
                'overall' => $this->overallStatus($overallStatuses),
            ];
        })->values();
    }

    /** @param Collection<int, CheckerResult> $results */
    private function resultStatus(Collection $results, CheckKey $check): CheckStatus
    {
        return $results->firstWhere('check_key', $check)?->status ?? CheckStatus::Pending;
    }

    /** @param Collection<int, CheckerResult> $applicationResults */
    private function queueStatus(
        ?CheckerRun $run,
        Collection $applicationResults,
        ?ApplicationDefinition $application,
    ): CheckStatus {
        $queueResult = $run?->results->firstWhere('check_key', CheckKey::QueueProcesses);

        if ($queueResult === null) {
            return CheckStatus::Pending;
        }

        if ($queueResult->status === CheckStatus::Failed) {
            return CheckStatus::Failed;
        }

        $resolvedPath = $applicationResults->firstWhere('check_key', CheckKey::ResolvedPath)?->data['resolved_path'] ?? null;
        $paths = array_filter([$application?->path, $resolvedPath]);
        $workers = $queueResult->data['workers'] ?? [];

        $found = collect($workers)->contains(function (array $worker) use ($paths): bool {
            $command = (string) ($worker['command'] ?? '');

            foreach ($paths as $path) {
                if (str_contains($command, $path)) {
                    return true;
                }
            }

            return false;
        });

        return $found ? CheckStatus::Passed : CheckStatus::Warning;
    }

    /** @param list<CheckStatus> $statuses */
    private function overallStatus(array $statuses): CheckStatus
    {
        foreach ([CheckStatus::Failed, CheckStatus::Warning, CheckStatus::Running, CheckStatus::Pending] as $status) {
            if (in_array($status, $statuses, true)) {
                return $status;
            }
        }

        return CheckStatus::Passed;
    }
}
