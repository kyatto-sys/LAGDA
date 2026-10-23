<?php

use App\Http\Controllers\Admin\CapturedFramesController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FlaggedEntriesController;
use App\Http\Controllers\Admin\ManageAccountsController;
use App\Http\Controllers\Admin\ManageRecordsController;
use App\Http\Controllers\Admin\StressTestController;
use App\Http\Controllers\Admin\TempQrcodeController;
use App\Http\Controllers\Admin\UpdatePasswordController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Guard\FramesController;
use App\Http\Controllers\Guard\PasswordController as GuardPasswordController;
use App\Http\Controllers\Guard\RecordsController;
use App\Http\Controllers\Guard\ScanQrController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\RegistrationController;
use App\Http\Controllers\Student\VehicleController;
use App\Http\Controllers\VerifyDocumentController;
use Illuminate\Support\Facades\Route;

// ============================================================
// WEB ROUTES — the "map of the website".
// Here is the record of which URL leads to which page.
// Example: /admin/dashboard -> DashboardController.
// (The routes/api.php, on the other hand, handles the APIs — a separate file.)
// ============================================================

Route::redirect('/', '/login');

// Public student pages (not yet logged in):
// the registration form (for a NEW student).
// The renewal form is NOT public: it reads the account's own vehicles, so
// a student must sign in first — guests are bounced to /login and returned
// to the form right after. (Serving it to a guest used to fatal: the
// closure called ->vehicles() on a null auth()->user().)
Route::redirect('/vehicle/renewal', '/vehiclerenewal');
Route::get('/vehiclerenewal', function () {
    $user = auth()->user();
    $vehicles = $user->vehicles()->oldest()->get();
    $vehicle = $vehicles->first();

    return view('auth.vehicleRenewal', compact('user', 'vehicle', 'vehicles'));
})->middleware('auth')->name('vehicle.renewal');
Route::get('/vehicleregistration', fn () => view('auth.vehicleRegistration'))->name('vehicle.register');
Route::post('/vehicleregistration', [RegistrationController::class, 'store'])->name('vehicle.register.post');

// ---------------------------
// ADMIN ROUTES (prefix: /admin)
// Everything with /admin/* in the URL goes here. The login page is for
// those NOT yet logged in ('guest:admin'), and everything else is
// guarded by 'auth.admin' (must be logged in as an admin).
// ---------------------------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', fn () => redirect()->route('login'))
        ->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->name('login.post');

    // Protected
    Route::middleware(['auth.admin'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/accounts', [ManageAccountsController::class, 'index'])->name('manage_accounts');
        Route::get('/accounts/{user}', [ManageAccountsController::class, 'show'])->name('manage_accounts.show');
        Route::get('/accounts/{user}/print', [ManageAccountsController::class, 'print'])->name('manage_accounts.print');
        Route::get('/accounts/{user}/download', [ManageAccountsController::class, 'download'])->name('manage_accounts.download');
        Route::post('/accounts/{user}/deactivate', [ManageAccountsController::class, 'deactivate'])->name('manage_accounts.deactivate');
        Route::post('/accounts/{user}/activate', [ManageAccountsController::class, 'activate'])->name('manage_accounts.activate');
        Route::post('/accounts/{user}/sticker', [ManageAccountsController::class, 'updateSticker'])->name('manage_accounts.sticker');
        Route::delete('/accounts/{user}/vehicles/{vehicle}', [ManageAccountsController::class, 'destroyVehicle'])->name('manage_accounts.destroy_vehicle');
        Route::delete('/accounts/{user}', [ManageAccountsController::class, 'destroy'])->name('manage_accounts.destroy');
        Route::get('/verify', [VerifyDocumentController::class, 'index'])->name('verify_document');
        Route::get('/verify/{id}', [VerifyDocumentController::class, 'show'])->name('verify_detail');
        // Print / Download of the application shown above — kept on
        // ManageAccountsController because that is where the PDF builder
        // lives, and bound by request so a still-pending application can be
        // printed (the /accounts/{user}/print route cannot: it only ever
        // resolves approved registrations).
        Route::get('/verify/{registration}/print', [ManageAccountsController::class, 'printRequest'])->name('verify_detail.print');
        Route::get('/verify/{registration}/download', [ManageAccountsController::class, 'downloadRequest'])->name('verify_detail.download');
        Route::post('/verify/{id}/approve', [VerifyDocumentController::class, 'approve'])->name('approve');
        Route::post('/verify/{id}/reject', [VerifyDocumentController::class, 'reject'])->name('reject');

        Route::get('/records', [ManageRecordsController::class, 'index'])->name('manage_records');
        Route::get('/records/export', [ManageRecordsController::class, 'export'])->name('manage_records.export');
        Route::get('/records/{entryRecord}/edit', [ManageRecordsController::class, 'edit'])->name('manage_records.edit');
        Route::put('/records/{entryRecord}', [ManageRecordsController::class, 'update'])->name('manage_records.update');
        Route::delete('/records/{entryRecord}', [ManageRecordsController::class, 'destroy'])->name('manage_records.destroy');

        Route::get('/flagged', [FlaggedEntriesController::class, 'index'])->name('flagged_entries');
        Route::get('/flagged/export', [FlaggedEntriesController::class, 'export'])->name('flagged_entries.export');
        Route::patch('/flagged/{id}/unflag', [FlaggedEntriesController::class, 'unflag'])->name('flagged_entries.unflag');
        Route::patch('/flagged/frame/{id}/clear', [FlaggedEntriesController::class, 'clearFrameWarning'])->name('flagged_entries.clear_frame');
        Route::patch('/flagged/denied/{id}/clear', [FlaggedEntriesController::class, 'clearDenied'])->name('flagged_entries.clear_denied');

        Route::get('/qr', [TempQrcodeController::class, 'index'])->name('temp_qrcode');
        Route::get('/qr/svg/{slotCode}', [TempQrcodeController::class, 'qrSvg'])->name('temp_qrcode.svg');
        Route::get('/stress-test', [StressTestController::class, 'index'])->name('stress_test');
        Route::post('/qr/assign', [TempQrcodeController::class, 'assign'])->name('temp_qrcode.assign');
        Route::delete('/qr/{id}', [TempQrcodeController::class, 'destroy'])->name('temp_qrcode.delete');
        Route::post('/qr/{id}/deactivate', [TempQrcodeController::class, 'deactivate'])->name('temp_qrcode.deactivate');
        Route::post('/qr/{id}/reactivate', [TempQrcodeController::class, 'reactivate'])->name('temp_qrcode.reactivate');
        Route::get('/qr/print-all', [TempQrcodeController::class, 'printAll'])->name('temp_qrcode.print_all');

        Route::get('/frames', [CapturedFramesController::class, 'index'])->name('captured_frames');
        Route::get('/frames/poll', [CapturedFramesController::class, 'poll'])->name('captured_frames.poll');
        Route::delete('/frames/bulk', [CapturedFramesController::class, 'bulkDestroy'])->name('captured_frames.bulk_destroy');
        Route::delete('/frames/{frame}', [CapturedFramesController::class, 'destroy'])->name('captured_frames.destroy');
        Route::get('/update-password', fn () => view('auth.admin_update_password'))->name('update_password');
        Route::post('/update-password', [UpdatePasswordController::class, 'update'])->name('update_password.post');
    });
});

