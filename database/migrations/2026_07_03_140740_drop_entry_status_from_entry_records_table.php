<?php

// MIGRATION: inalis ang entry_status sa entry_records.
// Hindi na ginamit ang column na ito (ang status ay naka-base na
// sa sticker_validity at flag_reason), kaya nilinis na ang lamesa.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entry_records', function (Blueprint $table) {
            $table->dropColumn('entry_status');
        });
    }

    public function down(): void
    {
        Schema::table('entry_records', function (Blueprint $table) {
            $table->string('entry_status');
        });
    }
};
