<?php

namespace Database\Seeders;

use App\Models\Guard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;

// SEEDER: GUARD — creates the default guard account.
// Inakomodahan sa production: guard account lang i-create sa development/lokal na lang.
class GuardSeeder extends Seeder
{
    public function run(): void
    {
        if (App::environment('production')) {
            return;
        }

        Guard::firstOrCreate(
            ['email' => 'guard@lagda.com'],
            [
                'name' => 'Default Guard',
                'password' => Hash::make('guard123'),
            ]
        );
    }
}
