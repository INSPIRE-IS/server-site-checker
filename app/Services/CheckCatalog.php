<?php

namespace App\Services;

use App\Enums\CheckKey;

class CheckCatalog
{
    /** @return list<CheckKey> */
    public function serverChecks(): array
    {
        return [
            CheckKey::ConfiguredPhpVersion,
            CheckKey::DefaultPhpVersion,
            CheckKey::DefaultPhpPath,
            CheckKey::PhpModules,
            CheckKey::DiskUsage,
            CheckKey::QueueProcesses,
        ];
    }

    /** @return list<CheckKey> */
    public function applicationChecks(): array
    {
        return [
            CheckKey::CurrentDirectory,
            CheckKey::ResolvedPath,
            CheckKey::LaravelVersion,
            CheckKey::ComposerRequirements,
            CheckKey::Scheduler,
            CheckKey::Migrations,
            CheckKey::StorageWritable,
            CheckKey::BootstrapCacheWritable,
        ];
    }

    /** @return list<CheckKey> */
    public function resourceChecks(): array
    {
        return [
            CheckKey::MemoryUsage,
            CheckKey::CpuInfo,
            CheckKey::DiskUsage,
            CheckKey::BlockDevices,
            CheckKey::Uptime,
            CheckKey::OperatingSystem,
            CheckKey::KernelVersion,
            CheckKey::PendingUpdates,
        ];
    }

    /** @return list<CheckKey> */
    public function siteServerChecks(): array
    {
        return [CheckKey::QueueProcesses];
    }
}
