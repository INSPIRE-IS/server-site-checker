<?php

namespace App\Data;

use App\Enums\CheckStatus;

final readonly class ParsedCommandResult
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public CheckStatus $status,
        public array $data = [],
        public ?bool $hasPendingMigrations = null,
    ) {}
}
