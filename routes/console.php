<?php

// ============================================================
// CONSOLE ROUTES — for custom ARTISAN COMMANDS.
// (The commands we create, e.g., admin:create, are in
// app/Console/Commands/ — Laravel picks them up automatically.)
// ============================================================

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
