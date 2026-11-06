<?php

use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\VehicleLogController;
use App\Http\Controllers\Guard\ScanQrController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — the "telephone" of the website
|--------------------------------------------------------------------------
|
| These are the endpoints called by the PI KIOSK and the LAGDA-YOLO.
| They are not meant for the browser (no session/CSRF) — they are for
| machine-to-machine communication, so everything uses token auth.
|
| All routes here pass through the `yolo.token` middleware:
| each request must carry a ?token=... matching
| config('app.yolo_api_token') — otherwise, 401 Unauthorized.
|
*/

// This group is protected by the YOLO token.
Route::middleware('yolo.token')->group(function () {

    // ===== LAGDA-YOLO endpoints (camera detection) =====
    // GET  /api/student/recent-scans      — "has a student just been scanned?"
    Route::get('/student/recent-scans', [VehicleLogController::class, 'recentScan']);

    // POST /api/student/vehicle-log       — "a compliant vehicle followed — log it"
    Route::post('/student/vehicle-log', [VehicleLogController::class, 'storeLog']);

    // POST /api/student/vehicle-violation — "someone violated — log it + evidence"
    Route::post('/student/vehicle-violation', [VehicleLogController::class, 'storeViolation']);

    // POST /api/verify-qr                 — "verify this QR code" (Pi online fallback)
    Route::post('/verify-qr', [ScanQrController::class, 'apiLookup']);

    // ===== Pi kiosk sync endpoints =====
    // GET  /api/sync/data?since=...       — "download the students + vehicles + guest slots"
    Route::get('/sync/data', [SyncController::class, 'data']);

    // POST /api/sync/entries              — "upload the offline entries"
    Route::post('/sync/entries', [SyncController::class, 'storeEntries']);

    // POST /api/sync/touch                — "touch all records so the Pi re-downloads them"
    Route::post('/sync/touch', [SyncController::class, 'touch']);

    // POST /api/sync/frames               — "upload captured frames from the Pi"
    Route::post('/sync/frames', [SyncController::class, 'storeFrames']);

    // GET  /api/sync/health               — "are you online?" (connectivity check)
    Route::get('/sync/health', [SyncController::class, 'health']);
});
