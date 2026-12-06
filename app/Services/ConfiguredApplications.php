<?php

namespace App\Services;

use App\Data\ApplicationDefinition;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class ConfiguredApplications
{
    /** @return Collection<int, ApplicationDefinition> */
    public function all(): Collection
    {
        $applications = collect(config('site-checker.applications', []))
            ->map(fn (array $configuration): ApplicationDefinition => ApplicationDefinition::fromArray($configuration));

        $duplicateIds = $applications
            ->groupBy('id')
            ->filter(fn (Collection $group): bool => $group->count() > 1);

        if ($duplicateIds->isNotEmpty()) {
            throw new InvalidArgumentException('Application IDs must be unique: '.$duplicateIds->keys()->join(', '));
        }

        return $applications->values();
    }

    /** @return Collection<int, ApplicationDefinition> */
    public function enabled(): Collection
    {
        return $this->all()->filter->enabled->values();
    }
}
