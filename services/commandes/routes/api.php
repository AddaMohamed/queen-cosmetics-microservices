<?php

use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderManagementController;
use Illuminate\Support\Facades\Route;

// Routes /api/* : contracts/openapi/commandes.yaml (mêmes URL que l'ancien projet)
Route::post('/cart/check', [CartController::class, 'check']);

Route::middleware('role:client')->group(function () {
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/notifications', [OrderController::class, 'notifications']);
    Route::get('/notifications/count', [OrderController::class, 'notificationsCount']);
});

Route::get('/manage/orders', [OrderManagementController::class, 'index'])->middleware('role:responsable_commandes,admin');
Route::patch('/manage/orders/{order}/status', [OrderManagementController::class, 'updateStatus'])
    ->whereNumber('order')->middleware('role:responsable_commandes');
