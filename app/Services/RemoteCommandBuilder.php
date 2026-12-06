<?php

namespace App\Services;

use App\Data\ApplicationDefinition;
use App\Data\RemoteCommand;
use App\Enums\CheckKey;
use App\Enums\CheckScope;
use App\Support\PosixShell;
use InvalidArgumentException;

class RemoteCommandBuilder
{
    public function build(CheckKey $check, ?ApplicationDefinition $application = null): RemoteCommand
    {
        if ($check->scope() === CheckScope::Http) {
            throw new InvalidArgumentException('HTTP checks are not remote shell commands.');
        }

        if ($check->scope() === CheckScope::Application && $application === null) {
            throw new InvalidArgumentException("The [{$check->value}] check requires an application.");
        }

        $php = PosixShell::quote($this->absoluteConfiguredPath('site-checker.remote.php'));
        $composer = PosixShell::quote($this->absoluteConfiguredPath('site-checker.remote.composer'));
        $path = $application ? PosixShell::quote($application->path) : null;

        $command = match ($check) {
            CheckKey::ConfiguredPhpVersion => "{$php} -v",
            CheckKey::DefaultPhpVersion => 'php -v',
            CheckKey::DefaultPhpPath => 'command -v php',
            CheckKey::PhpModules => "{$php} -m",
            CheckKey::DiskUsage => 'df -h',
            CheckKey::QueueProcesses => "ps -eo user,pid,etimes,args | grep '[a]rtisan queue:work'",
            CheckKey::MemoryUsage => 'free -b',
            CheckKey::CpuInfo => 'lscpu',
            CheckKey::BlockDevices => 'lsblk -d -b -o NAME,ROTA,SIZE,MODEL,TYPE',
            CheckKey::Uptime => "printf 'UPTIME_SECONDS='; cut -d' ' -f1 /proc/uptime; printf 'LOAD_AVERAGES='; cut -d' ' -f1-3 /proc/loadavg",
            CheckKey::OperatingSystem => "cat /etc/os-release",
            CheckKey::KernelVersion => 'uname -r',
            CheckKey::PendingUpdates => "apt list --upgradable 2>/dev/null | tail -n +2",
            CheckKey::CurrentDirectory => "test -d {$path}",
            CheckKey::ResolvedPath => "readlink -f {$path}",
            CheckKey::LaravelVersion => "cd -- {$path} && {$php} artisan --version --no-ansi",
            CheckKey::ComposerRequirements => "cd -- {$path} && {$php} {$composer} check-platform-reqs --no-dev",
            CheckKey::Scheduler => "cd -- {$path} && {$php} artisan schedule:list --no-ansi",
            CheckKey::Migrations => "cd -- {$path} && {$php} artisan migrate:status --no-ansi",
            CheckKey::StorageWritable => "test -w {$path}/storage",
            CheckKey::BootstrapCacheWritable => "test -w {$path}/bootstrap/cache",
            CheckKey::BackupStatus => $this->backupStatusCommand($application),
            CheckKey::PublicUrl => throw new InvalidArgumentException('HTTP checks are not remote shell commands.'),
        };

        return new RemoteCommand($check, $command);
    }

    private function backupStatusCommand(ApplicationDefinition $application): string
    {
        if ($application->backupLogPrefix === null) {
            throw new InvalidArgumentException("Application [{$application->id}] has no backup log configured.");
        }

        $pattern = PosixShell::quote($application->backupLogPrefix.'-*.log');
        $success = PosixShell::quote('Backup and remote size verification completed successfully');

        return 'latest=$(find "$HOME/.local/state/whitehart-b2-backup" -maxdepth 1 -type f -name '.$pattern
            .' -printf \'%T@ %p\\n\' 2>/dev/null | sort -nr | head -n 1); '
            .'test -n "$latest" || { printf \'BACKUP_LOG_MISSING=1\\n\'; exit 3; }; '
            .'file=${latest#* }; printf \'MODIFIED_EPOCH=\'; stat -c \'%Y\' "$file"; '
            .'if grep -Fq '.$success.' "$file"; then printf \'VERIFIED_SUCCESS=1\\n\'; else printf \'VERIFIED_SUCCESS=0\\n\'; fi; '
            .'printf \'LOG_TAIL_START\\n\'; tail -n 20 "$file"';
    }

    private function absoluteConfiguredPath(string $key): string
    {
        $path = (string) config($key);

        if (! str_starts_with($path, '/') || preg_match('/[\x00-\x1F\x7F]/', $path)) {
            throw new InvalidArgumentException("The [{$key}] value must be an absolute POSIX path.");
        }

        return $path;
    }
}
