<?php

use App\Http\Controllers\Api\VehicleLogController;
use App\Http\Controllers\Guard\ScanQrController;
use Illuminate\Support\Facades\Route;

Route::middleware('yolo.token')->group(function () {
    Route::get('/student/recent-scans', [VehicleLogController::class, 'recentScan']);
    Route::post('/student/vehicle-log', [VehicleLogController::class, 'storeLog']);
    Route::post('/student/vehicle-violation', [VehicleLogController::class, 'storeViolation']);
    Route::post('/verify-qr', [ScanQrController::class, 'apiLookup']);
});
