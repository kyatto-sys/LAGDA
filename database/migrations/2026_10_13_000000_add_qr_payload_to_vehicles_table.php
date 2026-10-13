<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// MIGRATION: stores each vehicle's ENCRYPTED QR PAYLOAD on the vehicle.
//
// WHY: the QR card was drawing its own code with a fresh
// Crypt::encryptString() on every request. Laravel's encrypter uses a random
// IV, so the same student and sticker produced a DIFFERENT code each time —
// the card never matched the code already stored on the vehicle, and it
// changed every time the page was reloaded. A code that keeps moving is not
// something a guard can trust against a printed sticker.
//
// The payload is now generated ONCE, alongside the stored qr_code, and both
// are drawn from that single string. Regeneration still happens when the
// sticker changes (tracked by qr_sticker_number), which is the only time the
// code should ever differ.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->text('qr_payload')->nullable()->after('qr_sticker_number');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('qr_payload');
        });
    }
};
