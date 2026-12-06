<?php

use App\Services\TakeoverWorkspaceService;

test('takeover artifact summary distinguishes real backup artifacts from empty folders', function () {
    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'takeover-workspace-'.bin2hex(random_bytes(4));
    $paths = [
        'applications/site-one/environment',
        'applications/site-one/database/fresh',
        'applications/site-one/repository',
        'applications/site-one/storage',
        'server-config',
        'forge-export/manual',
    ];

    foreach ($paths as $path) {
        mkdir($root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path), 0777, true);
    }

    file_put_contents($root.'/applications/site-one/environment/.env.production', 'APP_ENV=production');
    file_put_contents($root.'/applications/site-one/database/fresh/backup.sql', '-- dump');
    file_put_contents($root.'/applications/site-one/repository/site.bundle', 'bundle');
    file_put_contents($root.'/server-config/20260101-readable-server-config.tar.gz', 'archive');
    file_put_contents($root.'/server-config/20260101-root-server-config.tar.gz', 'archive');
    file_put_contents($root.'/forge-export/manual/README-MANUAL-FORGE-EXPORT.md', 'guide');
    config()->set('takeover.storage.local_root', $root);

    try {
        $summary = app(TakeoverWorkspaceService::class)->artifacts();

        expect($summary)
            ->available->toBeTrue()
            ->applications->toBe(1)
            ->environments->toBe(1)
            ->fresh_databases->toBe(1)
            ->git_bundles->toBe(1)
            ->storage_trees->toBe(1)
            ->readable_server_archives->toBe(1)
            ->root_server_archives->toBe(1)
            ->forge_manual_present->toBeTrue();
    } finally {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($root);
    }
});

test('takeover workspace reports unavailable destination without treating placeholders as backups', function () {
    config()->set('takeover.storage.local_root', 'Z:/definitely-not-connected');

    expect(app(TakeoverWorkspaceService::class)->artifacts())
        ->available->toBeFalse()
        ->applications->toBe(0)
        ->forge_manual_present->toBeFalse();
});
