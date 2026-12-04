<?php

declare(strict_types=1);

use Illuminate\Support\Env;

require __DIR__ . '/../vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| Strict Test Environment & Database Isolation Bootstrap
|--------------------------------------------------------------------------
|
| 1. Disable PutenvAdapter so putenv() calls inside tests cannot override
|    Laravel's env() resolution.
| 2. Isolate APP_CONFIG_CACHE / APP_ROUTES_CACHE / APP_EVENTS_CACHE so a
|    cached production/local bootstrap/cache/config.php is never loaded.
| 3. Force $_SERVER and $_ENV to target only the isolated MySQL test
|    database (energy_tracker_test) on loopback (127.0.0.1).
| 4. Refuse to bootstrap if DB_DATABASE or DB_HOST points to a primary
|    or production target.
|
*/

Env::disablePutenv();

$forcedTestEnv = [
    'APP_ENV'          => 'testing',
    'APP_CONFIG_CACHE' => 'bootstrap/cache/config.testing.php',
    'APP_ROUTES_CACHE' => 'bootstrap/cache/routes-v7.testing.php',
    'APP_EVENTS_CACHE' => 'bootstrap/cache/events.testing.php',
    'DB_CONNECTION'    => 'mysql',
    'DB_HOST'          => '127.0.0.1',
    'DB_PORT'          => '3306',
    'DB_DATABASE'      => 'energy_tracker_test',
    'DB_URL'           => '',
];

foreach ($forcedTestEnv as $key => $value) {
    $_SERVER[$key] = $value;
    $_ENV[$key] = $value;
}

$activeDb = strtolower(trim((string) ($_SERVER['DB_DATABASE'] ?? $_ENV['DB_DATABASE'] ?? '')));
$activeHost = strtolower(trim((string) ($_SERVER['DB_HOST'] ?? $_ENV['DB_HOST'] ?? '')));

if ($activeDb !== 'energy_tracker_test') {
    throw new RuntimeException(
        sprintf('FATAL TEST GUARD: PHPUnit bootstrap requires DB_DATABASE=[energy_tracker_test], got [%s].', $activeDb)
    );
}

if (! in_array($activeHost, ['127.0.0.1', 'localhost', '::1'], true)) {
    throw new RuntimeException(
        sprintf('FATAL TEST GUARD: PHPUnit bootstrap requires a loopback DB_HOST, got [%s].', $activeHost)
    );
}
