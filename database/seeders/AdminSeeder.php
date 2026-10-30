<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

// SEEDER: ADMIN — naglalagay ng default admin account sa database.
// Inakomodahan sa production: admin account lang i-create sa development/lokal na lang.
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (App::environment('production')) {
            return;
        }

        Admin::create([
            'name'     => 'System Admin',
            'email'    => 'admin@lagda.edu',
            'password' => bcrypt('admin123'),
        ]);
    }
}
