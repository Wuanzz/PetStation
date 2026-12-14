<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Vercel deployments are immutable. Every framework-generated file belongs in /tmp.
$paths = [
    'LARAVEL_STORAGE_PATH' => '/tmp/petstation-storage',
    'VIEW_COMPILED_PATH' => '/tmp/petstation-storage/framework/views',
    'APP_CONFIG_CACHE' => '/tmp/petstation-config.php',
    'APP_ROUTES_CACHE' => '/tmp/petstation-routes.php',
    'APP_SERVICES_CACHE' => '/tmp/petstation-services.php',
    'APP_PACKAGES_CACHE' => '/tmp/petstation-packages.php',
    'APP_EVENTS_CACHE' => '/tmp/petstation-events.php',
];
foreach ($paths as $key => $value) {
    putenv("$key=$value");
    $_ENV[$key] = $_SERVER[$key] = $value;
}
// TiDB public endpoints require verified TLS. Do not silently downgrade on a missing CA.
$ca = getenv('MYSQL_ATTR_SSL_CA') ?: '/etc/pki/tls/certs/ca-bundle.crt';
if (! is_readable($ca)) {
    throw new RuntimeException('MYSQL_ATTR_SSL_CA must point to a readable trusted CA bundle.');
}
putenv("MYSQL_ATTR_SSL_CA=$ca");
$_ENV['MYSQL_ATTR_SSL_CA'] = $_SERVER['MYSQL_ATTR_SSL_CA'] = $ca;
putenv('MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true');
$_ENV['MYSQL_ATTR_SSL_VERIFY_SERVER_CERT'] = $_SERVER['MYSQL_ATTR_SSL_VERIFY_SERVER_CERT'] = 'true';

foreach (['app/private', 'app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
    $path = $paths['LARAVEL_STORAGE_PATH'].'/'.$directory;
    if (! is_dir($path) && ! mkdir($path, 0755, true) && ! is_dir($path)) {
        throw new RuntimeException('Cannot create temporary application storage.');
    }
}

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->useStoragePath($paths['LARAVEL_STORAGE_PATH']);
$request = Request::capture();
// This entrypoint is reachable only through Vercel. Trust its immediate proxy for HTTPS.
// Do not trust the forwarded host: Laravel must keep the hostname Vercel supplied.
$proxy = $request->server('REMOTE_ADDR');
if (is_string($proxy) && $proxy !== '') {
    Request::setTrustedProxies([$proxy], Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT);
}
$app->handleRequest($request);
