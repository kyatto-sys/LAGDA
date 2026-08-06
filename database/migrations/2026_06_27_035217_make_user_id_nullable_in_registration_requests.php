<?php

// MIGRATION: ginawang NULLABLE ang user_id sa registration_requests.
// BAKIT? Dahil ang UNANG registration ay isinumite bago pa magkaroon
// ng account ang estudyante — walang user_id pa sa panahong iyon.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration_requests', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('registration_requests', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
