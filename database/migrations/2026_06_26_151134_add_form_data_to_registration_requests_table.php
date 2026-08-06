<?php

// MIGRATION: dagdag na form_data (JSON) sa registration_requests.
// Dito naka-save ang LAHAT ng isinagot ng estudyante sa form
// (pangalan, address, plate number, atbp.) — kaya kahit wala pang
// account ang estudyante, makikita pa rin ng admin ang buong detalye.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration_requests', function (Blueprint $table) {
            $table->json('form_data')->nullable()->after('documents');
        });
    }

    public function down(): void
    {
        Schema::table('registration_requests', function (Blueprint $table) {
            $table->dropColumn('form_data');
        });
    }
};
