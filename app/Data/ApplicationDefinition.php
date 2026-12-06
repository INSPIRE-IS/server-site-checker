<?php

namespace App\Data;

use InvalidArgumentException;

final readonly class ApplicationDefinition
{
    /**
     * @param  list<int>  $expectedHttpStatuses
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $url,
        public string $path,
        public string $systemUser,
        public string $branch,
        public string $codebaseGroup,
        public array $expectedHttpStatuses,
        public bool $enabled,
        public ?string $backupLogPrefix = null,
        public int $backupMaximumAgeHours = 36,
    ) {
        if (! preg_match('/^[a-z0-9][a-z0-9-]*$/', $this->id)) {
            throw new InvalidArgumentException('Application IDs may contain only lowercase letters, numbers, and hyphens.');
        }

        if ($this->name === '' || $this->branch === '' || $this->codebaseGroup === '') {
            throw new InvalidArgumentException('Application name, branch, and codebase group are required.');
        }

        if (! preg_match('/^[a-z_][a-z0-9_-]*$/', $this->systemUser)) {
            throw new InvalidArgumentException('Application system users must be valid POSIX usernames.');
        }

        if (! str_starts_with($this->path, '/') || preg_match('/[\x00-\x1F\x7F]/', $this->path)) {
            throw new InvalidArgumentException('Application paths must be absolute POSIX paths without control characters.');
        }

        $scheme = parse_url($this->url, PHP_URL_SCHEME);

        if (! filter_var($this->url, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Application URLs must be valid HTTP or HTTPS URLs.');
        }

        if ($this->expectedHttpStatuses === []) {
            throw new InvalidArgumentException('At least one expected HTTP status is required.');
        }

        foreach ($this->expectedHttpStatuses as $status) {
            if (! is_int($status) || $status < 100 || $status > 599) {
                throw new InvalidArgumentException('Expected HTTP statuses must be integers between 100 and 599.');
            }
        }

        if ($this->backupLogPrefix !== null && ! preg_match('/^[a-z0-9][a-z0-9-]*$/', $this->backupLogPrefix)) {
            throw new InvalidArgumentException('Backup log prefixes may contain only lowercase letters, numbers, and hyphens.');
        }

        if ($this->backupMaximumAgeHours < 1) {
            throw new InvalidArgumentException('Backup maximum age must be at least one hour.');
        }
    }

    /** @param array<string, mixed> $configuration */
    public static function fromArray(array $configuration): self
    {
        $required = ['id', 'name', 'url', 'path', 'system_user', 'branch', 'codebase_group', 'enabled'];

        foreach ($required as $key) {
            if (! array_key_exists($key, $configuration)) {
                throw new InvalidArgumentException("Application configuration is missing [{$key}].");
            }
        }

        $statuses = $configuration['expected_http_statuses'] ?? [200, 302];

        if (! is_array($statuses)) {
            throw new InvalidArgumentException('Expected HTTP statuses must be an array.');
        }

        return new self(
            id: (string) $configuration['id'],
            name: (string) $configuration['name'],
            url: (string) $configuration['url'],
            path: rtrim((string) $configuration['path'], '/'),
            systemUser: (string) $configuration['system_user'],
            branch: (string) $configuration['branch'],
            codebaseGroup: (string) $configuration['codebase_group'],
            expectedHttpStatuses: array_values($statuses),
            enabled: (bool) $configuration['enabled'],
            backupLogPrefix: isset($configuration['backup_log_prefix']) ? (string) $configuration['backup_log_prefix'] : null,
            backupMaximumAgeHours: (int) ($configuration['backup_maximum_age_hours'] ?? 36),
        );
    }
}
