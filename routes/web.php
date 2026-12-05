<?php

use App\Models\BotSetting;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $setting = BotSetting::current();

    return view('welcome', [
        'maxDurationSeconds' => $setting->maxDurationSeconds(),
        'botPhone' => \App\Support\StickerMetadataValidator::normalizeWhatsAppTarget((string) ($setting->bot_phone ?: '6285713150253')) ?: '6285713150253',
    ]);
});
