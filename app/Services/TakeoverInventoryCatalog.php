<?php

namespace App\Services;

use App\Enums\TakeoverInventoryKey;

class TakeoverInventoryCatalog
{
    /** @return list<TakeoverInventoryKey> */
    public function serverItems(): array
    {
        return [
            TakeoverInventoryKey::Hostname,
            TakeoverInventoryKey::OsRelease,
            TakeoverInventoryKey::Kernel,
            TakeoverInventoryKey::DiskBytes,
            TakeoverInventoryKey::MemoryBytes,
            TakeoverInventoryKey::RunningServices,
            TakeoverInventoryKey::NginxSites,
            TakeoverInventoryKey::UserCron,
            TakeoverInventoryKey::QueueProcesses,
        ];
    }

    /** @return list<TakeoverInventoryKey> */
    public function applicationItems(): array
    {
        return [
            TakeoverInventoryKey::ResolvedPath,
            TakeoverInventoryKey::GitRemote,
            TakeoverInventoryKey::GitBranch,
            TakeoverInventoryKey::GitCommit,
            TakeoverInventoryKey::DirectorySizes,
            TakeoverInventoryKey::EnvironmentMetadata,
            TakeoverInventoryKey::DatabaseIdentity,
        ];
    }
}
