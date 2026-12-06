<?php

namespace App\Data;

final readonly class ConfigurationReadiness
{
    /** @param list<string> $issues */
    public function __construct(public array $issues) {}

    public function ready(): bool
    {
        return $this->issues === [];
    }
}
