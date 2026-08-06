<?php

// MIGRATION: dagdag na expiration_date at is_active sa users table.
// - expiration_date: hanggang kailan valid ang account (1 taon mula sa paggawa)
// - is_active: kung deactivated ang estudyante, hindi na sila makakapasok
// Nag-ssesed rin ito ng expiration date para sa mga umiiral nang users.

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
