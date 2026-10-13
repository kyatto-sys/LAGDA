<?php

// ============================================================
// PUBLIC/INDEX.PHP — the "front door" of the entire website.
// It is the first to receive every request (coming from the web server
// such as Apache/XAMPP). Its job: to open the Laravel
// application and hand the request over so the routes can process it.
// (It does not need to be changed — it is standard.)
// ============================================================

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// The app base directory. On local dev the whole Laravel app sits next to
// public/ (so the base is ../), but on Hostinger only this "front door"
// lives in public_html/ and the real app is deployed one folder up, in
// ../laravel-app/. Pick whichever actually exists so a partially deployed
// site still boots instead of dying with "Failed opening required
// vendor/autoload.php" (that is exactly what took the site down before).
$appBase = __DIR__.'/../';
if (is_dir(__DIR__.'/../laravel-app')) {
    $appBase = __DIR__.'/../laravel-app/';
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $appBase.'storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $appBase.'vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $appBase.'bootstrap/app.php';

$app->handleRequest(Request::capture());
