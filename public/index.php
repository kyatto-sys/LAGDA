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

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
