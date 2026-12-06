<?php

namespace App\Services;

use App\Contracts\SshClient;
use App\Data\ApplicationDefinition;
use App\Data\CommandExecution;
use App\Enums\TakeoverInventoryKey;

class TakeoverInventoryService
{
    public function __construct(
        private readonly TakeoverInventoryCommandBuilder $commands,
        private readonly SshClient $client,
        private readonly OutputSanitizer $output,
    ) {}

    public function run(
        TakeoverInventoryKey $key,
        ?ApplicationDefinition $application = null,
    ): CommandExecution {
        $command = $this->commands->build($key, $application);
        $result = $this->client->execute($command, $application?->systemUser);

        return new CommandExecution(
            exitCode: $result->exitCode,
            stdout: $this->output->sanitize($result->stdout),
            stderr: $this->output->sanitize($result->stderr),
            durationMs: $result->durationMs,
        );
    }
}
