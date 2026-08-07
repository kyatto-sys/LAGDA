<?php

// MIGRATION: guest_records table — the entry log of GUESTS.
// It is not linked to the users table because guests have no account —
// the qr_code (e.g., guest|GUEST-001) identifies who they are.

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
    Schema::create('guest_records', function (Blueprint $table) {
        $table->id();
        $table->string('full_name');
        $table->string('qr_code');
        $table->date('entry_date');
        $table->time('entry_time');
        $table->timestamps();
    });
}
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guest_records');
    }
};
