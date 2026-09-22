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

// Schedule: delete captured frames older than 30 days (daily at midnight)
// This keeps storage usage low on Hostinger Premium (20 GB limit).
Schedule::command('cleanup:frames', ['--days' => 30])->daily();
