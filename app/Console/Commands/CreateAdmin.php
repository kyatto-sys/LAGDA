<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;

// ARTISAN COMMAND: admin:create
// Isang custom na command para gumawa ng admin account:
//   php artisan admin:create
// Tatanungin ka nito ng pangalan, email, at password, at gagawa ito ng
// admin sa database (may check na hindi pwede ang duplicate na email).
class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create a new admin account';

    public function handle()
    {
        $name = $this->ask('Admin name');
        $email = $this->ask('Email');
        $password = $this->secret('Password');

        if (Admin::where('email', $email)->exists()) {
            $this->error('An admin with that email already exists.');
            return 1;
        }

        Admin::create([
            'name'     => $name,
            'email'    => $email,
            'password' => bcrypt($password),
        ]);

        $this->info("Admin account created for $name ($email).");
    }
}
