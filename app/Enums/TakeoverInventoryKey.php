<?php

namespace App\Enums;

enum TakeoverInventoryKey: string
{
    case Hostname = 'server.hostname';
    case OsRelease = 'server.os_release';
    case Kernel = 'server.kernel';
    case DiskBytes = 'server.disk_bytes';
    case MemoryBytes = 'server.memory_bytes';
    case RunningServices = 'server.running_services';
    case NginxSites = 'server.nginx_sites';
    case UserCron = 'server.user_cron';
    case QueueProcesses = 'server.queue_processes';

    case ResolvedPath = 'application.resolved_path';
    case GitRemote = 'application.git_remote';
    case GitBranch = 'application.git_branch';
    case GitCommit = 'application.git_commit';
    case DirectorySizes = 'application.directory_sizes';
    case EnvironmentMetadata = 'application.environment_metadata';
    case DatabaseIdentity = 'application.database_identity';

    public function scope(): CheckScope
    {
        return str_starts_with($this->value, 'server.')
            ? CheckScope::Server
            : CheckScope::Application;
    }
}
