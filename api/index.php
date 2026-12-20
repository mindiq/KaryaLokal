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
    $cacheVars['APP_ENV'] = 'production';
    $cacheVars['APP_DEBUG'] = 'false';

    $getEnvironmentValue = static function (array $names) {
        foreach ($names as $name) {
            $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);
            if ($value !== false && $value !== null && $value !== '') {
                return $value;
            }
        }

        return null;
    };

    $databaseAliases = [
        'DB_HOST' => ['DB_HOST', 'MYSQLHOST', 'MYSQL_HOST', 'AIVEN_HOST'],
        'DB_PORT' => ['DB_PORT', 'MYSQLPORT', 'MYSQL_PORT', 'AIVEN_PORT'],
        'DB_DATABASE' => ['DB_DATABASE', 'MYSQLDATABASE', 'MYSQL_DATABASE', 'AIVEN_DATABASE'],
        'DB_USERNAME' => ['DB_USERNAME', 'MYSQLUSER', 'MYSQL_USERNAME', 'AIVEN_USERNAME'],
        'DB_PASSWORD' => ['DB_PASSWORD', 'MYSQLPASSWORD', 'MYSQL_PASSWORD', 'AIVEN_PASSWORD'],
        'DB_URL' => ['DB_URL', 'MYSQL_URL', 'DATABASE_URL', 'AIVEN_DATABASE_URL'],
    ];

    foreach ($databaseAliases as $target => $names) {
        $value = $getEnvironmentValue($names);
        if ($value !== null) {
            $cacheVars[$target] = $value;
        }
    }

    if ($getEnvironmentValue(['DB_CONNECTION']) === null) {
        $cacheVars['DB_CONNECTION'] = 'mysql';
    }

    // Cookie sessions survive across serverless requests and do not depend on
    // ephemeral /tmp storage or a sessions table.
    $cacheVars['SESSION_DRIVER'] = 'cookie';

    $logChannel = $getEnvironmentValue(['LOG_CHANNEL']);
    if ($logChannel === null || $logChannel === '') {
        $cacheVars['LOG_CHANNEL'] = 'stderr';
    }

    $cacheVars['SESSION_SECURE_COOKIE'] = 'true';
    $cacheVars['SESSION_HTTP_ONLY'] = 'true';
    $cacheVars['SESSION_SAME_SITE'] = 'lax';
    $cacheVars['SESSION_DOMAIN'] = '';

    $vercelUrl = $getEnvironmentValue([
        'VERCEL_PROJECT_PRODUCTION_URL',
        'VERCEL_URL',
        'APP_URL',
    ]);

    if ($vercelUrl !== null) {
        $cacheVars['APP_URL'] = str_starts_with($vercelUrl, 'http')
            ? rtrim($vercelUrl, '/')
            : 'https://' . rtrim($vercelUrl, '/');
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