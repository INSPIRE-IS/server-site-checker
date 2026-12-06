<?php

namespace App\Data;

use App\Enums\CheckStatus;

final readonly class HttpCheckResult
{
    public function __construct(
        public CheckStatus $status,
        public ?int $statusCode,
        public string $finalUrl,
        public int $redirectCount,
        public int $responseTimeMs,
        public ?string $error = null,
    ) {}
}
