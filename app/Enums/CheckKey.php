<?php

namespace App\Enums;

enum CheckKey: string
{
    case ConfiguredPhpVersion = 'server.configured_php_version';
    case DefaultPhpVersion = 'server.default_php_version';
    case DefaultPhpPath = 'server.default_php_path';
    case PhpModules = 'server.php_modules';
    case DiskUsage = 'server.disk_usage';
    case QueueProcesses = 'server.queue_processes';
    case MemoryUsage = 'server.memory_usage';
    case CpuInfo = 'server.cpu_info';
    case BlockDevices = 'server.block_devices';
    case Uptime = 'server.uptime';
    case OperatingSystem = 'server.operating_system';
    case KernelVersion = 'server.kernel_version';
    case PendingUpdates = 'server.pending_updates';

    case CurrentDirectory = 'application.current_directory';
    case ResolvedPath = 'application.resolved_path';
    case LaravelVersion = 'application.laravel_version';
    case ComposerRequirements = 'application.composer_requirements';
    case Scheduler = 'application.scheduler';
    case Migrations = 'application.migrations';
    case StorageWritable = 'application.storage_writable';
    case BootstrapCacheWritable = 'application.bootstrap_cache_writable';
    case BackupStatus = 'application.backup_status';

    case PublicUrl = 'http.public_url';

    public function scope(): CheckScope
    {
        return match ($this) {
            self::ConfiguredPhpVersion,
            self::DefaultPhpVersion,
            self::DefaultPhpPath,
            self::PhpModules,
            self::DiskUsage,
            self::QueueProcesses => CheckScope::Server,
            self::MemoryUsage,
            self::CpuInfo,
            self::BlockDevices,
            self::Uptime,
            self::OperatingSystem,
            self::KernelVersion,
            self::PendingUpdates => CheckScope::Server,

            self::PublicUrl => CheckScope::Http,

            default => CheckScope::Application,
        };
    }
}
