<?php
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\Admin\TempQrcodeController;

Route::get('/', function () {
    return view('welcome');
});

// Placeholder routes (to be implemented)
Route::redirect('/vehicle/renewal', '/vehiclerenewal');
Route::get('/vehiclerenewal', fn() => view('auth.vehicleRenewal'))->name('vehicle.renewal');


Route::get('/vehicleregistration', fn() => view('auth.vehicleRegistration'))->name('vehicle.register');

// Admin routes
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', fn() => view('auth.admin_login'))
        ->middleware('guest:admin')
        ->name('login');
    
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->name('login.post');

    // Protected
    Route::middleware(['auth.admin'])->group(function () {
        Route::get('/dashboard',       fn() => view('auth.admin_dashboard'))->name('dashboard');
        Route::get('/records',         fn() => view('auth.admin_records'))->name('manage_records');
        Route::get('/flagged',         fn() => view('auth.admin_flagged'))->name('flagged_entries');
        Route::get('/accounts',        fn() => view('auth.admin_accounts'))->name('manage_accounts');
        Route::get('/verify',          fn() => view('auth.admin_verify'))->name('verify_document');
        
        Route::get('/qr',                    [TempQrcodeController::class, 'index'])->name('temp_qrcode');
        Route::get('/qr/svg/{slotCode}',     [TempQrcodeController::class, 'qrSvg'])->name('temp_qrcode.svg');
        Route::post('/qr/assign',            [TempQrcodeController::class, 'assign'])->name('temp_qrcode.assign');
        Route::delete('/qr/{id}',            [TempQrcodeController::class, 'destroy'])->name('temp_qrcode.delete');

        Route::get('/frames',          fn() => view('auth.admin_frames'))->name('captured_frames');
        Route::get('/update-password', fn() => view('auth.admin_update_password'))->name('update_password');
    });
});

// Student protected routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/first-time-setup', [SetupController::class, 'show'])->name('setup.show');
    Route::post('/first-time-setup', [SetupController::class, 'complete'])->name('setup.complete');
});

require __DIR__.'/auth.php';

Route::get('/dashboard', function () {
    return view('auth.student_dashboard', [
        'vehicle'   => null,
        'entryLogs' => collect(),
        'lastEntry' => null,
    ]);
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->get('/generate-qr', function () {
    $vehicle = null;
    $lastEntry = null;
    return view('auth.generate_qr', compact('vehicle', 'lastEntry'));
})->name('qr.generate');

Route::middleware('auth')->get('/my-vehicle', function () {
    $vehicle = null;
    $vehicles = [];
    $lastEntry = null;
    return view('auth.my_vehicle', compact('vehicle', 'vehicles', 'lastEntry'));
})->name('vehicle.show');

Route::get('/renewal', function () {
    $vehicle = null;
    $vehicles = [];
    $lastEntry = null;
    return view('auth.renewal', compact('vehicle', 'vehicles', 'lastEntry'));
})->name('renewal.create');

Route::get('/admin/dashboard', function () {
    $dailyLogs = [];
    return view('auth.admin_dashboard', compact('dailyLogs'));
})->name('admin.dashboard');

// Placeholder routes for sidebar links (pages we'll build next)
Route::get('/admin/manage-records', fn() => view('auth.admin_dashboard'))->name('admin.manage_records');
Route::get('/admin/flagged-entries', fn() => view('auth.admin_dashboard'))->name('admin.flagged_entries');
Route::get('/admin/manage-accounts', fn() => view('auth.admin_dashboard'))->name('admin.manage_accounts');
Route::get('/admin/verify-document', fn() => view('auth.admin_dashboard'))->name('admin.verify_document');
Route::get('/admin/temp-qrcode', fn() => view('auth.admin_dashboard'))->name('admin.temp_qrcode');
Route::get('/admin/captured-frames', fn() => view('auth.admin_dashboard'))->name('admin.captured_frames');
Route::get('/admin/update-password', fn() => view('auth.admin_dashboard'))->name('admin.update_password');
