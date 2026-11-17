<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierApiController;
use App\Http\Controllers\Api\DashboardApiController;
use App\Http\Controllers\Api\ExceptionApiController;
use App\Http\Controllers\Api\LocationApiController;
use App\Http\Controllers\Api\NotificationApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use App\Http\Controllers\Api\TrackingApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — CargoTrace
|--------------------------------------------------------------------------
*/

// Public Authentication Endpoints (Throttled for brute-force protection, Slide 16)
Route::middleware('throttle:login')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected Endpoints (Requires Sanctum Token & Rate Limited, Slide 12 & 16)
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Shipments (Slide 12: GET, POST, GET {id}, PUT/PATCH {id}, DELETE {id})
    Route::get('/shipments', [ShipmentApiController::class, 'index']);
    Route::post('/shipments', [ShipmentApiController::class, 'store']);
    Route::get('/shipments/{shipment}', [ShipmentApiController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{shipment}', [ShipmentApiController::class, 'update']);
    Route::delete('/shipments/{shipment}', [ShipmentApiController::class, 'destroy']);
    Route::post('/shipments/{shipment}/transition', [ShipmentApiController::class, 'transition']);
    Route::patch('/shipments/{shipment}/eta', [ShipmentApiController::class, 'updateEta']);
    Route::get('/shipments/{shipment}/map-data', [ShipmentApiController::class, 'mapData']);
    Route::get('/shipments/{shipment}/weather', [ShipmentApiController::class, 'weather']);

    // Tracking Events (Slide 07 & Slide 12: GET tracking, POST tracking)
    Route::get('/shipments/{shipment}/tracking', [TrackingApiController::class, 'index']);
    Route::post('/shipments/{shipment}/tracking', [TrackingApiController::class, 'store']);

    // Exceptions (Slide 08 & Slide 12: GET exceptions, POST exceptions, PATCH exceptions/{id})
    Route::get('/shipments/{shipment}/exceptions', [ExceptionApiController::class, 'index']);
    Route::post('/shipments/{shipment}/exceptions', [ExceptionApiController::class, 'store']);
    Route::patch('/exceptions/{exception}', [ExceptionApiController::class, 'update']);

    // Dashboard Metrics (Slide 10)
    Route::get('/dashboard/metrics', [DashboardApiController::class, 'metrics']);

    // In-App Notifications (Slide 10)
    Route::get('/notifications', [NotificationApiController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [NotificationApiController::class, 'markAsRead']);
    Route::post('/notifications/mark-all-read', [NotificationApiController::class, 'markAllAsRead']);

    // Carriers (Slide 12: GET, POST)
    Route::get('/carriers', [CarrierApiController::class, 'index']);
    Route::post('/carriers', [CarrierApiController::class, 'store']);

    // Locations (Slide 12: GET, POST)
    Route::get('/locations', [LocationApiController::class, 'index']);
    Route::post('/locations', [LocationApiController::class, 'store']);
});
