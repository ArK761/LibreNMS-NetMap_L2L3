<?php

/*
 * NetMapL2L3 configuration.
 *
 * The plugin only READS from the LibreNMS database.
 * Everything it writes (manual nodes/links, layouts, settings) goes to its own database
 * (default: netmap_l2l3). By default the same MariaDB server and credentials as LibreNMS are used.
 * Any value can be overridden in /opt/librenms/.env with NETMAP_DB_* variables.
 */
return [
    'connection' => [
        'host' => env('NETMAP_DB_HOST', env('DB_HOST', 'localhost')),
        'port' => env('NETMAP_DB_PORT', env('DB_PORT', '3306')),
        'database' => env('NETMAP_DB_DATABASE', 'netmap_l2l3'),
        'username' => env('NETMAP_DB_USERNAME', env('DB_USERNAME', 'librenms')),
        'password' => env('NETMAP_DB_PASSWORD', env('DB_PASSWORD', '')),
        'unix_socket' => env('NETMAP_DB_SOCKET', env('DB_SOCKET', '')),
    ],
];
