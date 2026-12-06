<?php

namespace App\Services;

use App\Data\ApplicationDefinition;
use App\Data\RemoteCommand;
use App\Enums\CheckScope;
use App\Enums\TakeoverInventoryKey;
use App\Support\PosixShell;
use InvalidArgumentException;

class TakeoverInventoryCommandBuilder
{
    public function build(
        TakeoverInventoryKey $key,
        ?ApplicationDefinition $application = null,
    ): RemoteCommand {
        if ($key->scope() === CheckScope::Application && $application === null) {
            throw new InvalidArgumentException("The [{$key->value}] inventory item requires an application.");
        }

        $path = $application ? PosixShell::quote($application->path) : null;
        $php = PosixShell::quote($this->absoluteConfiguredPath('site-checker.remote.php'));

        $command = match ($key) {
            TakeoverInventoryKey::Hostname => 'hostname',
            TakeoverInventoryKey::OsRelease => 'cat /etc/os-release',
            TakeoverInventoryKey::Kernel => 'uname -srmo',
            TakeoverInventoryKey::DiskBytes => 'df -B1 -P',
            TakeoverInventoryKey::MemoryBytes => 'free -b',
            TakeoverInventoryKey::RunningServices => 'systemctl list-units --type=service --state=running --no-pager --no-legend',
            TakeoverInventoryKey::NginxSites => "find /etc/nginx/sites-enabled -maxdepth 1 -type l -printf '%f|%l\\n'",
            TakeoverInventoryKey::UserCron => 'crontab -l',
            TakeoverInventoryKey::QueueProcesses => "ps -eo user,pid,etimes,args | grep '[a]rtisan queue:work'",
            TakeoverInventoryKey::ResolvedPath => "readlink -f {$path}",
            TakeoverInventoryKey::GitRemote => "cd -- {$path} && git config --get remote.origin.url",
            TakeoverInventoryKey::GitBranch => "cd -- {$path} && git branch --show-current",
            TakeoverInventoryKey::GitCommit => "cd -- {$path} && git rev-parse HEAD",
            TakeoverInventoryKey::DirectorySizes => "du -sb -- {$path}/storage {$path}/public 2>/dev/null",
            TakeoverInventoryKey::EnvironmentMetadata => "test -f {$path}/.env && stat -c 'bytes=%s|modified=%y' {$path}/.env && sha256sum {$path}/.env",
            TakeoverInventoryKey::DatabaseIdentity => "cd -- {$path} && {$php} artisan tinker --execute=".PosixShell::quote(
                "echo json_encode(['driver' => config('database.default'), 'database' => config('database.connections.'.config('database.default').'.database')]);"
            ),
        };

        return new RemoteCommand(
            check: $key,
            command: $command,
            timeoutSeconds: $key === TakeoverInventoryKey::DirectorySizes ? 300 : null,
        );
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
