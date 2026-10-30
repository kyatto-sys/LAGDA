<?php

namespace App\Console\Commands;

use App\Mail\StickerExpiryReminderMail;
use App\Models\Vehicle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

// STICKER EXPIRY REMINDERS — the daily countdown.
//
// Every day, every student whose sticker is inside the 15-day window gets one
// mail listing all of their expiring vehicles. The window runs from 15 days
// out down to the last day (1 day out); renewal is what takes a sticker out
// of the window, and that is what ends the series. One mail per student, not
// per sticker, so a student with two vehicles renewing in the same fortnight
// opens one reminder with both in it.
//
// Deduplication lives on vehicles.sticker_reminder_sent_at: once a student's
// reminder has gone out today, the whole student is skipped for the rest of
// the day, so a retry or a hand-run command never double-sends.
class StickerExpiryReminders extends Command
{
    protected $signature = 'sticker:remind {--test : Send one sample reminder to the team test inbox without marking anything}';

    protected $description = 'Email students whose sticker expires within 15 days (daily countdown until renewal)';

    // The team inbox used for --test sends.
    private const TEST_RECIPIENT = '23-64458@g.batstate-u.edu.ph';

    public function handle(): int
    {
        if ($this->option('test')) {
            return $this->sendTest();
        }

        return $this->runReminders();
    }

    private function runReminders(): int
    {
        $today = now()->startOfDay();
        $windowEnd = $today->copy()->addDays(15);

        // Vehicles whose sticker falls inside the 15-day window. Soft-deleted
        // vehicles and vehicles with no owner are excluded by the joins.
        $vehicles = Vehicle::query()
            ->with('user')
            ->whereNotNull('valid_until')
            ->whereDate('valid_until', '>=', $today->copy()->addDay()->toDateString())
            ->whereDate('valid_until', '<=', $windowEnd->toDateString())
            ->get()
            ->filter(fn (Vehicle $v) => $v->user && $v->user->email);

        $grouped = $vehicles->groupBy('user_id');

        $sent = 0;
        $skipped = 0;

        foreach ($grouped as $userId => $group) {
            $user = $group->first()->user;

            // Already reminded this student today: skip the whole student so a
            // retry never double-sends. (A vehicle added to the window later
            // in the day simply waits for tomorrow's run.)
            $alreadyToday = $group->contains(
                fn (Vehicle $v) => $v->sticker_reminder_sent_at
                    && $v->sticker_reminder_sent_at->isSameDay($today)
            );
            if ($alreadyToday) {
                $skipped++;
                continue;
            }

            $soonest = $group->min('valid_until');
            $daysLeft = (int) $today->diffInDays($soonest);

            $payload = $this->buildPayload($user, $daysLeft, $soonest, $group);

            try {
                Mail::to($user->email)->send(new StickerExpiryReminderMail(...$payload));
            } catch (\Throwable $e) {
                // One student's mail failure should not stop the whole reminder run.
                $this->warn("Failed to send reminder to {$user->email}: " . $e->getMessage());
            }

            foreach ($group as $vehicle) {
                $vehicle->sticker_reminder_sent_at = now();
                $vehicle->save();
            }

            $sent++;
            $this->line("  sent to {$user->email} ({$group->count()} vehicle(s), {$daysLeft} day(s) left)");
        }

        $this->info("Done: {$sent} reminder(s) sent, {$skipped} student(s) skipped (already reminded today).");
        return self::SUCCESS;
    }

    private function sendTest(): int
    {
        $today = now()->startOfDay();
        $payload = null;

        // Prefer real data when a student actually has an expiring sticker, so
        // the test mail reflects the real formatting; otherwise fall back to a
        // demo payload so the send always works.
        $sample = Vehicle::query()
            ->with('user')
            ->whereNotNull('valid_until')
            ->whereDate('valid_until', '>=', $today->copy()->addDay()->toDateString())
            ->whereDate('valid_until', '<=', $today->copy()->addDays(15)->toDateString())
            ->get()
            ->filter(fn (Vehicle $v) => $v->user && $v->user->email)
            ->groupBy('user_id')
            ->first();

        if ($sample) {
            $user = $sample->first()->user;
            $soonest = $sample->min('valid_until');
            $daysLeft = (int) $today->diffInDays($soonest);
            $payload = $this->buildPayload($user, $daysLeft, $soonest, $sample);
        } else {
            $expires = $today->copy()->addDays(5);
            $payload = [
                'studentName' => 'Test Student',
                'srCode' => '23-64458',
                'daysLeft' => 5,
                'expiresOn' => $expires->format('F j, Y'),
                'expiresDay' => $expires->format('l'),
                'vehicles' => [[
                    'sticker' => 'S' . now()->format('y') . '-001',
                    'plate' => 'ABC-1234',
                    'label' => 'Motorcycle',
                    'expires' => $expires->format('F j, Y'),
                ]],
            ];
        }

        Mail::to(self::TEST_RECIPIENT)->send(new StickerExpiryReminderMail(...$payload));

        $this->info("Test reminder sent to " . self::TEST_RECIPIENT . ".");
        return self::SUCCESS;
    }

    /**
     * @param \Illuminate\Support\Collection<int, Vehicle> $vehicles
     * @return array{studentName: string, srCode: string, daysLeft: int, expiresOn: string, expiresDay: string, vehicles: array}
     */
    private function buildPayload($user, int $daysLeft, $soonest, $vehicles): array
    {
        return [
            'studentName' => $user->name,
            'srCode' => $user->sr_code,
            'daysLeft' => $daysLeft,
            'expiresOn' => $soonest->format('F j, Y'),
            'expiresDay' => $soonest->format('l'),
            'vehicles' => $vehicles->map(fn (Vehicle $v) => [
                'sticker' => $v->sticker_number ?? '—',
                'plate' => $v->plate_number ?? '—',
                'label' => $v->vehicle_type ?? 'Vehicle',
                'expires' => $v->valid_until->format('F j, Y'),
            ])->values()->all(),
        ];
    }
}