// ---------------------------
// GUARD ROUTES (prefix: /guard)
// The guard's pages at the gate: scan page, records, and frames.
// Everything is also guarded by 'auth.guard' except the login.
// ---------------------------
Route::prefix('guard')->name('guard.')->group(function () {
    Route::get('/login', fn () => redirect()->route('login'))
        ->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->name('login.post');

    Route::middleware(['auth.guard'])->group(function () {
        Route::redirect('/dashboard', '/guard/scan-qr')->name('dashboard');

        Route::get('/records', [RecordsController::class, 'index'])->name('records');
        Route::get('/scan-qr', [ScanQrController::class, 'index'])->name('scan_qr');
        Route::get('/scan-qr/token', function () {
            return response()->json(['token' => csrf_token()]);
        })->name('scan_qr.token');
        Route::post('/scan-qr', [ScanQrController::class, 'lookup'])->name('scan_qr.post');
        Route::get('/frames', [FramesController::class, 'index'])->name('frames');
        Route::get('/frames/poll', [FramesController::class, 'poll'])->name('frames.poll');
        // Raise or lower the warning on one frame. Only the guard panel has
        // this — the admin sees the mark but cannot set one.
        Route::post('/frames/{frame}/flag', [FramesController::class, 'toggleFlag'])->name('frames.flag');
        Route::get('/account', [GuardPasswordController::class, 'edit'])->name('password');
        Route::post('/account', [GuardPasswordController::class, 'update'])->name('password.post');
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    });
});

