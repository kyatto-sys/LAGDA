<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SetupController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/admin-login', function () {
    return view('auth.admin_login');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/admin_update_password', function () {
    return view('auth.admin_update_password');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/first-time-setup', [SetupController::class, 'show'])->name('setup.show');
    Route::post('/first-time-setup', [SetupController::class, 'complete'])->name('setup.complete');
});
    
require __DIR__.'/auth.php';
