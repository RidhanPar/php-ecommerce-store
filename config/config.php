<?php

/**
 * Central configuration.
 *
 * This file returns a plain PHP array. Returning a value from a required file
 * is a common PHP pattern: the code that includes this file receives the array
 * as the return value of `require`.
 *
 * Credentials are read from environment variables when they exist and fall back
 * to sensible defaults for local development. getenv() reads an environment
 * variable; the `?:` operator supplies the default when getenv() returns false.
 * Keeping secrets in the environment rather than in code is standard practice,
 * so this file is safe to commit.
 */

return [
    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => getenv('DB_PORT') ?: '3306',
        'name'    => getenv('DB_NAME') ?: 'shop',
        'user'    => getenv('DB_USER') ?: 'shop',
        'pass'    => getenv('DB_PASS') ?: 'shop',
        'charset' => 'utf8mb4',
    ],

    // Base path the app is served from. Empty string means the site root.
    // If you host the app under a subfolder, set this to that subfolder.
    'base_path' => getenv('BASE_PATH') ?: '',
];
