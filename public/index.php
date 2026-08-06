<?php

// ============================================================
// PUBLIC/INDEX.PHP — ang "pintuan" ng buong website.
// Ito ang unang tumatanggap ng bawat request (galing sa web server
// tulad ng Apache/XAMPP). Ang gawain nito: buksan ang Laravel
// application at iabot ang request para ma-proseso ng mga routes.
// (Hindi ito kailangang baguhin — standard ito.)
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
