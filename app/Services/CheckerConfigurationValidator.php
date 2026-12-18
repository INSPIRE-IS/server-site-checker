<?php

namespace App\Services;

use App\Data\ConfigurationReadiness;
use Illuminate\Validation\ValidationException;
use Throwable;

class CheckerConfigurationValidator
{
    public function __construct(private readonly ConfiguredApplications $applications) {}

    public function inspect(): ConfigurationReadiness
    {
        $issues = [];
        $host = (string) config('site-checker.ssh.host');
        $user = (string) config('site-checker.ssh.user');
        $port = (int) config('site-checker.ssh.port');
        $keyPath = (string) config('site-checker.ssh.private_key_path');

        if ($host === '') {
            $issues[] = 'Set CHECKER_SSH_HOST to the Forge server IP address or SSH hostname.';
        }
        if ($user === '') {
            $issues[] = 'Set CHECKER_SSH_USER to the server SSH user.';
        }
        if ($port < 1 || $port > 65535) {
            $issues[] = 'CHECKER_SSH_PORT must be between 1 and 65535.';
        }
        if ($keyPath === '') {
            $issues[] = 'Set CHECKER_SSH_PRIVATE_KEY_PATH to the local private-key file.';
        } elseif (! @is_file($keyPath) || ! @is_readable($keyPath)) {
            $issues[] = 'The configured SSH private-key file is not readable.';

            if (ini_get('open_basedir')) {
                $issues[] = 'PHP restricts file access in this process. Use a private key path allowed by this site’s open_basedir settings, such as its private shared deployment directory.';
            }
        }

        foreach (['site-checker.remote.php', 'site-checker.remote.composer'] as $key) {
            $path = (string) config($key);

            if (! str_starts_with($path, '/') || preg_match('/[\x00-\x1F\x7F]/', $path)) {
                $issues[] = "The {$key} setting must be an absolute POSIX path.";
            }
        }

        try {
            $enabled = $this->applications->enabled();

            if ($enabled->isEmpty()) {
                $issues[] = 'Enable at least one configured application.';
            }

            foreach ($enabled as $application) {
                if (str_contains($application->path, 'EXAMPLE')) {
                    $issues[] = "Replace the placeholder remote path for {$application->name}.";
                }
                if (str_ends_with((string) parse_url($application->url, PHP_URL_HOST), '.invalid')) {
                    $issues[] = "Replace the placeholder public URL for {$application->name}.";
                }
            }
        } catch (Throwable) {
            $issues[] = 'Correct the application definitions in config/site-checker.php.';
        }

        return new ConfigurationReadiness(array_values(array_unique($issues)));
    }

    public function ensureReady(): void
    {
        $readiness = $this->inspect();

        if (! $readiness->ready()) {
            throw ValidationException::withMessages([
                'configuration' => $readiness->issues,
            ]);
        }
    }
}
