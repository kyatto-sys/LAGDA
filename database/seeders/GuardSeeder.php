<?php

namespace Database\Seeders;

use App\Models\Guard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// SEEDER: GUARD — creates the default guard account.
// firstOrCreate = if a guard already exists with this email, it won't create another.
// Default login: guard@lagda.com / guard123
class GuardSeeder extends Seeder
{
    public function run(): void
    {
        Guard::firstOrCreate(
            ['email' => 'guard@lagda.com'],
            [
                'name' => 'Default Guard',
                'password' => Hash::make('guard123'),
            ]
        );
    }
}
