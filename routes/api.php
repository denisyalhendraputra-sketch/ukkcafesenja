<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Middleware\EnsurePasswordChanged;

// Login pelanggan
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    // Ganti password tetap bisa diakses meskipun
    // pelanggan masih menggunakan password sementara.
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    // Logout tetap diperbolehkan.
    Route::post('/logout', [AuthController::class, 'logout']);

    // Akses data pengguna dibatasi sampai password diganti.
    Route::get('/user', function (Request $request) {
        return $request->user();
    })->middleware(EnsurePasswordChanged::class);

});
