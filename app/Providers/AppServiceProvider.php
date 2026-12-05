<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('sticker-create', function (Request $request) {
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perMinute(10)->by($key)->response(function () {
                return response()->json([
                    'message' => 'Terlalu banyak permintaan pembuatan stiker. Tunggu sebentar lalu coba lagi.',
                ], 429);
            });
        });

        RateLimiter::for('sticker-send', function (Request $request) {
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perMinute(6)->by($key)->response(function () {
                return response()->json([
                    'message' => 'Batas kirim ke WhatsApp tercapai (maks 6x/menit). Gunakan tombol Ambil di WA atau tunggu sebentar.',
                ], 429);
            });
        });
    }
}
