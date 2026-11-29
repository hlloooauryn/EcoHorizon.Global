<?php

use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\ShipmentApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| EcoHorizon Global REST API Routes
| Sanctum-secured endpoints for multimodal shipment, tracking, and telemetry.
|--------------------------------------------------------------------------
*/

Route::get('/health', function () {
    return response()->json([
        'status' => 'operational',
        'platform' => 'EcoHorizon Global REST API',
        'emissions_engine' => 'GLEC Framework v3.0 Active',
        'timestamp' => now()->toIso8601String(),
    ]);
});

// =========================================================================
// 1. Primary REST API Endpoints
// =========================================================================

// Authentication
Route::post('/register', [AuthApiController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:15,1');

// Public Tracking & Reference Lookup
Route::get('/track/{tracking_number}', [ShipmentApiController::class, 'publicTrack']);
Route::get('/locations', [ShipmentApiController::class, 'locations']);
Route::get('/carriers', [ShipmentApiController::class, 'carriers']);

// Protected Endpoints via Laravel Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/user', [AuthApiController::class, 'me']);

    Route::get('/shipments', [ShipmentApiController::class, 'index']);
    Route::post('/shipments', [ShipmentApiController::class, 'store']);
    Route::get('/shipments/{id}', [ShipmentApiController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{id}', [ShipmentApiController::class, 'update']);
    Route::delete('/shipments/{id}', [ShipmentApiController::class, 'destroy']);

    Route::get('/shipments/{id}/tracking', [ShipmentApiController::class, 'tracking']);
    Route::post('/shipments/{id}/tracking', [ShipmentApiController::class, 'addTracking']);

    Route::post('/carriers', [ShipmentApiController::class, 'storeCarrier']);
    Route::post('/locations', [ShipmentApiController::class, 'storeLocation']);

    Route::get('/shipments/{id}/exceptions', [ShipmentApiController::class, 'getExceptions']);
    Route::post('/shipments/{id}/exceptions', [ShipmentApiController::class, 'addException']);
    Route::patch('/exceptions/{id}', [ShipmentApiController::class, 'patchException']);
});

// =========================================================================
// 2. Versioned API Namespace (/api/v1)
// =========================================================================
Route::prefix('v1')->group(function () {
    Route::post('/auth/register', [AuthApiController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/auth/login', [AuthApiController::class, 'login'])->middleware('throttle:15,1');
    Route::get('/track/{tracking_number}', [ShipmentApiController::class, 'publicTrack']);
    Route::get('/reference/service-levels', [ShipmentApiController::class, 'serviceLevels']);
    Route::get('/reference/locations', [ShipmentApiController::class, 'locations']);
    Route::get('/reference/emission-factors', [ShipmentApiController::class, 'factors']);
    Route::get('/reference/carriers', [ShipmentApiController::class, 'carriers']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthApiController::class, 'logout']);
        Route::get('/auth/me', [AuthApiController::class, 'me']);

        Route::get('/shipments', [ShipmentApiController::class, 'index']);
        Route::post('/shipments', [ShipmentApiController::class, 'store']);
        Route::get('/shipments/{tracking_number}', [ShipmentApiController::class, 'show']);
        Route::match(['put', 'patch'], '/shipments/{tracking_number}', [ShipmentApiController::class, 'update']);
        Route::delete('/shipments/{tracking_number}', [ShipmentApiController::class, 'destroy']);
        Route::get('/shipments/{tracking_number}/events', [ShipmentApiController::class, 'events']);
        Route::post('/shipments/{tracking_number}/events', [ShipmentApiController::class, 'recordEvent']);
        Route::get('/shipments/{tracking_number}/exceptions', [ShipmentApiController::class, 'exceptions']);
        Route::post('/shipments/{tracking_number}/exceptions', [ShipmentApiController::class, 'addException']);
        Route::get('/shipments/{tracking_number}/emissions', [ShipmentApiController::class, 'emissions']);

        Route::patch('/exceptions/{id}', [ShipmentApiController::class, 'patchException']);
    });
});
