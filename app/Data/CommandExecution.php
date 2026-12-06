<?php

namespace App\Data;

final readonly class CommandExecution
{
    public function __construct(
        public ?int $exitCode,
        public string $stdout,
        public string $stderr,
        public int $durationMs,
    ) {}

    public function succeeded(): bool
    {
        return $this->exitCode === 0;
    }
}
