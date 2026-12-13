<?php

use App\Http\Controllers\Api\InternalController;
use Illuminate\Support\Facades\Route;

// Jamais exposées par la Gateway ; protégées par X-Service-Token
Route::get('/auth/introspect', [InternalController::class, 'introspect'])->middleware('auth:sanctum');
Route::get('/users/{user}', [InternalController::class, 'user'])->whereNumber('user');
Route::get('/stats', [InternalController::class, 'stats']);
