<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Middleware\EnsurePasswordChanged;

// Registrasi dan login pelanggan
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    // Ganti password
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // Akses data pengguna
    Route::get('/user', function (Request $request) {
        return $request->user();
    })->middleware(EnsurePasswordChanged::class);

    // Daftar menu
    Route::get('/menus', [MenuController::class, 'index'])
        ->middleware(EnsurePasswordChanged::class);

    // Riwayat pesanan
    Route::get('/orders', [OrderController::class, 'index'])
        ->middleware(EnsurePasswordChanged::class);

    // Membuat pesanan
    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware(EnsurePasswordChanged::class);
});
