<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateGuestQr extends Command
{
    protected $signature = 'qr:generate-guest';

    protected $description = 'Generate premade QR SVG files for all guest slots';

    public function handle()
    {
        $count = \App\Models\GuestSlot::count();

        if ($count === 0) {
            $this->warn('No guest slots found. Run the seeder first: php artisan db:seed --class=GuestSlotSeeder');
            return;
        }

        \App\Http\Controllers\Admin\TempQrcodeController::generateAndStoreAll();

        $this->info("Generated QR SVG files for {$count} guest slots.");
        $this->line('Files stored in: storage/app/public/guest_qr/');
    }
}
