<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

// DAILY MAINTENANCE — the three jobs the server cron was supposed to run.
//
// The hosting's panel cron jobs do not execute on this server (crontab is
// empty and a `date >> file` test cron never wrote a single line), so the
// schedule in routes/console.php never fires: no frame cleanup, no sticker
// reminders, no queue worker. This helper runs the same work from inside a
// normal page load instead — the first authenticated admin request of each
// day registers it as a terminating callback, so it runs AFTER the response
// is sent and never delays the page the admin is waiting for.
//
// A one-day cache key keeps a day's worth of requests down to a single run,
// and everything sits in one try/catch: a maintenance failure is logged,
// never shown to the visitor.
class DailyMaintenance
{
    public static function run(): void
    {
        try {
            // Claim today's run. Cache::add is a first-writer-wins check, so
            // concurrent requests only ever let one of them through. The key
            // carries the date (app timezone = Asia/Manila) so tomorrow's
            // first visit claims a fresh slot.
            $claimed = Cache::add(
                'daily-maintenance:' . now()->toDateString(),
                1,
                now()->addDay()
            );

            if (! $claimed) {
                return;
            }

            // 1. Frames older than 30 days — file first, then the row.
            //    Same command and flags as the daily schedule.
            Artisan::call('cleanup:frames', ['--force' => true, '--days' => 30]);

            // 2. Sticker expiry countdown mails. The command dedupes itself
            //    per student per day, so a hand-run or a second run is safe.
            Artisan::call('sticker:remind');

            // 3. Drain the mail queue (queued registration mails). Skipped
            //    when the queue runs synchronously — sync jobs already
            //    executed at dispatch time. The caps keep one run from
            //    holding the process when a backlog has built up; whatever
            //    does not fit is picked up by tomorrow's run.
            if (config('queue.default') !== 'sync') {
                Artisan::call('queue:work', [
                    '--stop-when-empty' => true,
                    '--max-jobs' => 50,
                    '--max-time' => 20,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Daily maintenance failed: ' . $e->getMessage());
        }
    }
}
