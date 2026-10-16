<?php

// MIGRATION: vehicles.sticker_reminder_sent_at — the last day the expiry
// reminder went out for this vehicle.
//
// The reminder runs once a day and repeats every day from 15 days before
// expiry down to the last one, so "did this student already hear from us
// today?" has to be remembered somewhere: a scheduler that retries, or a
// hand-run command, would otherwise send the same student twice. It is a
// timestamp rather than a date so the value doubles as a receipt of when
// the message last went.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->timestamp('sticker_reminder_sent_at')->nullable()->after('valid_until');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('sticker_reminder_sent_at');
        });
    }
};
