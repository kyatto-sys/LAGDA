<?php
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\Admin\ManageRecordsController;
use App\Http\Controllers\Admin\ManageAccountsController;
use App\Http\Controllers\Admin\TempQrcodeController;
use App\Http\Controllers\Admin\FlaggedEntriesController;

Route::get('/', function () {
    return view('welcome');
});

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
        Route::get('/accounts',              [ManageAccountsController::class, 'index'])->name('manage_accounts');
        Route::post('/accounts/{user}/deactivate', [ManageAccountsController::class, 'deactivate'])->name('manage_accounts.deactivate');
        Route::post('/accounts/{user}/activate',   [ManageAccountsController::class, 'activate'])->name('manage_accounts.activate');
        Route::get('/verify',          fn() => view('auth.admin_verify'))->name('verify_document');

        Route::get('/records',                    [ManageRecordsController::class, 'index'])->name('manage_records');
        Route::get('/records/export',             [ManageRecordsController::class, 'export'])->name('manage_records.export');
        Route::get('/records/{entryRecord}/edit', [ManageRecordsController::class, 'edit'])->name('manage_records.edit');
        Route::put('/records/{entryRecord}',      [ManageRecordsController::class, 'update'])->name('manage_records.update');
        Route::delete('/records/{entryRecord}',   [ManageRecordsController::class, 'destroy'])->name('manage_records.destroy');

        Route::get('/flagged',               [FlaggedEntriesController::class, 'index'])->name('flagged_entries');
        Route::patch('/flagged/{id}/unflag', [FlaggedEntriesController::class, 'unflag'])->name('flagged_entries.unflag');

        Route::get('/qr',                [TempQrcodeController::class, 'index'])->name('temp_qrcode');
        Route::get('/qr/svg/{slotCode}', [TempQrcodeController::class, 'qrSvg'])->name('temp_qrcode.svg');
        Route::post('/qr/assign',        [TempQrcodeController::class, 'assign'])->name('temp_qrcode.assign');
        Route::delete('/qr/{id}',        [TempQrcodeController::class, 'destroy'])->name('temp_qrcode.delete');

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

// Public route for guest QR codes — no auth required so groupmates can scan them
Route::get('/guest-qr/{slotCode}', [TempQrcodeController::class, 'qrSvg'])->name('guest.qr.svg');

Route::get('/renewal', function () {
    $vehicle = null;
    $vehicles = [];
    $lastEntry = null;
    return view('auth.renewal', compact('vehicle', 'vehicles', 'lastEntry'));
})->name('renewal.create');

Route::get('/admin/verify-document', function () {
    $requests = [];
    return view('verify_document', compact('requests'));
})->name('admin.verify_document');