<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_slots', function (Blueprint $table) {
            $table->id();
            $table->string('slot_code')->unique();
            $table->string('guest_name')->nullable();
            $table->enum('status', ['OCCUPIED', 'EMPTY'])->default('EMPTY');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_slots');
    }
};
