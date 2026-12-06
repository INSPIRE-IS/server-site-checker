<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

class ExportRootServerConfiguration extends Command
{
    protected $signature = 'takeover:export-root-config';

    protected $description = 'Interactively export root-readable server configuration without storing the sudo password';

    public function handle(): int
    {
        if (! config('takeover.enabled', false)) {
            $this->error('Set TAKEOVER_ENABLED=true before running takeover exports.');

            return self::FAILURE;
        }

        if (! config('takeover.allow_secret_export', false)) {
            $this->error('Set TAKEOVER_ALLOW_SECRET_EXPORT=true before exporting sensitive root configuration.');

            return self::FAILURE;
        }

        $host = (string) config('site-checker.ssh.host');
        $port = (int) config('site-checker.ssh.port', 22);
        $user = (string) config('site-checker.ssh.user', 'forge');
        $keyPath = (string) config('site-checker.ssh.private_key_path');
        $backupRoot = (string) config('takeover.storage.local_root');
        $sshBinary = (string) config('takeover.root_export.ssh_binary', 'ssh');
        $remoteScript = resource_path('operations/root-config-export.sh');

        foreach ([
            'SSH host' => $host,
            'SSH user' => $user,
            'SSH private key' => $keyPath,
            'backup destination' => $backupRoot,
        ] as $label => $value) {
            if (blank($value)) {
                $this->error("The {$label} is not configured.");

                return self::FAILURE;
            }
        }

        if ($port < 1 || $port > 65535) {
            $this->error('The configured SSH port is invalid.');

            return self::FAILURE;
        }

        if (! is_file($keyPath) || ! is_readable($keyPath)) {
            $this->error('The configured SSH private key is not readable.');

            return self::FAILURE;
        }

        if (! is_file($remoteScript) || ! is_readable($remoteScript)) {
            $this->error('The vetted root-export script is unavailable.');

            return self::FAILURE;
        }

        if (! is_dir($backupRoot) || ! is_writable($backupRoot)) {
            $this->error('The configured external-drive backup destination is unavailable or not writable.');

            return self::FAILURE;
        }

        $this->warn('This export contains root-readable configuration, database grants and cron definitions.');
        $this->warn('The sudo password is used only as process input and is not stored.');

        if (! $this->confirm('Continue with the one-time root configuration export?')) {
            $this->components->info('Export cancelled.');

            return self::SUCCESS;
        }

        $sudoPassword = $this->secret('Server sudo password');

        if (! is_string($sudoPassword) || $sudoPassword === '' || Str::contains($sudoPassword, ["\r", "\n"])) {
            $this->error('A non-empty, single-line sudo password is required.');

            return self::FAILURE;
        }

        $destination = $backupRoot.DIRECTORY_SEPARATOR.'server-config';
        $logDirectory = $backupRoot.DIRECTORY_SEPARATOR.'verification'.DIRECTORY_SEPARATOR.'logs';

        if ((! is_dir($destination) && ! mkdir($destination, 0700, true))
            || (! is_dir($logDirectory) && ! mkdir($logDirectory, 0700, true))) {
            $this->error('Unable to create the root-export destination directories.');

            return self::FAILURE;
        }

        $stamp = now()->format('Ymd-His');
        $archivePath = $destination.DIRECTORY_SEPARATOR."{$stamp}-root-server-config.tar.gz";
        $partialPath = $archivePath.'.partial';
        $logPath = $logDirectory.DIRECTORY_SEPARATOR."{$stamp}-root-server-config.stderr.log";
        $archive = fopen($partialPath, 'wb');
        $log = fopen($logPath, 'wb');

        if ($archive === false || $log === false) {
            $this->closeStreams($archive, $log);
            $this->error('Unable to create the local root-export files.');

            return self::FAILURE;
        }

        $script = file_get_contents($remoteScript);
        $process = new Process([
            $sshBinary,
            '-T',
            '-o', 'BatchMode=yes',
            '-o', 'ConnectTimeout=20',
            '-p', (string) $port,
            '-i', $keyPath,
            "{$user}@{$host}",
            "sudo -k; exec sudo -S -p '' /bin/sh -s",
        ]);
        $process->setTimeout((float) config('takeover.root_export.timeout', 600));
        $process->setInput($sudoPassword."\n".$script);
        $sudoPassword = null;
        $script = null;

        try {
            $exitCode = $process->run(function (string $type, string $buffer) use ($archive, $log): void {
                fwrite($type === Process::OUT ? $archive : $log, $buffer);
            });
        } catch (Throwable $exception) {
            fwrite($log, $exception::class.': '.$exception->getMessage().PHP_EOL);
            $exitCode = self::FAILURE;
        } finally {
            $process->setInput(null);
            $this->closeStreams($archive, $log);
        }

        if ($exitCode !== 0 || ! is_file($partialPath) || filesize($partialPath) === 0) {
            @unlink($partialPath);
            $this->error("Root configuration export failed. Review {$logPath}.");

            return self::FAILURE;
        }

        if (! rename($partialPath, $archivePath)) {
            @unlink($partialPath);
            $this->error('The completed root archive could not be finalized.');

            return self::FAILURE;
        }

        $hash = hash_file('sha256', $archivePath);
        file_put_contents($archivePath.'.sha256', strtolower($hash).'  '.basename($archivePath).PHP_EOL, LOCK_EX);

        $this->components->info('Root configuration export completed.');
        $this->line($archivePath);
        $this->line('The archive deliberately excludes /etc/shadow, SSH private keys and TLS private keys.');

        return self::SUCCESS;
    }

    /** @param resource|false $archive @param resource|false $log */
    private function closeStreams($archive, $log): void
    {
        if (is_resource($archive)) {
            fclose($archive);
        }

        if (is_resource($log)) {
            fclose($log);
        }
    }
}
