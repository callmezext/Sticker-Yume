<?php

use App\Http\Controllers\Api\AdminBotController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StickerController;
use App\Http\Controllers\Api\WhatsAppBridgeController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);
Route::post('register/otp', [AuthController::class, 'registerWithOtp']);
Route::post('auth/firebase', [AuthController::class, 'firebaseLogin']);
Route::post('auth/otp/request', [AuthController::class, 'requestOtp']);
Route::post('auth/otp/verify', [AuthController::class, 'verifyOtp']);
Route::post('studio/guest', [StickerController::class, 'createGuest'])->middleware('throttle:sticker-create');
Route::post('studio/guest/send-whatsapp', [StickerController::class, 'sendGuestWhatsApp'])->middleware('throttle:sticker-send');
Route::get('gallery/public', [StickerController::class, 'browsePublic']);
Route::get('gallery/public/{id}', [StickerController::class, 'readPublic']);
Route::post('gallery/public/{id}/send-whatsapp', [StickerController::class, 'sendPublicWhatsApp'])->middleware('throttle:sticker-send');

// Internal WA worker bridge endpoints
Route::post('wa-worker/link', [WhatsAppBridgeController::class, 'linkFromWorker']);
Route::get('wa-worker/sticker/{code}', [WhatsAppBridgeController::class, 'claimStickerByCode']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('profile', [AuthController::class, 'profile']);
    Route::post('whatsapp/link-code', [WhatsAppBridgeController::class, 'generateLinkCode']);

    Route::middleware(['abilities:stickers:create', 'throttle:sticker-create'])->group(function (): void {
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

    Route::middleware(['abilities:stickers:send', 'throttle:sticker-send'])->group(function (): void {
        Route::post('/stickers/{id}/send-whatsapp', [StickerController::class, 'sendWhatsApp']);
    });

    Route::middleware('admin')->prefix('admin')->group(function (): void {
        Route::get('/bot', [AdminBotController::class, 'status']);
        Route::put('/bot', [AdminBotController::class, 'update']);
        Route::post('/bot/toggle', [AdminBotController::class, 'toggle']);
        Route::post('/bot/connect', [AdminBotController::class, 'connect']);
    });
});
