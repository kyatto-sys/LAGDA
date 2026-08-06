<?php

// ============================================================
// CONSOLE ROUTES — para sa mga custom ARTISAN COMMANDS.
// (Ang mga command na ginagawa natin, hal. admin:create, ay nasa
// app/Console/Commands/ — awtomatiko itong nakikita ni Laravel.)
// ============================================================

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
