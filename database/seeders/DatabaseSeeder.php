<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

// SEEDER: DATABASE SEEDER — ang "orchestrator" ng lahat ng seeders.
// Tinatawag nito ang lahat ng iba pang seeder nang sunud-sunod.
// Run: php artisan db:seed
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            GuardSeeder::class,
            GuestSlotSeeder::class,
            EntryRecordSeeder::class,
            EntryLogSeeder::class,
            CapturedFrameSeeder::class,
        ]);

        User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'remember_token' => Str::random(10),
        ]);
    }
}
