<?php

use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API KAYUAH
|--------------------------------------------------------------------------
| Dipakai bersama oleh aplikasi HP Flutter dan website admin desktop.
| Autentikasi token: Laravel Sanctum (header Authorization: Bearer ...).
*/

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Aktivitas milik pengguna sendiri (aplikasi HP)
    Route::get('/activities', [ActivityController::class, 'index']);
    Route::get('/activities/summary', [ActivityController::class, 'summary']);
    Route::post('/activities', [ActivityController::class, 'store']);

    // Rekap semua pengguna (khusus role admin)
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/summary', [AdminController::class, 'summary']);
        Route::get('/activities', [AdminController::class, 'activities']);
        Route::get('/activities/export.csv', [AdminController::class, 'exportCsv']);
        Route::get('/activities/{activity}', [AdminController::class, 'activity']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::get('/users/{user}', [AdminController::class, 'userDetail']);
        Route::get('/messages', [AdminController::class, 'messages']);
        Route::get('/offline-maps', [AdminController::class, 'offlineMaps']);
    });
});
