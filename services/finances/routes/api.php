<?php

use App\Http\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

// Routes /api/* (mêmes URL que le projet actuel, voir contracts/openapi/finances.yaml).
// /api/admin/dashboard arrive avec la tâche C8.
Route::middleware('role:admin')->prefix('admin')->group(function () {
    Route::get('/finances', [FinanceController::class, 'index']);
});
