<?php

namespace App\Services;

use DateTimeImmutable;

class TakeoverWorkspaceService
{
    /** @return array<string, mixed> */
    public function configuration(): array
    {
        $root = (string) config('takeover.storage.local_root');

        return [
            'destination' => $root,
            'destination_available' => $root !== '' && is_dir($root),
            'destination_writable' => $root !== '' && is_dir($root) && is_writable($root),
            'gates' => [
                [
                    'key' => 'TAKEOVER_ENABLED',
                    'label' => 'Takeover workflow',
                    'enabled' => (bool) config('takeover.enabled'),
                    'purpose' => 'Allows the fixed read-only inventory workflow.',
                ],
                [
                    'key' => 'TAKEOVER_ALLOW_SECRET_EXPORT',
                    'label' => 'Secret and root export',
                    'enabled' => (bool) config('takeover.allow_secret_export'),
                    'purpose' => 'Required only while exporting protected configuration.',
                ],
                [
                    'key' => 'TAKEOVER_ALLOW_DATABASE_BACKUP',
                    'label' => 'Database backup',
                    'enabled' => (bool) config('takeover.allow_database_backup'),
                    'purpose' => 'Operator authorization for fresh database backups.',
                ],
                [
                    'key' => 'TAKEOVER_ALLOW_FILE_BACKUP',
                    'label' => 'File backup',
                    'enabled' => (bool) config('takeover.allow_file_backup'),
                    'purpose' => 'Operator authorization for persistent-file transfers.',
                ],
            ],
        ];
    }

    /** @return array<string, int|string|null|bool> */
    public function artifacts(): array
    {
        $root = (string) config('takeover.storage.local_root');

        if ($root === '' || ! is_dir($root)) {
            return [
                'available' => false,
                'applications' => 0,
                'environments' => 0,
                'fresh_databases' => 0,
                'git_bundles' => 0,
                'storage_trees' => 0,
                'readable_server_archives' => 0,
                'root_server_archives' => 0,
                'forge_manual_present' => false,
                'latest_change' => null,
            ];
        }

        $applicationDirectories = $this->directories($root.DIRECTORY_SEPARATOR.'applications'.DIRECTORY_SEPARATOR.'*');
        $trackedFiles = array_merge(
            $this->files($root.DIRECTORY_SEPARATOR.'applications'.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'environment'.DIRECTORY_SEPARATOR.'.env.production'),
            $this->files($root.DIRECTORY_SEPARATOR.'applications'.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'fresh'.DIRECTORY_SEPARATOR.'*.sql'),
            $this->files($root.DIRECTORY_SEPARATOR.'applications'.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'repository'.DIRECTORY_SEPARATOR.'*.bundle'),
            $this->files($root.DIRECTORY_SEPARATOR.'server-config'.DIRECTORY_SEPARATOR.'*.tar.gz'),
            $this->files($root.DIRECTORY_SEPARATOR.'forge-export'.DIRECTORY_SEPARATOR.'manual'.DIRECTORY_SEPARATOR.'README-MANUAL-FORGE-EXPORT.md'),
        );
        $latestTimestamp = collect($trackedFiles)
            ->map(fn (string $path): int|false => filemtime($path))
            ->filter(fn (int|false $timestamp): bool => $timestamp !== false)
            ->max();

        return [
            'available' => true,
            'applications' => count($applicationDirectories),
            'environments' => count($this->files($root.DIRECTORY_SEPARATOR.'applications'.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'environment'.DIRECTORY_SEPARATOR.'.env.production')),
            'fresh_databases' => count($this->files($root.DIRECTORY_SEPARATOR.'applications'.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'fresh'.DIRECTORY_SEPARATOR.'*.sql')),
            'git_bundles' => count($this->files($root.DIRECTORY_SEPARATOR.'applications'.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'repository'.DIRECTORY_SEPARATOR.'*.bundle')),
            'storage_trees' => count($this->directories($root.DIRECTORY_SEPARATOR.'applications'.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'storage')),
            'readable_server_archives' => count($this->files($root.DIRECTORY_SEPARATOR.'server-config'.DIRECTORY_SEPARATOR.'*-readable-server-config.tar.gz')),
            'root_server_archives' => count($this->files($root.DIRECTORY_SEPARATOR.'server-config'.DIRECTORY_SEPARATOR.'*-root-server-config.tar.gz')),
            'forge_manual_present' => is_file($root.DIRECTORY_SEPARATOR.'forge-export'.DIRECTORY_SEPARATOR.'manual'.DIRECTORY_SEPARATOR.'README-MANUAL-FORGE-EXPORT.md'),
            'latest_change' => $latestTimestamp
                ? (new DateTimeImmutable)->setTimestamp((int) $latestTimestamp)->format('Y-m-d H:i:s')
                : null,
        ];
    }

    /** @return list<string> */
    private function files(string $pattern): array
    {
        return array_values(array_filter(glob($pattern, GLOB_NOSORT) ?: [], 'is_file'));
    }

    /** @return list<string> */
    private function directories(string $pattern): array
    {
        return array_values(array_filter(glob($pattern, GLOB_NOSORT) ?: [], 'is_dir'));
    }
}
