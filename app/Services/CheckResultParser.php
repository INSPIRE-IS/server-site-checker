<?php

namespace App\Services;

use App\Data\CommandExecution;
use App\Data\ParsedCommandResult;
use App\Enums\CheckKey;
use App\Enums\CheckStatus;
use InvalidArgumentException;

class CheckResultParser
{
    public function parse(CheckKey $check, CommandExecution $execution): ParsedCommandResult
    {
        if ($check === CheckKey::PublicUrl) {
            throw new InvalidArgumentException('Public URL results are parsed by HttpCheckService.');
        }

        if ($check === CheckKey::QueueProcesses) {
            return $this->queueProcesses($execution);
        }

        if ($check === CheckKey::BackupStatus) {
            return $this->backupStatus($execution);
        }

        if (! $execution->succeeded()) {
            return new ParsedCommandResult(CheckStatus::Failed, [
                'exit_code' => $execution->exitCode,
            ]);
        }

        return match ($check) {
            CheckKey::ConfiguredPhpVersion,
            CheckKey::DefaultPhpVersion => $this->phpVersion($execution),
            CheckKey::DefaultPhpPath => $this->singleValue($execution, 'path'),
            CheckKey::PhpModules => $this->phpModules($execution),
            CheckKey::MemoryUsage => $this->memoryUsage($execution),
            CheckKey::CpuInfo => $this->cpuInfo($execution),
            CheckKey::DiskUsage => $this->diskUsage($execution),
            CheckKey::BlockDevices => $this->blockDevices($execution),
            CheckKey::Uptime => $this->uptime($execution),
            CheckKey::OperatingSystem => $this->operatingSystem($execution),
            CheckKey::KernelVersion => $this->singleValue($execution, 'kernel_version'),
            CheckKey::PendingUpdates => $this->pendingUpdates($execution),
            CheckKey::ResolvedPath => $this->singleValue($execution, 'resolved_path'),
            CheckKey::LaravelVersion => $this->laravelVersion($execution),
            CheckKey::ComposerRequirements => new ParsedCommandResult(CheckStatus::Passed, [
                'requirements_satisfied' => true,
            ]),
            CheckKey::Migrations => $this->migrations($execution),
            CheckKey::CurrentDirectory,
            CheckKey::Scheduler,
            CheckKey::StorageWritable,
            CheckKey::BootstrapCacheWritable => new ParsedCommandResult(CheckStatus::Passed),
            CheckKey::QueueProcesses,
            CheckKey::BackupStatus,
            CheckKey::PublicUrl => throw new InvalidArgumentException('Unsupported command result.'),
        };
    }

    private function memoryUsage(CommandExecution $execution): ParsedCommandResult
    {
        if (! preg_match('/^Mem:\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)/m', $execution->stdout, $matches)) {
            return new ParsedCommandResult(CheckStatus::Warning);
        }

        $total = (int) $matches[1];
        $used = (int) $matches[2];
        $available = (int) $matches[6];

        return new ParsedCommandResult(CheckStatus::Passed, [
            'total_bytes' => $total,
            'used_bytes' => $used,
            'available_bytes' => $available,
            'used_percent' => $total > 0 ? round(($used / $total) * 100, 1) : null,
        ]);
    }

    private function cpuInfo(CommandExecution $execution): ParsedCommandResult
    {
        $values = $this->colonSeparatedLines($execution->stdout);
        $cores = isset($values['CPU(s)']) ? (int) $values['CPU(s)'] : null;

        return new ParsedCommandResult($cores ? CheckStatus::Passed : CheckStatus::Warning, [
            'model' => $values['Model name'] ?? null,
            'architecture' => $values['Architecture'] ?? null,
            'logical_cpus' => $cores,
            'cores_per_socket' => isset($values['Core(s) per socket']) ? (int) $values['Core(s) per socket'] : null,
            'threads_per_core' => isset($values['Thread(s) per core']) ? (int) $values['Thread(s) per core'] : null,
        ]);
    }

