<?php

// MIGRATION: let an admin clear a refused entry without erasing it.
//
// Every table on the Flagged Entries page now offers the same Unflag action,
// and "unflag" means the same thing in all three: stop showing this here.
//
// For a refused scan there was nowhere to put that without deleting the row,
// and deleting it would be wrong — a refusal is the record of somebody being
// turned away at the gate, and that is not the admin's to erase. So it is
// marked cleared instead: the row stays, the list stops showing it, and the
// count falls because the student has been dealt with.
//
// NULL means "still outstanding". Rows written before this migration are all
// outstanding, which is right — a refusal nobody has looked at has not been
// dealt with.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('denied_entries', function (Blueprint $table) {
            $table->timestamp('cleared_at')->nullable()->after('denied_at');
        });
    }

    public function down(): void
    {
        Schema::table('denied_entries', function (Blueprint $table) {
            $table->dropColumn('cleared_at');
        });
    }
};