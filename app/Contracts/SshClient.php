<?php

namespace App\Contracts;

use App\Data\CommandExecution;
use App\Data\RemoteCommand;

interface SshClient
{
    public function execute(RemoteCommand $command, ?string $user = null): CommandExecution;
}
