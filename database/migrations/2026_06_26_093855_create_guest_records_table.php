<?php

// MIGRATION: guest_records table — ang tala ng pagpasok ng mga BISITA.
// Hindi ito naka-link sa users table kasi walang account ang bisita —
// ang qr_code (hal. guest|GUEST-001) ang nagsasabi kung sino sila.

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
