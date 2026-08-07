<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

// SEEDER: DATABASE SEEDER — the "orchestrator" of all seeders.
// It calls all the other seeders one after another.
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
        ]);

        User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'remember_token' => Str::random(10),
        ]);
    }
}
