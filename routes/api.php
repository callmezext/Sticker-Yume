<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StickerController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('profile', [AuthController::class, 'profile']);

    Route::middleware('abilities:stickers:create')->group(function (): void {
        Route::post('/stickers', [StickerController::class, 'add']);
    });

    Route::middleware('abilities:stickers:read')->group(function (): void {
        Route::get('/stickers', [StickerController::class, 'browse']);
        Route::get('/stickers/{id}', [StickerController::class, 'read']);
    });

    Route::middleware('abilities:stickers:update')->group(function (): void {
        Route::put('/stickers/{id}', [StickerController::class, 'edit']);
    });

    Route::middleware('abilities:stickers:delete')->group(function (): void {
        Route::delete('/stickers/{id}', [StickerController::class, 'delete']);
    });

    Route::middleware('abilities:stickers:send')->group(function (): void {
        Route::post('/stickers/{id}/send-whatsapp', [StickerController::class, 'sendWhatsApp']);
    });
});