// Student protected routes.
//
// 'setup.completed' is the lock on the panel: a student whose account
// has not finished its first-time setup is sent back to the setup page
// from EVERY one of these — not just at the login, which was never a
// lock (they could type /dashboard into the address bar and be let in).
Route::middleware(['auth', 'inactivity', 'setup.completed'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// The first-time setup itself: reachable WHILE the setup is unfinished —
// it is where the student is sent. It sits outside the gate above, or the
// redirect would loop.
Route::middleware(['auth', 'inactivity'])->group(function () {
    Route::get('/first-time-setup', [SetupController::class, 'show'])->name('setup.show');
    Route::post('/first-time-setup', [SetupController::class, 'complete'])->name('setup.complete');
});

require __DIR__.'/auth.php';

// ---------------------------
// STUDENT ROUTES (logged in as a student)
// Guarded by 'auth' (must be logged in), 'inactivity' (our 10-minute
// auto-logout) and 'setup.completed' (the first-time setup must be
// finished before the panel opens).
// ---------------------------
Route::middleware(['auth', 'inactivity', 'setup.completed'])->group(function () {
    Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
    Route::get('/generate-qr', [VehicleController::class, 'qr'])->name('qr.generate');
    Route::get('/vehicle/{vehicle}/qr-png', [VehicleController::class, 'downloadPng'])->name('vehicle.qr.png');
    // The whole card (seal, university line, student name, then the code) as
    // one PNG, so "Save image as" on the card gives a printable image
    // instead of a bare QR in a format that would not open. The URL carries
    // no ".png" so it matches the way the other vehicle routes do; the
    // response's Content-Type is what makes the browser treat it as a PNG.
    Route::get('/vehicle/{vehicle}/qr-card', [VehicleController::class, 'cardImage'])->name('vehicle.qr.card');
    Route::get('/my-vehicle', [VehicleController::class, 'show'])->name('vehicle.show');
    Route::get('/renewal', [VehicleController::class, 'renewal'])->name('renewal.create');
    Route::post('/vehiclerenewal', [RegistrationController::class, 'storeRenewal'])->name('vehicle.renewal.post');
    Route::get('/additional-vehicle', [RegistrationController::class, 'showAdditional'])->name('vehicle.additional');
    Route::post('/additional-vehicle', [RegistrationController::class, 'storeAdditional'])->name('vehicle.additional.post');
});
Route::get('/realign-45-now', function () {
    $fourth = \App\Models\User::where('sr_code', '27-00005')->first();
    $fifth  = \App\Models\User::where('sr_code', '27-00004')->first();
    $results = [];
    if (!$fourth || !$fifth) { return "Fourth or Fifth not found"; }

    // Routes guard real identities again:
    //   Fourth Test Student -> 27-00004 / 27-00004@g.batstate-u.edu.ph / ABC004
    //   Fifth  Test Student -> 27-00005 / 27-00005@g.batstate-u.edu.ph / ABC005
    // Stickers stay: Fourth S26-027, Fifth S26-028. created_at untouched
    // (Fifth must keep sorting ABOVE Fourth).

    // 1) Unique-indexed fields need staging to swap without clashing.
    $fourth->forceFill(['email' => 'swap-temp-4@lagda.local', 'sr_code' => '27-TEMP4'])->save();
    $fifth->forceFill(['sr_code' => '27-TEMP5'])->save();

    // 2) Fifth takes 27-00005, Fourth takes 27-00004.
    $fifth->forceFill(['email' => '27-00005@g.batstate-u.edu.ph', 'sr_code' => '27-00005'])->save();
    $fourth->forceFill(['email' => '27-00004@g.batstate-u.edu.ph', 'sr_code' => '27-00004'])->save();

    // 3) Plates follow the SR numbers (unique index on plate_number, same staging).
    $fv = \App\Models\Vehicle::where('user_id', $fourth->id)->first();
    $ffv = \App\Models\Vehicle::where('user_id', $fifth->id)->first();
    if ($fv) { $fv->update(['plate_number' => 'TEMP-PLATE-4']); }
    if ($ffv) { $ffv->update(['plate_number' => 'ABC005']); }
    if ($fv) { $fv->update(['plate_number' => 'ABC004']); }

    // 4) form_data on every application: sr_code, gsuite_account, plate_number.
    $apply = function (int $userId, string $sr, string $mail, string $plate) use (&$results) {
        $reqs = \App\Models\RegistrationRequest::where('user_id', $userId)->get();
        foreach ($reqs as $req) {
            $data = $req->form_data ?? [];
            $data['sr_code'] = $sr;
            $data['gsuite_account'] = $mail;
            if (array_key_exists('plate_number', $data) && $data['plate_number']) {
                $data['plate_number'] = $plate;
            }
            $req->update(['form_data' => $data]);
        }
        $results[] = "user {$userId}: {$reqs->count()} request(s) updated -> {$sr} / {$mail} / {$plate}";
    };
    $apply($fourth->id, '27-00004', '27-00004@g.batstate-u.edu.ph', 'ABC004');
    $apply($fifth->id,  '27-00005', '27-00005@g.batstate-u.edu.ph', 'ABC005');

    $results[] = "DONE — Fourth: 27-00004/ABC004/S26-027, Fifth: 27-00005/ABC005/S26-028";
    return implode("\n", $results);
});
// Guest QR codes are now encrypted and stored in DB — no public route needed
