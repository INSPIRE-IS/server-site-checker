<?php

namespace App\Services;

use App\Data\SnapshotComparison;
use App\Enums\CheckKey;
use App\Enums\CheckStatus;
use App\Models\CheckerResult;
use App\Models\CheckerRun;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class SnapshotComparisonService
{
    public function compare(CheckerRun $before, CheckerRun $after): SnapshotComparison
    {
        if ($before->is($after)) {
            throw new InvalidArgumentException('Choose two different snapshots to compare.');
        }

        $before->loadMissing('results');
        $after->loadMissing('results');

        $beforeResults = $before->results->keyBy(fn (CheckerResult $result): string => $this->resultKey($result));
        $afterResults = $after->results->keyBy(fn (CheckerResult $result): string => $this->resultKey($result));
        $beforeVersion = $before->summary['php_version'] ?? null;
        $afterVersion = $after->summary['php_version'] ?? null;
        $beforeModules = $before->summary['php_modules'] ?? [];
        $afterModules = $after->summary['php_modules'] ?? [];

        $phpVersion = [
            'before' => $beforeVersion,
            'after' => $afterVersion,
            'changed' => $beforeVersion !== $afterVersion,
        ];
        $extensions = [
            'added' => $this->sortedDifference($afterModules, $beforeModules),
            'removed' => $this->sortedDifference($beforeModules, $afterModules),
        ];

        $passToFail = $this->passToFail($beforeResults, $afterResults);
        $composerChanges = $this->statusChanges($beforeResults, $afterResults, CheckKey::ComposerRequirements);
        $httpStatusChanges = $this->httpStatusChanges($beforeResults, $afterResults);
        $responseRegressions = $this->responseRegressions($beforeResults, $afterResults);
        $missingQueueWorkers = $this->missingQueueWorkers($beforeResults, $afterResults);
        $newPendingMigrations = $this->newPendingMigrations($beforeResults, $afterResults);

        $data = compact(
            'phpVersion',
            'extensions',
            'passToFail',
            'composerChanges',
            'httpStatusChanges',
            'responseRegressions',
            'missingQueueWorkers',
            'newPendingMigrations',
        );

        return new SnapshotComparison(
            beforeRunId: $before->id,
            afterRunId: $after->id,
            phpVersion: $phpVersion,
            extensions: $extensions,
            passToFail: $passToFail,
            composerChanges: $composerChanges,
            httpStatusChanges: $httpStatusChanges,
            responseRegressions: $responseRegressions,
            missingQueueWorkers: $missingQueueWorkers,
            newPendingMigrations: $newPendingMigrations,
            plainText: $this->plainText($before, $after, $data),
            markdown: $this->markdown($before, $after, $data),
        );
    }

    /** @param Collection<string, CheckerResult> $before @param Collection<string, CheckerResult> $after */
    private function passToFail(Collection $before, Collection $after): array
    {
        return $before->map(function (CheckerResult $old, string $key) use ($after): ?array {
            $new = $after->get($key);

            if ($old->status !== CheckStatus::Passed
                || $new?->status !== CheckStatus::Failed
                || in_array($old->check_key, [CheckKey::PublicUrl, CheckKey::ComposerRequirements], true)) {
                return null;
            }

            return $this->resultChange($old, $new);
        })->filter()->sortBy(fn (array $change): string => $change['application'].'|'.$change['check'])->values()->all();
    }

    /** @param Collection<string, CheckerResult> $before @param Collection<string, CheckerResult> $after */
    private function statusChanges(Collection $before, Collection $after, CheckKey $check): array
    {
        return $before->where('check_key', $check)->map(function (CheckerResult $old, string $key) use ($after): ?array {
            $new = $after->get($key);

            if ($new === null || $old->status === $new->status) {
                return null;
            }

            return $this->resultChange($old, $new);
        })->filter()->sortBy('application')->values()->all();
    }

    /** @param Collection<string, CheckerResult> $before @param Collection<string, CheckerResult> $after */
    private function httpStatusChanges(Collection $before, Collection $after): array
    {
        return $before->where('check_key', CheckKey::PublicUrl)->map(function (CheckerResult $old, string $key) use ($after): ?array {
            $new = $after->get($key);

            if ($new === null || $old->http_status_code === $new->http_status_code) {
                return null;
            }

            return [
                'application' => $this->applicationName($old),
                'before' => $old->http_status_code,
                'after' => $new->http_status_code,
            ];
        })->filter()->sortBy('application')->values()->all();
    }

    /** @param Collection<string, CheckerResult> $before @param Collection<string, CheckerResult> $after */
    private function responseRegressions(Collection $before, Collection $after): array
    {
        $minimum = (int) config('site-checker.response_time_regression_minimum_ms', 200);
        $percentThreshold = (int) config('site-checker.response_time_regression_percent', 25);

        return $before->where('check_key', CheckKey::PublicUrl)->map(function (CheckerResult $old, string $key) use ($after, $minimum, $percentThreshold): ?array {
            $new = $after->get($key);

            if ($new === null || $old->response_time_ms === null || $new->response_time_ms === null || $old->response_time_ms <= 0) {
                return null;
            }

            $increase = $new->response_time_ms - $old->response_time_ms;
            $percent = (int) round(($increase / $old->response_time_ms) * 100);

            if ($increase < $minimum || $percent < $percentThreshold) {
                return null;
            }

            return [
                'application' => $this->applicationName($old),
                'before_ms' => $old->response_time_ms,
                'after_ms' => $new->response_time_ms,
                'increase_ms' => $increase,
                'increase_percent' => $percent,
            ];
        })->filter()->sortBy('application')->values()->all();
    }

    /** @param Collection<string, CheckerResult> $before @param Collection<string, CheckerResult> $after */
    private function missingQueueWorkers(Collection $before, Collection $after): array
    {
        $old = $before->firstWhere('check_key', CheckKey::QueueProcesses);
        $new = $after->firstWhere('check_key', CheckKey::QueueProcesses);
        $oldCommands = collect($old?->data['workers'] ?? [])->pluck('command')->filter()->unique();
        $newCommands = collect($new?->data['workers'] ?? [])->pluck('command')->filter()->unique();

        return $oldCommands->diff($newCommands)->sort()->values()->map(fn (string $command): array => [
            'command' => $command,
        ])->all();
    }

    /** @param Collection<string, CheckerResult> $before @param Collection<string, CheckerResult> $after */
    private function newPendingMigrations(Collection $before, Collection $after): array
    {
        return $after->where('check_key', CheckKey::Migrations)->map(function (CheckerResult $new, string $key) use ($before): ?array {
            $old = $before->get($key);

            if ($new->has_pending_migrations !== true || $old?->has_pending_migrations === true) {
                return null;
            }

            return ['application' => $this->applicationName($new)];
        })->filter()->sortBy('application')->values()->all();
    }

    /** @return array<string, mixed> */
    private function resultChange(CheckerResult $before, CheckerResult $after): array
    {
        return [
            'application' => $this->applicationName($before),
            'check' => $before->check_key->value,
            'before' => $before->status->value,
            'after' => $after->status->value,
        ];
    }

    private function applicationName(CheckerResult $result): string
    {
        return $result->application_name ?? 'Server';
    }

    private function resultKey(CheckerResult $result): string
    {
        return ($result->application_id ?? 'server').'|'.$result->check_key->value;
    }

    /** @param list<string> $values @param list<string> $other */
    private function sortedDifference(array $values, array $other): array
    {
        $difference = array_values(array_diff($values, $other));
        natcasesort($difference);

        return array_values($difference);
    }

    /** @param array<string, mixed> $data */
    private function plainText(CheckerRun $before, CheckerRun $after, array $data): string
    {
        $lines = [
            "Snapshot comparison: #{$before->id} -> #{$after->id}",
            'PHP: '.($data['phpVersion']['before'] ?? 'unknown').' -> '.($data['phpVersion']['after'] ?? 'unknown'),
            'Extensions added: '.($data['extensions']['added'] ? implode(', ', $data['extensions']['added']) : 'none'),
            'Extensions removed: '.($data['extensions']['removed'] ? implode(', ', $data['extensions']['removed']) : 'none'),
        ];

        foreach ($this->changeLines($data) as $line) {
            $lines[] = $line;
        }

        return implode(PHP_EOL, $lines);
    }

    /** @param array<string, mixed> $data */
    private function markdown(CheckerRun $before, CheckerRun $after, array $data): string
    {
        $lines = [
            "# Snapshot comparison: #{$before->id} → #{$after->id}",
            '',
            '- PHP: `'.($data['phpVersion']['before'] ?? 'unknown').'` → `'.($data['phpVersion']['after'] ?? 'unknown').'`',
            '- Extensions added: '.($data['extensions']['added'] ? implode(', ', $data['extensions']['added']) : 'none'),
            '- Extensions removed: '.($data['extensions']['removed'] ? implode(', ', $data['extensions']['removed']) : 'none'),
            '',
            '## Changes',
            '',
        ];

        $changes = $this->changeLines($data);
        $lines = [...$lines, ...array_map(fn (string $line): string => '- '.$line, $changes ?: ['No material changes detected.'])];

        return implode(PHP_EOL, $lines);
    }

    /** @param array<string, mixed> $data @return list<string> */
    private function changeLines(array $data): array
    {
        $lines = [];

        foreach ($data['passToFail'] as $change) {
            $lines[] = "Pass to fail: {$change['application']} / {$change['check']}";
        }
        foreach ($data['composerChanges'] as $change) {
            $lines[] = "Composer: {$change['application']} {$change['before']} -> {$change['after']}";
        }
        foreach ($data['httpStatusChanges'] as $change) {
            $lines[] = "HTTP: {$change['application']} {$change['before']} -> {$change['after']}";
        }
        foreach ($data['responseRegressions'] as $change) {
            $lines[] = "Response regression: {$change['application']} {$change['before_ms']}ms -> {$change['after_ms']}ms (+{$change['increase_percent']}%)";
        }
        foreach ($data['missingQueueWorkers'] as $change) {
            $lines[] = "Missing queue worker: {$change['command']}";
        }
        foreach ($data['newPendingMigrations'] as $change) {
            $lines[] = "New pending migrations: {$change['application']}";
        }

        return $lines;
    }
}
