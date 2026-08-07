<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;

// ARTISAN COMMAND: admin:create
// A custom command to create an admin account:
//   php artisan admin:create
// It will ask you for name, email, and password, and create the
// admin in the database (with a check that duplicate emails are not allowed).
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
