<?php

use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\VehicleLogController;
use App\Http\Controllers\Guard\ScanQrController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — ang "telepono" ng website
|--------------------------------------------------------------------------
|
| Ito ang mga endpoint na tinatawag ng PI KIOSK at ng LAGDA-YOLO.
| Hindi ito para sa browser (walang session/CSRF) — para ito sa
| machine-to-machine communication, kaya lahat ay may token auth.
|
| Lahat ng routes dito ay dumadaan sa `yolo.token` middleware:
| ang bawat request ay dapat may ?token=... na kapareho ng
| config('app.yolo_api_token') — kung hindi, 401 Unauthorized.
|
*/

// Ang group na ito ay naka-protect ng YOLO token.
Route::middleware('yolo.token')->group(function () {

    // ===== LAGDA-YOLO endpoints (camera detection) =====
    // GET  /api/student/recent-scans      — "may estudyanteng kakascan lang ba?"
    Route::get('/student/recent-scans', [VehicleLogController::class, 'recentScan']);

    // POST /api/student/vehicle-log       — "may sumunod na compliant — i-log"
    Route::post('/student/vehicle-log', [VehicleLogController::class, 'storeLog']);

    // POST /api/student/vehicle-violation — "may lumabag — i-log + evidence"
    Route::post('/student/vehicle-violation', [VehicleLogController::class, 'storeViolation']);

    // POST /api/verify-qr                 — "i-verify mo ang QR na ito" (Pi online fallback)
    Route::post('/verify-qr', [ScanQrController::class, 'apiLookup']);

    // ===== Pi kiosk sync endpoints =====
    // GET  /api/sync/students?since=...   — "i-download ko ang students + vehicles"
    Route::get('/sync/students', [SyncController::class, 'students']);

    // POST /api/sync/entries              — "i-upload ko ang mga offline entries"
    Route::post('/sync/entries', [SyncController::class, 'storeEntries']);

    // GET  /api/sync/health               — "online ka ba?" (connectivity check)
    Route::get('/sync/health', [SyncController::class, 'health']);
});
