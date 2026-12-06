<?php

namespace App\Services;

use App\Data\ConfigurationReadiness;
use Illuminate\Validation\ValidationException;

class TakeoverReadinessService
{
    public function __construct(private readonly CheckerConfigurationValidator $checker) {}

    public function inventory(): ConfigurationReadiness
    {
        $issues = [];

        if (! config('takeover.enabled', false)) {
            $issues[] = 'Set TAKEOVER_ENABLED=true to allow read-only takeover inventory runs.';
        }

        $issues = [...$issues, ...$this->checker->inspect()->issues];

        return new ConfigurationReadiness(array_values(array_unique($issues)));
    }

    public function backup(): ConfigurationReadiness
    {
        $issues = $this->inventory()->issues;
        $disk = (string) config('takeover.storage.disk');

        if (! in_array($disk, ['takeover_local', 'takeover_s3'], true)) {
            $issues[] = 'TAKEOVER_STORAGE_DISK must be takeover_local or takeover_s3.';
        }

        if ($disk === 'takeover_local' && blank(config('takeover.storage.local_root'))) {
            $issues[] = 'Set TAKEOVER_LOCAL_ROOT to a private backup destination with sufficient capacity.';
        } elseif ($disk === 'takeover_local' && ! is_dir((string) config('takeover.storage.local_root'))) {
            $issues[] = 'Connect the configured local backup destination.';
        } elseif ($disk === 'takeover_local' && ! is_writable((string) config('takeover.storage.local_root'))) {
            $issues[] = 'The configured local backup destination is not writable.';
        }

        if ($disk === 'takeover_s3' && (blank(config('filesystems.disks.takeover_s3.bucket'))
            || blank(config('filesystems.disks.takeover_s3.key'))
            || blank(config('filesystems.disks.takeover_s3.secret')))) {
            $issues[] = 'Configure the private S3-compatible bucket credentials.';
        }

        return new ConfigurationReadiness(array_values(array_unique($issues)));
    }

    public function ensureInventoryReady(): void
    {
        $readiness = $this->inventory();

        if (! $readiness->ready()) {
            throw ValidationException::withMessages([
                'configuration' => $readiness->issues,
            ]);
        }
    }
}
