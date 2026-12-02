<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BlogController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('profile', [AuthController::class, 'profile']);

    Route::middleware('abilities:blogs:create')->group(function (): void {
        Route::post('/blogs', [BlogController::class, 'add']);
    });

    Route::middleware('abilities:blogs:read')->group(function (): void {
        Route::get('/blogs', [BlogController::class, 'browse']);
        Route::get('/blog/{id}', [BlogController::class, 'read']);
    });

    Route::middleware('abilities:blogs:update')->group(function (): void {
        Route::put('/blog/{id}', [BlogController::class, 'edit']);
    });

    Route::middleware('abilities:blogs:delete')->group(function (): void {
        Route::delete('/blog/{id}', [BlogController::class, 'delete']);
    });
});
