<?php

return [
    /*
    | Takeover operations are separate from ordinary health snapshots. Keep
    | them disabled until the operator intentionally enables this workflow.
    */
    'enabled' => (bool) env('TAKEOVER_ENABLED', false),

    'queue' => env('TAKEOVER_QUEUE', 'takeover'),

    /*
    | Inventory is read-only. Secret export, database dumps and file transfer
    | will require their own explicit gates when those phases are implemented.
    */
    'allow_secret_export' => (bool) env('TAKEOVER_ALLOW_SECRET_EXPORT', false),
    'allow_database_backup' => (bool) env('TAKEOVER_ALLOW_DATABASE_BACKUP', false),
    'allow_file_backup' => (bool) env('TAKEOVER_ALLOW_FILE_BACKUP', false),

    'storage' => [
        'disk' => env('TAKEOVER_STORAGE_DISK', 'takeover_local'),
        'local_root' => env('TAKEOVER_LOCAL_ROOT'),
    ],

    'root_export' => [
        'ssh_binary' => env('TAKEOVER_SSH_BINARY', 'ssh'),
        'timeout' => (int) env('TAKEOVER_ROOT_EXPORT_TIMEOUT', 600),
    ],

    /* Displayed in the guided UI. These commands are never executed by HTTP. */
    'operator_commands' => [
        'critical' => 'powershell -ExecutionPolicy Bypass -File .\\temp\\takeover\\run-external-drive-backup.ps1 -Phase Critical',
        'database' => 'powershell -ExecutionPolicy Bypass -File .\\temp\\takeover\\run-database-backup.ps1',
        'files' => 'powershell -ExecutionPolicy Bypass -File .\\temp\\takeover\\run-external-drive-backup.ps1 -Phase Files',
        'readable_server' => 'powershell -ExecutionPolicy Bypass -File .\\temp\\takeover\\run-server-config-backup.ps1',
        'root_server' => 'php artisan takeover:export-root-config',
    ],

    /* Optional Forge API export. Never store this token in the database. */
    'forge' => [
        'server_id' => env('TAKEOVER_FORGE_SERVER_ID'),
        'api_token' => env('TAKEOVER_FORGE_API_TOKEN'),
    ],
];
