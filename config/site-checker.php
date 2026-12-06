<?php

return [
    /*
    | Remote checks are always allowed in local/testing environments. In any
    | other environment this flag must be explicitly enabled.
    */
    'enabled' => (bool) env('CHECKER_ENABLED', false),

    'ssh' => [
        'host' => env('CHECKER_SSH_HOST'),
        'port' => (int) env('CHECKER_SSH_PORT', 22),
        'user' => env('CHECKER_SSH_USER', 'forge'),
        'private_key_path' => env('CHECKER_SSH_PRIVATE_KEY_PATH'),
        'timeout' => (int) env('CHECKER_TIMEOUT', 30),
    ],

    'remote' => [
        'php' => env('CHECKER_REMOTE_PHP', '/usr/bin/php8.2'),
        'composer' => env('CHECKER_REMOTE_COMPOSER', '/usr/local/bin/composer'),
    ],

    'output_limit_bytes' => (int) env('CHECKER_OUTPUT_LIMIT_BYTES', 65536),
    'response_time_regression_percent' => (int) env('CHECKER_RESPONSE_REGRESSION_PERCENT', 25),
    'response_time_regression_minimum_ms' => (int) env('CHECKER_RESPONSE_REGRESSION_MINIMUM_MS', 200),

    'server' => [
        'id' => env('CHECKER_SERVER_ID', 'whitehart-systems'),
        'name' => env('CHECKER_SERVER_NAME', 'Whitehart Systems'),
    ],

    /*
    | These project-specific entries use the Forge application roots verified
    | in the original manual SSH checks. A path may be a normal directory or
    | a zero-downtime deployment symlink.
    */
    'applications' => [
        [
            'id' => 'campus-africa-live',
            'name' => 'Campus Africa live',
            'url' => 'https://apply.campusafrica.co.za',
            'path' => '/home/campusafrica/apply.campusafrica.co.za/current',
            'system_user' => 'campusafrica',
            'branch' => 'master',
            'codebase_group' => 'campus-africa',
            'expected_http_statuses' => [200, 302],
            'enabled' => true,
            'backup_log_prefix' => 'campus-africa-live',
            'backup_maximum_age_hours' => 36,
        ],
        [
            'id' => 'campus-africa-staging',
            'name' => 'Campus Africa staging',
            'url' => 'https://campusafrica.inspireonline.co.za',
            'path' => '/home/campus_africa/campusafrica.inspireonline.co.za/current',
            'system_user' => 'campus_africa',
            'branch' => 'staging',
            'codebase_group' => 'campus-africa',
            'expected_http_statuses' => [200, 302],
            'enabled' => true,
        ],
        [
            'id' => 'canopy-tours-live',
            'name' => 'Canopy Tours live',
            'url' => 'https://booking.canopytour.co.za',
            'path' => '/home/canopy_tours_live/booking.canopytour.co.za/current',
            'system_user' => 'canopy_tours_live',
            'branch' => 'main',
            'codebase_group' => 'canopy-tours',
            'expected_http_statuses' => [200, 302],
            'enabled' => true,
            'backup_log_prefix' => 'canopy-tours-live',
            'backup_maximum_age_hours' => 36,
        ],
        [
            'id' => 'canopy-tours-staging',
            'name' => 'Canopy Tours staging',
            'url' => 'https://canopy-tours.inspireonline.co.za',
            'path' => '/home/staging/canopy-tours.inspireonline.co.za/current',
            'system_user' => 'staging',
            'branch' => 'staging',
            'codebase_group' => 'canopy-tours',
            'expected_http_statuses' => [200, 302],
            'enabled' => true,
        ],
        [
            'id' => 'adventure-safety',
            'name' => 'Adventure Safety',
            'url' => 'https://adventuresafety.chimpandzee.co.za',
            'path' => '/home/adventure_safety/adventuresafety.chimpandzee.co.za/current',
            'system_user' => 'adventure_safety',
            'branch' => 'main',
            'codebase_group' => 'adventure-safety',
            'expected_http_statuses' => [200, 302],
            'enabled' => true,
        ],
        [
            'id' => 'chimp-safety-app',
            'name' => 'Chimp Safety App',
            'url' => 'https://chimp-safety-app.whitehart.dev',
            'path' => '/home/staging/chimp-safety-app.whitehart.dev/current',
            'system_user' => 'staging',
            'branch' => 'main',
            'codebase_group' => 'chimp-safety',
            'expected_http_statuses' => [200, 302],
            'enabled' => true,
        ],
    ],
];
