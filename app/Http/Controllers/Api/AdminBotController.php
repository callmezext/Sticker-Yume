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
            'bot_phone' => isset($validated['bot_phone']) ? preg_replace('/\D+/', '', (string) $validated['bot_phone']) : $setting->bot_phone,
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

        $workerUrl = trim((string) ($setting->worker_url ?: config('services.whatsapp_worker.url') ?: 'http://127.0.0.1:4010'));

        if (! $setting->bot_enabled || $setting->worker_url !== $workerUrl) {
            $setting->update([
                'bot_enabled' => true,
                'worker_url' => $workerUrl,
            ]);
            $setting->refresh();
        }

        try {
            $response = Http::timeout(6)->post(rtrim($workerUrl, '/').'/connect');
            if ($response->successful()) {
                $body = $response->json();
                $status = is_string($body['status'] ?? null) ? $body['status'] : 'connected';
                $rawUserId = (string) ($body['user']['id'] ?? '');
                $detectedPhone = $rawUserId !== '' ? preg_replace('/[:@].*/', '', $rawUserId) : null;

                $setting->update([
                    'connection_status' => $status,
                    'bot_phone' => $detectedPhone ?: $setting->bot_phone,
                    'last_connected_at' => $status === 'connected' ? now() : $setting->last_connected_at,
                ]);

                return response()->json([
                    'message' => isset($body['qr']) && $body['qr'] ? 'Scan QR Code dengan WhatsApp di HP Anda.' : 'Terhubung dengan worker WhatsApp.',
                    'qr' => $body['qr'] ?? null,
                    'user' => $body['user'] ?? null,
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
                'message' => 'Tidak dapat menjangkau worker di '.$workerUrl.'. Pastikan service wa-worker sedang berjalan.',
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
            'bot_phone' => $setting->bot_phone ?? '6285713150253',
            'bot_enabled' => $setting->bot_enabled,
            'worker_url' => $setting->worker_url ?? '',
            'max_duration_seconds' => $setting->max_duration_seconds,
            'allow_public_gallery' => $setting->allow_public_gallery,
            'connection_status' => $setting->connection_status,
            'last_connected_at' => $setting->last_connected_at?->toIso8601String(),
        ];
    }
}
