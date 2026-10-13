<?php

// MIGRATION: let a refused entry carry the client_id that produced it.
//
// The Pi kiosk queues refusals in the same queue as entries and uploads them
// in the same batch, so a refusal needs the same replay protection an entry
// already has. Without this, a kiosk that uploads, loses the response, and
// retries writes a second copy of the same refusal every tick until someone
// clears it — which is exactly the sort of pile-up this page exists to stop.
//
// NULL is kept allowed: a refusal written at the gate itself has no client_id,
// because it was never queued on a Pi.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('denied_entries', function (Blueprint $table) {
            $table->string('client_id')->nullable()->after('id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('denied_entries', function (Blueprint $table) {
            $table->dropIndex(['client_id']);
            $table->dropColumn('client_id');
        });
    }
};