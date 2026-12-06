<?php

namespace App\Services;

use App\Contracts\SshClient;
use App\Data\ApplicationDefinition;
use App\Data\CommandExecution;
use App\Enums\CheckKey;
use Illuminate\Support\Facades\Log;
use Throwable;

class SshCheckService
{
    public function __construct(
        private readonly CheckerEnvironmentGuard $guard,
        private readonly RemoteCommandBuilder $commands,
        private readonly SshClient $client,
        private readonly OutputSanitizer $output,
    ) {}

    public function run(CheckKey $check, ?ApplicationDefinition $application = null): CommandExecution
    {
        $this->guard->ensureChecksAreAllowed();
        $command = $this->commands->build($check, $application);

        try {
            $result = $this->client->execute($command, $application?->systemUser);
        } catch (Throwable $exception) {
            Log::warning('Remote site check failed to execute.', [
                'check' => $check->value,
                'application_id' => $application?->id,
                'exception' => $exception::class,
            ]);

            throw $exception;
        }

        $sanitized = new CommandExecution(
            exitCode: $result->exitCode,
            stdout: $this->output->sanitize($result->stdout),
            stderr: $this->output->sanitize($result->stderr),
            durationMs: $result->durationMs,
        );

        Log::info('Remote site check completed.', [
            'check' => $check->value,
            'application_id' => $application?->id,
            'exit_code' => $sanitized->exitCode,
            'duration_ms' => $sanitized->durationMs,
        ]);

        return $sanitized;
    }
}
