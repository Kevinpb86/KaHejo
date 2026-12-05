<?php

/**
 * Vercel Serverless Entrypoint for Laravel 11
 */

// 1. Ensure required writable directories exist in Vercel's ephemeral /tmp
$tmpStorage = '/tmp/storage';
$requiredDirs = [
    $tmpStorage . '/framework/views',
    $tmpStorage . '/framework/cache/data',
    $tmpStorage . '/framework/sessions',
    $tmpStorage . '/logs',
    $tmpStorage . '/app/public',
    '/tmp/bootstrap/cache',
];

foreach ($requiredDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// 2. Set environment overrides for serverless writable paths
putenv('APP_STORAGE=' . $tmpStorage);
putenv('VIEW_COMPILED_PATH=' . $tmpStorage . '/framework/views');
putenv('APP_CONFIG_CACHE=/tmp/config.php');
putenv('APP_EVENTS_CACHE=/tmp/events.php');
putenv('APP_PACKAGES_CACHE=/tmp/packages.php');
putenv('APP_ROUTES_CACHE=/tmp/routes.php');
putenv('APP_SERVICES_CACHE=/tmp/services.php');

$_ENV['APP_STORAGE'] = $tmpStorage;
$_ENV['VIEW_COMPILED_PATH'] = $tmpStorage . '/framework/views';
$_ENV['APP_CONFIG_CACHE'] = '/tmp/config.php';
$_ENV['APP_EVENTS_CACHE'] = '/tmp/events.php';
$_ENV['APP_PACKAGES_CACHE'] = '/tmp/packages.php';
$_ENV['APP_ROUTES_CACHE'] = '/tmp/routes.php';
$_ENV['APP_SERVICES_CACHE'] = '/tmp/services.php';

// 3. If using SQLite, copy local sqlite database to /tmp if present
$localDb = __DIR__ . '/../database/database.sqlite';
$tmpDb = '/tmp/database.sqlite';

if (getenv('DB_CONNECTION') === 'sqlite' || !getenv('DB_CONNECTION')) {
    if (file_exists($localDb) && !file_exists($tmpDb)) {
        copy($localDb, $tmpDb);
    } elseif (!file_exists($tmpDb)) {
        touch($tmpDb);
    }
    putenv('DB_DATABASE=' . $tmpDb);
    $_ENV['DB_DATABASE'] = $tmpDb;
}

// Use Neon-managed Postgres variables cleanly when present on Vercel
$pgHost = $_ENV['PGHOST_UNPOOLED'] ?? $_SERVER['PGHOST_UNPOOLED'] ?? getenv('PGHOST_UNPOOLED') ?: ($_ENV['PGHOST'] ?? $_SERVER['PGHOST'] ?? getenv('PGHOST') ?: ($_ENV['POSTGRES_HOST'] ?? $_SERVER['POSTGRES_HOST'] ?? getenv('POSTGRES_HOST')));
if ($pgHost) {
    $pgHost = preg_replace('/-pooler\./', '.', $pgHost);
    $dbName = $_ENV['PGDATABASE'] ?? $_SERVER['PGDATABASE'] ?? getenv('PGDATABASE') ?: ($_ENV['POSTGRES_DATABASE'] ?? $_SERVER['POSTGRES_DATABASE'] ?? getenv('POSTGRES_DATABASE'));
    $dbUser = $_ENV['PGUSER'] ?? $_SERVER['PGUSER'] ?? getenv('PGUSER') ?: ($_ENV['POSTGRES_USER'] ?? $_SERVER['POSTGRES_USER'] ?? getenv('POSTGRES_USER'));
    $dbPass = $_ENV['PGPASSWORD'] ?? $_SERVER['PGPASSWORD'] ?? getenv('PGPASSWORD') ?: ($_ENV['POSTGRES_PASSWORD'] ?? $_SERVER['POSTGRES_PASSWORD'] ?? getenv('POSTGRES_PASSWORD'));
    $endpointId = explode('.', $pgHost)[0];
    $pgVars = [
        'DB_CONNECTION' => 'pgsql',
        'DB_HOST' => $pgHost,
        'DB_PORT' => '5432',
        'DB_DATABASE' => $dbName,
        'DB_USERNAME' => $dbUser,
        'DB_PASSWORD' => $dbPass,
        'DB_SSLMODE' => 'require',
        'PGOPTIONS' => 'endpoint=' . $endpointId,
    ];
    foreach ($pgVars as $k => $v) {
        if ($v !== false && $v !== null && $v !== '') {
            putenv("$k=$v");
            $_ENV[$k] = $v;
            $_SERVER[$k] = $v;
        }
    }
}

// Dynamically match the active HTTPS host (supports both kahejo.vercel.app and www.kahejo.com)
if (!empty($_SERVER['HTTP_HOST'])) {
    $dynamicUrl = 'https://' . $_SERVER['HTTP_HOST'];
    putenv("APP_URL=$dynamicUrl");
    putenv("ASSET_URL=$dynamicUrl");
    $_ENV['APP_URL'] = $dynamicUrl;
    $_ENV['ASSET_URL'] = $dynamicUrl;
    $_SERVER['APP_URL'] = $dynamicUrl;
    $_SERVER['ASSET_URL'] = $dynamicUrl;
}

// 4. Forward execution to standard Laravel public/index.php
require __DIR__ . '/../public/index.php';