    private function diskUsage(CommandExecution $execution): ParsedCommandResult
    {
        $lines = array_values(array_filter(preg_split('/\R/', trim($execution->stdout)) ?: []));
        $line = collect($lines)->first(fn (string $value): bool => preg_match('/\s\/\s*$/', $value) === 1)
            ?? ($lines[1] ?? null);

        if (! $line || ! preg_match('/^(\S+)\s+(\S+)\s+(\S+)\s+(\S+)\s+(\d+)%\s+(\S+)$/', trim($line), $matches)) {
            return new ParsedCommandResult(CheckStatus::Warning);
        }

        $percent = (int) $matches[5];

        return new ParsedCommandResult($percent >= 90 ? CheckStatus::Warning : CheckStatus::Passed, [
            'filesystem' => $matches[1],
            'size' => $matches[2],
            'used' => $matches[3],
            'available' => $matches[4],
            'used_percent' => $percent,
            'mount' => $matches[6],
        ]);
    }

    private function blockDevices(CommandExecution $execution): ParsedCommandResult
    {
        $lines = array_values(array_filter(preg_split('/\R/', trim($execution->stdout)) ?: []));
        array_shift($lines);
        $devices = [];

        foreach ($lines as $line) {
            if (preg_match('/^(\S+)\s+([01])\s+(\d+)\s+(.*?)\s+(\S+)$/', trim($line), $matches)) {
                $devices[] = [
                    'name' => $matches[1],
                    'rotational' => $matches[2] === '1',
                    'size_bytes' => (int) $matches[3],
                    'model' => trim($matches[4]),
                    'type' => $matches[5],
                ];
            }
        }

        return new ParsedCommandResult($devices === [] ? CheckStatus::Warning : CheckStatus::Passed, ['devices' => $devices]);
    }

    private function uptime(CommandExecution $execution): ParsedCommandResult
    {
        preg_match('/UPTIME_SECONDS=([\d.]+)/', $execution->stdout, $uptime);
        preg_match('/LOAD_AVERAGES=([\d.]+)\s+([\d.]+)\s+([\d.]+)/', $execution->stdout, $load);
        $seconds = isset($uptime[1]) ? (int) floor((float) $uptime[1]) : null;

        return new ParsedCommandResult($seconds === null ? CheckStatus::Warning : CheckStatus::Passed, [
            'uptime_seconds' => $seconds,
            'load_1' => isset($load[1]) ? (float) $load[1] : null,
            'load_5' => isset($load[2]) ? (float) $load[2] : null,
            'load_15' => isset($load[3]) ? (float) $load[3] : null,
        ]);
    }

    private function operatingSystem(CommandExecution $execution): ParsedCommandResult
    {
        preg_match('/^PRETTY_NAME=(?:"([^"]+)"|(.+))$/m', $execution->stdout, $matches);
        $name = $matches[1] ?? $matches[2] ?? null;

        return new ParsedCommandResult($name ? CheckStatus::Passed : CheckStatus::Warning, ['operating_system' => $name]);
    }

    private function pendingUpdates(CommandExecution $execution): ParsedCommandResult
    {
        $updates = array_values(array_filter(preg_split('/\R/', trim($execution->stdout)) ?: []));

        return new ParsedCommandResult($updates === [] ? CheckStatus::Passed : CheckStatus::Warning, [
            'count' => count($updates),
            'packages' => array_slice($updates, 0, 50),
            'source' => 'Current local APT cache; this check does not run apt update.',
        ]);
    }

    private function backupStatus(CommandExecution $execution): ParsedCommandResult
    {
        preg_match('/MODIFIED_EPOCH=(\d+)/', $execution->stdout, $modified);
        preg_match('/VERIFIED_SUCCESS=([01])/', $execution->stdout, $verified);

        if (! isset($modified[1]) || ! isset($verified[1])) {
            return new ParsedCommandResult(CheckStatus::Failed, ['verified' => false]);
        }

        $completedAt = \Illuminate\Support\Carbon::createFromTimestamp((int) $modified[1]);
        $ageHours = round($completedAt->diffInMinutes(now(), true) / 60, 1);
        $wasSuccessful = $verified[1] === '1';
        $maximumAge = 36;
        $fresh = $ageHours <= $maximumAge;

        return new ParsedCommandResult(
            ! $wasSuccessful ? CheckStatus::Failed : ($fresh ? CheckStatus::Passed : CheckStatus::Warning),
            [
                'verified' => $wasSuccessful,
                'completed_at' => $completedAt->toIso8601String(),
                'age_hours' => $ageHours,
                'maximum_age_hours' => $maximumAge,
                'fresh' => $fresh,
            ],
        );
    }

