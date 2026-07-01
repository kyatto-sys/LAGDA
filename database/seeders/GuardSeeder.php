<?php

namespace Database\Seeders;

use App\Models\Guard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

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
