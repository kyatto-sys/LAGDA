<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

// SEEDER: ADMIN — naglalagay ng default admin account sa database.
// Ginagamit sa pamamagitan ng: php artisan db:seed
// Default login: admin@lagda.edu / admin123
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::create([
            'name'     => 'System Admin',
            'email'    => 'admin@lagda.edu',
            'password' => bcrypt('admin123'),
        ]);
    }
}
