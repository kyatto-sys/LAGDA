<?php

// ============================================================
// CONSOLE ROUTES — for custom ARTISAN COMMANDS.
// (The commands we create, e.g., admin:create, are in
// app/Console/Commands/ — Laravel picks them up automatically.)
// ============================================================

use App\Console\Commands\CleanupOldFrames;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule: daily sticker-expiry reminders (8am) — 15-day countdown, one mail
// per student, until the sticker is renewed.
Schedule::command('sticker:remind')->dailyAt('08:00');

// Schedule: cleanup old captured frames (30-day retention) — explicit FORCE is
// required before any file or row is removed, so a typo in the command line
// cannot silently erase evidence.
Schedule::command('cleanup:frames --force --days=30')->dailyAt('02:00');
