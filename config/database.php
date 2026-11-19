<?php

$databaseUrl = env('DATABASE_URL');

return [
    'default' => env('DB_CONNECTION', 'pgsql'),
    'connections' => [
        'pgsql' => [
            'driver' => 'pgsql',
            'url' => $databaseUrl,
            'host' => $databaseUrl ? null : env('DB_HOST', '127.0.0.1'),
            'port' => $databaseUrl ? null : env('DB_PORT', '5432'),
            'database' => $databaseUrl ? null : env('DB_DATABASE', 'flight_monitor'),
            'username' => $databaseUrl ? null : env('DB_USERNAME', 'flight_monitor'),
            'password' => $databaseUrl ? null : env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'schema' => 'public',
            'sslmode' => env('DB_SSLMODE', $databaseUrl ? 'require' : 'prefer'),
        ],
    ],
    'migrations' => 'migrations',
    'redis' => [],
];
