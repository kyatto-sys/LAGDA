<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entry_records', function (Blueprint $table) {
            $table->string('vehicle_type')->change();
        });
    }

    public function down(): void
    {
        Schema::table('entry_records', function (Blueprint $table) {
            $table->enum('vehicle_type', ['Car', 'Motorcycle', 'Tricycle'])->change();
        });
    }
};
