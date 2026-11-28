<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ShipmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/dashboard', DashboardController::class);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/eligible', [OrderController::class, 'eligible']);
    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::get('/shipments/export', [ShipmentController::class, 'export']);
    Route::post('/shipments', [ShipmentController::class, 'store']);
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show']);
    Route::post('/shipments/{shipment}/refresh', [ShipmentController::class, 'refresh']);
});
