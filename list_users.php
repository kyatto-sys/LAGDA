<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$users = App\Models\User::all(['id','name','email','sr_code','setup_completed','is_active']);
foreach ($users as $u) {
    echo "{$u->id}: {$u->name} | {$u->email} | SR: {$u->sr_code} | Setup: {$u->setup_completed} | Active: {$u->is_active}\n";
}
