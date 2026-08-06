<?php
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\Admin\ManageRecordsController;
use App\Http\Controllers\Admin\ManageAccountsController;
use App\Http\Controllers\Admin\TempQrcodeController;
use App\Http\Controllers\Admin\FlaggedEntriesController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CapturedFramesController;
use App\Http\Controllers\Admin\UpdatePasswordController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\VehicleController;
use App\Http\Controllers\Student\RegistrationController;

// ============================================================
// WEB ROUTES — ang "mapa ng website".
// Dito nakatala kung anong URL ang humahantong sa kung anong page.
// Halimbawa: /admin/dashboard -> DashboardController.
// (Ang routes/api.php naman ang humahawak sa mga API — hiwalay na file.)
// ============================================================

Route::redirect('/', '/login');

// Mga pampublikong page ng estudyante (hindi pa naka-login):
// ang registration form (para sa BAGONG estudyante) at ang renewal form.
Route::redirect('/vehicle/renewal', '/vehiclerenewal');
Route::get('/vehiclerenewal', function () {
    $user = auth()->user();
    $vehicles = $user->vehicles()->oldest()->get();
    $vehicle = $vehicles->first();
    return view('auth.vehicleRenewal', compact('user', 'vehicle', 'vehicles'));
})->name('vehicle.renewal');
Route::get('/vehicleregistration', fn() => view('auth.vehicleRegistration'))->name('vehicle.register');
Route::post('/vehicleregistration', [RegistrationController::class, 'store'])->name('vehicle.register.post');

// ---------------------------
// ADMIN ROUTES (prefix: /admin)
// Lahat ng may /admin/* sa URL ay dito. Ang login page ay para sa
// HINDI pa naka-login ('guest:admin'), at ang lahat ng iba ay
// naka-guard ng 'auth.admin' (kailangan naka-login bilang admin).
// ---------------------------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', fn() => view('auth.admin_login'))
        ->middleware('guest:admin')
        ->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->name('login.post');

    // Protected
    Route::middleware(['auth.admin'])->group(function () {
    Route::get('/dashboard',       [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/accounts',              [ManageAccountsController::class, 'index'])->name('manage_accounts');
        Route::get('/accounts/{user}',       [ManageAccountsController::class, 'show'])->name('manage_accounts.show');
        Route::post('/accounts/{user}/deactivate', [ManageAccountsController::class, 'deactivate'])->name('manage_accounts.deactivate');
        Route::post('/accounts/{user}/activate',   [ManageAccountsController::class, 'activate'])->name('manage_accounts.activate');
        Route::post('/accounts/{user}/sticker',    [ManageAccountsController::class, 'updateSticker'])->name('manage_accounts.sticker');
        Route::delete('/accounts/{user}',           [ManageAccountsController::class, 'destroy'])->name('manage_accounts.destroy');
        Route::get('/verify', [\App\Http\Controllers\VerifyDocumentController::class, 'index'])->name('verify_document');
        Route::get('/verify/{id}', [\App\Http\Controllers\VerifyDocumentController::class, 'show'])->name('verify_detail');
        Route::post('/verify/{id}/approve', [\App\Http\Controllers\VerifyDocumentController::class, 'approve'])->name('approve');
        Route::post('/verify/{id}/reject', [\App\Http\Controllers\VerifyDocumentController::class, 'reject'])->name('reject');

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
        Route::post('/qr/{id}/deactivate', [TempQrcodeController::class, 'deactivate'])->name('temp_qrcode.deactivate');
        Route::post('/qr/{id}/reactivate', [TempQrcodeController::class, 'reactivate'])->name('temp_qrcode.reactivate');
        Route::get('/qr/print-all', [TempQrcodeController::class, 'printAll'])->name('temp_qrcode.print_all');

        Route::get('/frames', [CapturedFramesController::class, 'index'])->name('captured_frames');
        Route::get('/update-password', fn() => view('auth.admin_update_password'))->name('update_password');
        Route::post('/update-password', [UpdatePasswordController::class, 'update'])->name('update_password.post');
    });
});

// ---------------------------
// GUARD ROUTES (prefix: /guard)
// Ang pages ng guard sa gate: scan page, records, at frames.
// Naka-guard din ng 'auth.guard' ang lahat maliban sa login.
// ---------------------------
Route::prefix('guard')->name('guard.')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Guard\AuthController::class, 'showLoginForm'])
        ->middleware('guest:guard')
        ->name('login');

    Route::post('/login', [\App\Http\Controllers\Guard\AuthController::class, 'login'])
        ->name('login.post');

    Route::middleware(['auth.guard'])->group(function () {
        Route::redirect('/dashboard', '/guard/scan-qr')->name('dashboard');

        Route::get('/records', [\App\Http\Controllers\Guard\RecordsController::class, 'index'])->name('records');
        Route::get('/scan-qr', [\App\Http\Controllers\Guard\ScanQrController::class, 'index'])->name('scan_qr');
        Route::get('/scan-qr/token', function () {
            return response()->json(['token' => csrf_token()]);
        })->name('scan_qr.token');
        Route::post('/scan-qr', [\App\Http\Controllers\Guard\ScanQrController::class, 'lookup'])->name('scan_qr.post');
        Route::get('/frames', [\App\Http\Controllers\Guard\FramesController::class, 'index'])->name('frames');
        Route::post('/logout', [\App\Http\Controllers\Guard\AuthController::class, 'destroy'])->name('logout');
    });
});

// Student protected routes
Route::middleware(['auth', 'inactivity'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/first-time-setup', [SetupController::class, 'show'])->name('setup.show');
    Route::post('/first-time-setup', [SetupController::class, 'complete'])->name('setup.complete');
});

require __DIR__.'/auth.php';

// ---------------------------
// STUDENT ROUTES (naka-login bilang estudyante)
// Naka-guard ng 'auth' (kailangan naka-login) at 'inactivity'
// (ang 10-minute auto-logout natin). Dito ang dashboard, QR,
// my-vehicle, renewal, at additional vehicle pages.
// ---------------------------
Route::middleware(['auth', 'inactivity'])->group(function () {
    Route::get('/dashboard',       [StudentDashboardController::class, 'index'])->name('dashboard');
    Route::get('/generate-qr',     [VehicleController::class, 'qr'])->name('qr.generate');
    Route::get('/vehicle/{vehicle}/qr-png', [VehicleController::class, 'downloadPng'])->name('vehicle.qr.png');
    Route::get('/my-vehicle',      [VehicleController::class, 'show'])->name('vehicle.show');
    Route::get('/renewal',         [VehicleController::class, 'renewal'])->name('renewal.create');
    Route::post('/vehiclerenewal',      [RegistrationController::class, 'storeRenewal'])->name('vehicle.renewal.post');
    Route::get('/additional-vehicle',   [RegistrationController::class, 'showAdditional'])->name('vehicle.additional');
    Route::post('/additional-vehicle',  [RegistrationController::class, 'storeAdditional'])->name('vehicle.additional.post');
});
// Guest QR codes are now encrypted and stored in DB — no public route needed
