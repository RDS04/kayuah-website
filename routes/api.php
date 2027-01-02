<?php

use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MobileApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API KAYUAH
|--------------------------------------------------------------------------
| Dipakai bersama oleh aplikasi HP Flutter dan website admin desktop.
| Autentikasi token: Laravel Sanctum (header Authorization: Bearer ...).
*/

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/signup', [MobileApiController::class, 'signup']);
    Route::post('/login', [MobileApiController::class, 'login']);
    Route::post('/auth/google/exchange', [MobileApiController::class, 'googleExchange']);
});

Route::get('/auth/google/callback', [MobileApiController::class, 'googleCallback']);
Route::get('/auth/google/status', [MobileApiController::class, 'googleStatus'])->middleware('throttle:60,1');

Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/logout', [MobileApiController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Endpoint aplikasi HP Flutter (`kayuh`) — wajib Bearer token Sanctum & terikat ke user login
    Route::get('/activities', [MobileApiController::class, 'activitiesIndex']);
    Route::post('/activities', [MobileApiController::class, 'activitiesStore']);
    Route::delete('/activities', [MobileApiController::class, 'activitiesDestroy']);
    Route::get('/offline-maps', [MobileApiController::class, 'offlineMapsIndex']);
    Route::post('/offline-maps', [MobileApiController::class, 'offlineMapsStore']);
    Route::delete('/offline-maps', [MobileApiController::class, 'offlineMapsDestroy']);
    Route::get('/profile/follows', [MobileApiController::class, 'profileFollows']);
    Route::post('/profile/follow', [MobileApiController::class, 'profileFollowToggle']);
    Route::get('/messages', [MobileApiController::class, 'messagesIndex']);
    Route::post('/messages', [MobileApiController::class, 'messagesStore']);
    Route::post('/messages/read', [MobileApiController::class, 'messagesRead']);
    Route::post('/web-sso-token', [MobileApiController::class, 'webSsoToken']);

    // Ringkasan aktivitas (Sanctum)
    Route::get('/activities/summary', [ActivityController::class, 'summary']);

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
        Route::get('/landing-slides', [AdminController::class, 'landingSlides']);
        Route::post('/landing-slides', [AdminController::class, 'storeLandingSlide']);
        Route::delete('/landing-slides/{id}', [AdminController::class, 'destroyLandingSlide']);
        Route::get('/feedbacks', [AdminController::class, 'feedbacks']);
        Route::delete('/feedbacks/{id}', [AdminController::class, 'destroyFeedback']);
    });
});
