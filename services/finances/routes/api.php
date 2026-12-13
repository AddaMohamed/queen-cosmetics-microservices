<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

// Routes /api/* (mêmes URL que le projet actuel, voir contracts/openapi/finances.yaml).
Route::middleware('role:admin')->prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/finances', [FinanceController::class, 'index']);
});
