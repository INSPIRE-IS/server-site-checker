<?php

namespace App\Data;

use App\Enums\CheckKey;
use App\Enums\TakeoverInventoryKey;

final readonly class RemoteCommand
{
    public function __construct(
        public CheckKey|TakeoverInventoryKey $check,
        public string $command,
        public ?int $timeoutSeconds = null,
    ) {}
}
