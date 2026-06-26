<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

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
