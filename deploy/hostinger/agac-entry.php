<?php

declare(strict_types=1);

ini_set('display_errors', '0');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow, noarchive');
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($host === 'www.agactelecare.com' && ($_SERVER['HTTPS'] ?? '') === 'on') {
    header('Location: https://agactelecare.com/', true, 308);
    exit;
}
if ($host !== 'agactelecare.com' || ($_SERVER['HTTPS'] ?? '') !== 'on') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
$state = $root.'/.agac-free-443792ed30a253556a05ca2940e7f90c1e7b5471/backend';
$base = $root.'/.agac-single-434c35a53b8daa7dfebf49a0af060a4fb60c5281/backend';
header('X-Agac-Release: 434c35a53b8daa7dfebf49a0af060a4fb60c5281');
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (preg_match('~\A/(?:css/[a-z0-9-]+\.css|js/[a-z0-9-]+\.js|favicon\.ico)\z~', $path)) {
    $file = $base.'/public'.$path;
    if (! is_file($file)) {
        http_response_code(404);
        exit;
    }
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: '.(str_ends_with($path, '.css') ? 'text/css; charset=utf-8' : (str_ends_with($path, '.js') ? 'text/javascript; charset=utf-8' : 'image/x-icon')));
    readfile($file);
    exit;
}
if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) && ! isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $_SERVER['HTTP_AUTHORIZATION'] = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
}
define('LARAVEL_START', microtime(true));
if (is_file($maintenance = $state.'/storage/framework/maintenance.php')) {
    require $maintenance;
}
require $base.'/vendor/autoload.php';
$app = require $base.'/bootstrap/app.php';
$app->useEnvironmentPath($state);
$app->useStoragePath($state.'/storage');
$app->afterBootstrapping(\Illuminate\Foundation\Bootstrap\LoadConfiguration::class, static function ($app) use ($state): void {
    // Preserve the working database profile from the private Hostinger release.
    // This file contains no credentials; they stay under the site's private directory.
    $prior = require $state.'/bootstrap/cache/config.php';
    $active = $app['config'];
    $mysql = $prior['database']['connections']['mysql'] ?? null;
    if (is_array($mysql) && ($mysql['database'] ?? null) === $active->get('pilot.owner_database') && empty($mysql['url'])) {
        $active->set('database.connections.mysql', $mysql);
    }
});
$app->handleRequest(Illuminate\Http\Request::capture());
