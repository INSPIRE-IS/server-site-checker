<?php

namespace App\Jobs;

use App\Data\ApplicationDefinition;
use App\Enums\CheckerRunStatus;
use App\Enums\CheckStatus;
use App\Enums\TakeoverInventoryKey;
use App\Models\TakeoverInventoryItem;
use App\Models\TakeoverRun;
use App\Services\ConfiguredApplications;
use App\Services\TakeoverInventoryCatalog;
use App\Services\TakeoverInventoryService;
use App\Services\TakeoverReadinessService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Throwable;

class RunTakeoverInventory implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;

    public int $uniqueFor = 3900;

    public function __construct(public readonly int $runId)
    {
        $this->onQueue((string) config('takeover.queue', 'takeover'));
    }

    public function uniqueId(): string
    {
        return 'takeover-inventory';
    }

    /** @return list<WithoutOverlapping> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('takeover-inventory'))->expireAfter($this->timeout + 60)];
    }

    public function handle(
        TakeoverReadinessService $readiness,
        ConfiguredApplications $configuredApplications,
        TakeoverInventoryCatalog $catalog,
        TakeoverInventoryService $inventory,
    ): void {
        $readiness->ensureInventoryReady();
        $run = TakeoverRun::query()->findOrFail($this->runId);
        $applications = $configuredApplications->enabled();
        $total = count($catalog->serverItems()) + ($applications->count() * count($catalog->applicationItems()));

        $run->update([
            'status' => CheckerRunStatus::Running,
            'progress' => 0,
            'total_steps' => $total,
            'completed_steps' => 0,
            'started_at' => now(),
            'completed_at' => null,
            'failure_reason' => null,
        ]);

        foreach ($catalog->serverItems() as $key) {
            $this->capture($run, $inventory, $key);
            $this->advance($run, $total);
        }

        foreach ($applications as $application) {
            foreach ($catalog->applicationItems() as $key) {
                $this->capture($run, $inventory, $key, $application);
                $this->advance($run, $total);
            }
        }

        $items = $run->items()->get();
        $run->update([
            'status' => CheckerRunStatus::Completed,
            'progress' => 100,
            'summary' => $this->summary($items, $applications),
            'completed_at' => now(),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        TakeoverRun::query()->whereKey($this->runId)->update([
            'status' => CheckerRunStatus::Failed,
            'failure_reason' => $exception ? $exception::class : 'Unknown failure',
            'completed_at' => now(),
        ]);
    }

    private function capture(
        TakeoverRun $run,
        TakeoverInventoryService $inventory,
        TakeoverInventoryKey $key,
        ?ApplicationDefinition $application = null,
    ): void {
        $startedAt = now();

        try {
            $execution = $inventory->run($key, $application);
            $status = $execution->succeeded() ? CheckStatus::Passed : CheckStatus::Warning;

            $run->items()->updateOrCreate([
                'application_id' => $application?->id,
                'key' => $key,
            ], [
                'scope' => $key->scope(),
                'key' => $key,
                'status' => $status,
                'application_id' => $application?->id,
                'application_name' => $application?->name,
                'exit_code' => $execution->exitCode,
                'duration_ms' => $execution->durationMs,
                'stdout' => $execution->stdout,
                'stderr' => $execution->stderr,
                'data' => $this->structuredData($key, $execution->stdout),
                'started_at' => $startedAt,
                'completed_at' => now(),
            ]);
        } catch (Throwable $exception) {
            $run->items()->updateOrCreate([
                'application_id' => $application?->id,
                'key' => $key,
            ], [
                'scope' => $key->scope(),
                'key' => $key,
                'status' => CheckStatus::Failed,
                'application_id' => $application?->id,
                'application_name' => $application?->name,
                'data' => ['exception' => $exception::class],
                'started_at' => $startedAt,
                'completed_at' => now(),
            ]);
        }
    }

    /** @return array<string, mixed>|null */
    private function structuredData(TakeoverInventoryKey $key, string $stdout): ?array
    {
        if ($key === TakeoverInventoryKey::DatabaseIdentity) {
            $decoded = json_decode(trim($stdout), true);

            return is_array($decoded) ? $decoded : null;
        }

        if ($key === TakeoverInventoryKey::DirectorySizes) {
            $directories = [];

            foreach (preg_split('/\R/', trim($stdout)) ?: [] as $line) {
                if (preg_match('/^(\d+)\s+(.+)$/', $line, $matches)) {
                    $directories[$matches[2]] = (int) $matches[1];
                }
            }

            return ['directories' => $directories];
        }

        return null;
    }

    /** @param Collection<int, TakeoverInventoryItem> $items @param Collection<int, ApplicationDefinition> $applications */
    private function summary(Collection $items, Collection $applications): array
    {
        return [
            'application_count' => $applications->count(),
            'passed' => $items->where('status', CheckStatus::Passed)->count(),
            'warnings' => $items->where('status', CheckStatus::Warning)->count(),
            'failed' => $items->where('status', CheckStatus::Failed)->count(),
            'repository_count' => $items
                ->where('key', TakeoverInventoryKey::GitRemote)
                ->where('status', CheckStatus::Passed)
                ->count(),
        ];
    }

    private function advance(TakeoverRun $run, int $total): void
    {
        $completed = $run->completed_steps + 1;
        $run->update([
            'completed_steps' => $completed,
            'progress' => $total > 0 ? min(100, (int) floor(($completed / $total) * 100)) : 100,
        ]);
    }
}
