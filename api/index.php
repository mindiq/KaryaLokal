<?php

// 1. Siapkan direktori sementara di /tmp karena filesystem Vercel bersifat read-only
$tmpStorage = '/tmp/storage';
foreach ([
    $tmpStorage . '/app/public',
    $tmpStorage . '/framework/cache/data',
    $tmpStorage . '/framework/sessions',
    $tmpStorage . '/framework/testing',
    $tmpStorage . '/framework/views',
    $tmpStorage . '/logs',
] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

// 2. Arahkan seluruh cache manifest Laravel ke /tmp agar tidak memakai cache Windows
$cacheVars = [
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
    'APP_CONFIG_CACHE'   => '/tmp/config.php',
    'APP_ROUTES_CACHE'   => '/tmp/routes.php',
    'APP_EVENTS_CACHE'   => '/tmp/events.php',
];

if (getenv('VERCEL') !== false) {
    // Keep sessions independent of a database table and send errors to Vercel logs by default.
    $sessionDriver = $_ENV['SESSION_DRIVER'] ?? $_SERVER['SESSION_DRIVER'] ?? getenv('SESSION_DRIVER');
    if ($sessionDriver === false || $sessionDriver === '') {
        $cacheVars['SESSION_DRIVER'] = 'cookie';
    }

    $logChannel = $_ENV['LOG_CHANNEL'] ?? $_SERVER['LOG_CHANNEL'] ?? getenv('LOG_CHANNEL');
    if ($logChannel === false || $logChannel === '') {
        $cacheVars['LOG_CHANNEL'] = 'stderr';
    }
}

// 3. Resolusi otomatis path sertifikat SSL Aiven (/var/task/user/config/aiven-ca.pem)
$caPath = realpath(__DIR__ . '/../config/aiven-ca.pem');
if ($caPath) {
    $cacheVars['MYSQL_ATTR_SSL_CA'] = $caPath;
}

foreach ($cacheVars as $key => $value) {
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
    putenv("{$key}={$value}");
}

define('LARAVEL_START', microtime(true));

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->useStoragePath($tmpStorage);

$app->handleRequest(Illuminate\Http\Request::capture());