    /** @return array<string, string> */
    private function colonSeparatedLines(string $output): array
    {
        $values = [];

        foreach (preg_split('/\R/', $output) ?: [] as $line) {
            if (preg_match('/^([^:]+):\s*(.+)$/', $line, $matches)) {
                $values[trim($matches[1])] = trim($matches[2]);
            }
        }

        return $values;
    }

    private function phpVersion(CommandExecution $execution): ParsedCommandResult
    {
        if (! preg_match('/\bPHP\s+(\d+\.\d+\.\d+(?:[-+][^\s]+)?)/i', $execution->stdout, $matches)) {
            return new ParsedCommandResult(CheckStatus::Warning, ['php_version' => null]);
        }

        return new ParsedCommandResult(CheckStatus::Passed, ['php_version' => $matches[1]]);
    }

    private function phpModules(CommandExecution $execution): ParsedCommandResult
    {
        $modules = preg_split('/\R/', $execution->stdout) ?: [];
        $modules = array_values(array_unique(array_filter(array_map('trim', $modules), function (string $line): bool {
            return $line !== '' && ! preg_match('/^\[(?:PHP|Zend) Modules\]$/i', $line);
        })));
        natcasesort($modules);
        $modules = array_values($modules);

        return new ParsedCommandResult(
            $modules === [] ? CheckStatus::Warning : CheckStatus::Passed,
            ['modules' => $modules],
        );
    }

    private function queueProcesses(CommandExecution $execution): ParsedCommandResult
    {
        if (! in_array($execution->exitCode, [0, 1], true)) {
            return new ParsedCommandResult(CheckStatus::Failed, [
                'exit_code' => $execution->exitCode,
                'worker_count' => 0,
                'workers' => [],
            ]);
        }

        $workers = [];

        foreach (preg_split('/\R/', trim($execution->stdout)) ?: [] as $line) {
            if (preg_match('/^\s*(\S+)\s+(\d+)\s+(\d+)\s+(.+)$/', $line, $matches)) {
                $workers[] = [
                    'user' => $matches[1],
                    'pid' => (int) $matches[2],
                    'elapsed_seconds' => (int) $matches[3],
                    'command' => $matches[4],
                ];
            }
        }

        return new ParsedCommandResult(
            $workers === [] ? CheckStatus::Warning : CheckStatus::Passed,
            [
                'worker_count' => count($workers),
                'workers' => $workers,
            ],
        );
    }

    private function laravelVersion(CommandExecution $execution): ParsedCommandResult
    {
        if (! preg_match('/Laravel(?: Framework)?\s+([\w.+-]+)/i', $execution->stdout, $matches)) {
            return new ParsedCommandResult(CheckStatus::Warning, ['laravel_version' => null]);
        }

        return new ParsedCommandResult(CheckStatus::Passed, ['laravel_version' => $matches[1]]);
    }

    private function migrations(CommandExecution $execution): ParsedCommandResult
    {
        $hasPending = (bool) preg_match('/\bPending\b|^\|\s*No\s*\|/im', $execution->stdout);

        return new ParsedCommandResult(
            $hasPending ? CheckStatus::Warning : CheckStatus::Passed,
            ['has_pending_migrations' => $hasPending],
            $hasPending,
        );
    }

    private function singleValue(CommandExecution $execution, string $key): ParsedCommandResult
    {
        $value = trim($execution->stdout);

        return new ParsedCommandResult(
            $value === '' ? CheckStatus::Warning : CheckStatus::Passed,
            [$key => $value !== '' ? $value : null],
        );
    }
}
