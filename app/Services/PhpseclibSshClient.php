<?php

namespace App\Services;

use App\Contracts\SshClient;
use App\Data\CommandExecution;
use App\Data\RemoteCommand;
use App\Exceptions\SshDiagnosticException;
use InvalidArgumentException;
use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Net\SSH2;
use RuntimeException;
use Throwable;

class PhpseclibSshClient implements SshClient
{
    /** @var array<string, SSH2> */
    private array $connections = [];

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $user,
        private readonly string $privateKeyPath,
        private readonly int $timeout,
    ) {}

    public function execute(RemoteCommand $command, ?string $user = null): CommandExecution
    {
        $ssh = $this->connection($user ?? $this->user);
        $ssh->setTimeout($command->timeoutSeconds ?? $this->timeout);
        $startedAt = hrtime(true);
        $stdout = $ssh->exec($command->command);
        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

        if ($stdout === false) {
            throw new RuntimeException('The remote command could not be executed.');
        }

        $exitCode = $ssh->getExitStatus();

        return new CommandExecution(
            exitCode: is_int($exitCode) ? $exitCode : null,
            stdout: $stdout,
            stderr: $ssh->getStdError(),
            durationMs: $durationMs,
        );
    }

    private function connection(string $user): SSH2
    {
        if (isset($this->connections[$user])) {
            return $this->connections[$user];
        }

        $this->validateConfiguration($user);

        $keyContents = @file_get_contents($this->privateKeyPath);

        if ($keyContents === false) {
            throw new SshDiagnosticException('The configured SSH private key could not be read by this process.');
        }

        $ssh = new SSH2($this->host, $this->port, $this->timeout);
        $ssh->setTimeout($this->timeout);
        $ssh->enableQuietMode();
        try {
            $key = PublicKeyLoader::loadPrivateKey($keyContents);
        } catch (Throwable $exception) {
            throw new SshDiagnosticException('The configured private key could not be loaded. Check its format and whether it requires a passphrase.', previous: $exception);
        }
        unset($keyContents);

        try {
            $authenticated = $ssh->login($user, $key);
        } catch (Throwable $exception) {
            throw new SshDiagnosticException('The SSH connection failed or timed out. Check the host, port, and firewall rules for the checker host.', previous: $exception);
        }

        if (! $authenticated) {
            throw new SshDiagnosticException('SSH rejected the key for this account. Check the matching public key and account permissions on the monitored server.');
        }

        return $this->connections[$user] = $ssh;
    }

    private function validateConfiguration(string $user): void
    {
        if ($this->host === '' || $user === '' || preg_match('/[\x00-\x1F\x7F]/', $user)) {
            throw new InvalidArgumentException('SSH host and user must be configured.');
        }

        if ($this->port < 1 || $this->port > 65535) {
            throw new InvalidArgumentException('SSH port must be between 1 and 65535.');
        }

        if ($this->timeout < 1) {
            throw new InvalidArgumentException('SSH timeout must be at least one second.');
        }

        if ($this->privateKeyPath === '' || ! @is_file($this->privateKeyPath) || ! @is_readable($this->privateKeyPath)) {
            throw new SshDiagnosticException('The configured SSH private key path must reference a file readable by this process.');
        }
    }
}
