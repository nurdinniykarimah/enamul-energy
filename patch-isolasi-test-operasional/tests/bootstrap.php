<?php

/*
 * Keep PHPUnit completely isolated from the application's local MariaDB config.
 * This runs before Laravel boots and before RefreshDatabase can touch any DB.
 */
$testEnvironment = [
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
    'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'array',
];

foreach ($testEnvironment as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

// A cached local config may still contain DB_CONNECTION=mariadb. It is a
// generated cache file, so remove only that file before Laravel loads config.
$configCache = dirname(__DIR__).'/bootstrap/cache/config.php';
if (is_file($configCache) && ! @unlink($configCache)) {
    throw new RuntimeException(
        'Tidak dapat membersihkan bootstrap/cache/config.php. Hapus cache konfigurasi dengan php artisan optimize:clear, lalu jalankan test lagi.'
    );
}

require dirname(__DIR__).'/vendor/autoload.php';
