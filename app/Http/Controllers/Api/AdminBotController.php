<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateBotSettingsRequest;
use App\Models\BotSetting;
use App\Models\Sticker;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Throwable;

class AdminBotController extends Controller
{
    public function status(): JsonResponse
    {
        $setting = BotSetting::current();

        return response()->json([
            'data' => $this->formatSetting($setting),
            'stats' => [
                'total_users' => User::count(),
                'total_stickers' => Sticker::count(),
            ],
        ]);
    }

    public function update(UpdateBotSettingsRequest $request): JsonResponse
    {
        $setting = BotSetting::current();
        $validated = $request->validated();

        $setting->update([
            'bot_name' => trim($validated['bot_name']),
            'worker_url' => isset($validated['worker_url']) ? trim((string) $validated['worker_url']) : null,
            'max_duration_seconds' => (int) $validated['max_duration_seconds'],
            'allow_public_gallery' => (bool) $validated['allow_public_gallery'],
        ]);

        return response()->json([
            'message' => 'Pengaturan bot WhatsApp berhasil diperbarui.',
            'data' => $this->formatSetting($setting->fresh()),
        ]);
    }

    public function toggle(): JsonResponse
    {
        $setting = BotSetting::current();
        $nextState = ! $setting->bot_enabled;

        $setting->update([
            'bot_enabled' => $nextState,
            'connection_status' => $nextState ? ($setting->worker_url ? 'connecting' : 'standby') : 'disconnected',
            'last_connected_at' => $nextState ? now() : $setting->last_connected_at,
        ]);

        return response()->json([
            'message' => $nextState ? 'Bot WhatsApp diaktifkan.' : 'Bot WhatsApp dimatikan.',
            'data' => $this->formatSetting($setting->fresh()),
        ]);
    }

    public function connect(): JsonResponse
    {
        $setting = BotSetting::current();

        if (! $setting->bot_enabled) {
            return response()->json([
                'message' => 'Nyalakan status bot terlebih dahulu sebelum menghubungkan worker.',
                'data' => $this->formatSetting($setting),
            ], 422);
        }

        $workerUrl = trim((string) $setting->worker_url);
        if ($workerUrl === '') {
            return response()->json([
                'message' => 'Isi URL Worker (ourin-baileys) terlebih dahulu di pengaturan bot.',
                'data' => $this->formatSetting($setting),
            ], 422);
        }

        try {
            $response = Http::timeout(6)->post(rtrim($workerUrl, '/').'/connect');
            if ($response->successful()) {
                $body = $response->json();
                $status = is_string($body['status'] ?? null) ? $body['status'] : 'connected';
                $setting->update([
                    'connection_status' => $status,
                    'last_connected_at' => now(),
                ]);

                return response()->json([
                    'message' => 'Terhubung dengan worker ourin-baileys.',
                    'qr' => $body['qr'] ?? null,
                    'data' => $this->formatSetting($setting->fresh()),
                ]);
            }

            $setting->update(['connection_status' => 'error']);

            return response()->json([
                'message' => 'Worker merespons dengan status HTTP '.$response->status().'.',
                'data' => $this->formatSetting($setting->fresh()),
            ], 502);
        } catch (Throwable) {
            $setting->update(['connection_status' => 'unreachable']);

            return response()->json([
                'message' => 'Tidak dapat menjangkau worker di '.$workerUrl.'. Pastikan service ourin-baileys sedang berjalan.',
                'data' => $this->formatSetting($setting->fresh()),
            ], 502);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSetting(BotSetting $setting): array
    {
        return [
            'bot_name' => $setting->bot_name,
            'bot_enabled' => $setting->bot_enabled,
            'worker_url' => $setting->worker_url ?? '',
            'max_duration_seconds' => $setting->max_duration_seconds,
            'allow_public_gallery' => $setting->allow_public_gallery,
            'connection_status' => $setting->connection_status,
            'last_connected_at' => $setting->last_connected_at?->toIso8601String(),
        ];
    }
}
