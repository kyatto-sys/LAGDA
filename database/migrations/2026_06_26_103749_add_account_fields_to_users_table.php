<?php

// MIGRATION: added expiration_date and is_active to the users table.
// - expiration_date: how long the account is valid (1 year from creation)
// - is_active: if the student is deactivated, they can no longer enter
// It also sets the expiration date for existing users.

use App\Models\User;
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
        Schema::table('users', function (Blueprint $table) {
            $table->date('expiration_date')->nullable()->after('setup_completed');
            $table->boolean('is_active')->default(true)->after('expiration_date');
        });

        // Seed expiration_date for existing users
        User::whereNull('expiration_date')->each(function ($user) {
            $user->update(['expiration_date' => $user->created_at->addYear()->toDateString()]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['expiration_date', 'is_active']);
        });
    }
};
