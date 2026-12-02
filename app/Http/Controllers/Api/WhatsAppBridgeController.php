<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BotSetting;
use App\Models\Sticker;
use App\Models\User;
use App\Support\StickerMetadataValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WhatsAppBridgeController extends Controller
{
    public function generateLinkCode(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->whatsapp_link_code) {
            $user->update([
                'whatsapp_link_code' => 'YUME-'.strtoupper(Str::random(6)),
            ]);
            $user->refresh();
        }

        $setting = BotSetting::current();
        $botPhone = StickerMetadataValidator::normalizeWhatsAppTarget((string) ($setting->bot_phone ?: '6285713150253'))
            ?: '6285713150253';
        $text = rawurlencode("LINK {$user->whatsapp_link_code}");

        return response()->json([
            'link_code' => $user->whatsapp_link_code,
            'bot_phone' => $botPhone,
            'whatsapp_linked' => $user->whatsapp_jid !== null,
            'whatsapp_jid' => $user->whatsapp_jid,
            'wa_link_url' => "https://wa.me/{$botPhone}?text={$text}",
        ]);
    }

    public function linkFromWorker(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'jid' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $code = strtoupper(trim($validated['code']));
        $user = User::where('whatsapp_link_code', $code)->first();

        if (! $user) {
            return response()->json([
                'ok' => false,
                'message' => 'Kode tautan tidak ditemukan.',
            ], 404);
        }

        $user->update([
            'whatsapp_jid' => trim($validated['jid']),
            'phone_number' => $validated['phone'] ?: $user->phone_number,
            'whatsapp_linked_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'user_name' => $user->name,
            'whatsapp_jid' => $user->whatsapp_jid,
        ]);
    }

    public function claimStickerByCode(string $code): JsonResponse
    {
        $normalized = strtoupper(trim($code));
        $sticker = Sticker::where('share_code', $normalized)->first();

        if (! $sticker) {
            return response()->json([
                'ok' => false,
                'message' => "Stiker dengan kode {$normalized} tidak ditemukan.",
            ], 404);
        }

        $disk = Storage::disk('public');
        $imageBase64 = $disk->exists($sticker->image_path)
            ? base64_encode((string) $disk->get($sticker->image_path))
            : null;
        $audioBase64 = ($sticker->audio_path && $disk->exists($sticker->audio_path))
            ? base64_encode((string) $disk->get($sticker->audio_path))
            : null;

        return response()->json([
            'ok' => true,
            'sticker_id' => $sticker->id,
            'share_code' => $sticker->share_code,
            'title' => $sticker->title,
            'pack_name' => $sticker->pack_name,
            'author_name' => $sticker->author_name,
            'emojis' => $sticker->emojis ?? [],
            'sticker_type' => $sticker->sticker_type,
            'image_base64' => $imageBase64,
            'audio_base64' => $audioBase64,
        ]);
    }
}
