<?php

// MIGRATION: filing_token on registration_requests.
//
// The first registration is filed BEFORE the student has an account, so
// there is no user_id to prove who filed it — it is matched by sr_code, and
// sr_code is printed on every student ID. Without a token, anyone who knew
// an sr_code could POST over the pending application behind it, deleting the
// real student's uploaded documents and replacing them with their own.
//
// The token is a random string kept BOTH in the filing browser's session and
// on the row, so only the browser that filed an application may refresh or
// collapse it. Nullable: rows filed before this migration (and rows created
// directly by tests/seeds) carry no token and stay claimable once.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration_requests', function (Blueprint $table) {
            $table->string('filing_token', 40)->nullable()->after('status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('registration_requests', function (Blueprint $table) {
            $table->dropIndex(['filing_token']);
            $table->dropColumn('filing_token');
        });
    }
};