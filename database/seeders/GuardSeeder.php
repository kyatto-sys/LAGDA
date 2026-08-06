<?php

namespace Database\Seeders;

use App\Models\Guard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// SEEDER: GUARD — naglalagay ng default guard account.
// firstOrCreate = kung may guard na sa email na ito, hindi na gagawa muli.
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
