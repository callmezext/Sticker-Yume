<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SendStickerRequest;
use App\Http\Requests\Api\StoreStickerRequest;
use App\Http\Requests\Api\UpdateStickerRequest;
use App\Models\BotSetting;
use App\Models\Sticker;
use App\Services\StickerMediaProcessor;
use App\Support\StickerMetadataValidator;
use App\Support\StickerOwnership;
use App\Trait\EnsureOwnerTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StickerController extends Controller
{
    use EnsureOwnerTrait;

    public function __construct(public StickerMediaProcessor $mediaProcessor) {}

    public function browse(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $query = Sticker::with('user:id,name')->latest();

        if ($request->boolean('mine')) {
            $query->where('user_id', $userId);
        } else {
            $query->where(function ($builder) use ($userId): void {
                $builder->where('is_public', true)
                    ->orWhere('user_id', $userId);
            });
        }

        $type = trim((string) $request->query('type', ''));
        if (in_array($type, ['static', 'animated', 'audio'], true)) {
            $query->where('sticker_type', $type);
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('pack_name', 'like', "%{$search}%")
                    ->orWhere('author_name', 'like', "%{$search}%");
            });
        }

        $stickers = $query->get()
            ->map(fn (Sticker $sticker): array => $this->formatSticker($sticker, $userId))
            ->values();

        return response()->json([
            'data' => $stickers,
        ]);
    }

    public function read(int $id, Request $request): JsonResponse
    {
        $sticker = Sticker::with('user:id,name')->findOrFail($id);

        if (! $sticker->is_public) {
            $this->ensureOwner($request, $sticker);
        }

        return response()->json([
            'message' => 'Detail stiker berhasil ditampilkan',
            'data' => $this->formatSticker($sticker, $request->user()->id),
        ]);
    }

    public function createGuest(StoreStickerRequest $request): JsonResponse
    {
        $validated = $request->validated();
        ['audioResult' => $audioResult, 'imageResult' => $imageResult] = $this->processUploadedStickerMedia($request, $validated);

        return response()->json([
            'message' => 'Stiker berhasil dibuat tanpa login (mode tamu).',
            'data' => [
                'guest' => true,
                'title' => trim($validated['title']),
                'pack_name' => StickerMetadataValidator::sanitizePackName($validated['pack_name']),
                'author_name' => trim($validated['author_name']),
                'emojis' => isset($validated['emojis']) ? trim((string) $validated['emojis']) : null,
                'sticker_type' => $imageResult['sticker_type'],
                'mime_type' => $imageResult['mime_type'],
                'file_size' => $imageResult['file_size'],
                'audio_duration_ms' => $audioResult['duration_ms'] ?? null,
                'image_url' => Storage::url($imageResult['path']),
                'audio_url' => isset($audioResult['path']) ? Storage::url($audioResult['path']) : null,
            ],
        ], 201);
    }

    public function add(StoreStickerRequest $request): JsonResponse
    {
        $validated = $request->validated();
        ['audioResult' => $audioResult, 'imageResult' => $imageResult] = $this->processUploadedStickerMedia($request, $validated);

        $sticker = Sticker::create([
            'share_code' => 'STK-'.strtoupper(Str::random(6)),
            'user_id' => $request->user()->id,
            'title' => trim($validated['title']),
            'pack_name' => StickerMetadataValidator::sanitizePackName($validated['pack_name']),
            'author_name' => trim($validated['author_name']),
            'emojis' => isset($validated['emojis']) ? trim((string) $validated['emojis']) : null,
            'sticker_type' => $imageResult['sticker_type'],
            'image_path' => $imageResult['path'],
            'audio_path' => $audioResult['path'] ?? null,
            'audio_duration_ms' => $audioResult['duration_ms'] ?? null,
            'mime_type' => $imageResult['mime_type'],
            'file_size' => $imageResult['file_size'],
            'is_public' => array_key_exists('is_public', $validated) ? (bool) $validated['is_public'] : true,
        ]);

        $sticker->load('user:id,name');

        return response()->json([
            'message' => 'Stiker berhasil dibuat dan disimpan',
            'data' => $this->formatSticker($sticker, $request->user()->id),
        ], 201);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{audioResult: array{path: string, duration_ms: int}|null, imageResult: array{path: string, mime_type: string, file_size: int, sticker_type: string}}
     */
    private function processUploadedStickerMedia(StoreStickerRequest $request, array $validated): array
    {
        $mediaFile = $request->file('image');
        $audioFile = $request->file('audio');

        $audioResult = $audioFile !== null
            ? $this->mediaProcessor->storeAudio($audioFile, isset($validated['audio_duration_ms']) ? (int) $validated['audio_duration_ms'] : null)
            : $this->mediaProcessor->extractAudioFromVideo($mediaFile);

        $hasAudio = $audioResult !== null;
        $imageResult = $this->mediaProcessor->storeImage($mediaFile, $hasAudio);

        return [
            'audioResult' => $audioResult,
            'imageResult' => $imageResult,
        ];
    }

    public function edit(int $id, UpdateStickerRequest $request): JsonResponse
    {
        $sticker = Sticker::findOrFail($id);
        $this->ensureOwner($request, $sticker);

        $validated = $request->validated();
        $sticker->update([
            'title' => trim($validated['title']),
            'pack_name' => StickerMetadataValidator::sanitizePackName($validated['pack_name']),
            'author_name' => trim($validated['author_name']),
            'emojis' => isset($validated['emojis']) ? trim((string) $validated['emojis']) : null,
            'is_public' => array_key_exists('is_public', $validated) ? (bool) $validated['is_public'] : $sticker->is_public,
        ]);

        $sticker->load('user:id,name');

        return response()->json([
            'message' => 'Metadata stiker berhasil diperbarui',
            'data' => $this->formatSticker($sticker, $request->user()->id),
        ]);
    }

    public function delete(int $id, Request $request): JsonResponse
    {
        $sticker = Sticker::findOrFail($id);
        $this->ensureOwner($request, $sticker);

        $this->mediaProcessor->deleteFiles($sticker->image_path, $sticker->audio_path);
        $sticker->delete();

        return response()->json([
            'message' => 'Stiker berhasil dihapus',
        ]);
    }

    public function sendWhatsApp(int $id, SendStickerRequest $request): JsonResponse
    {
        $sticker = Sticker::findOrFail($id);
        $this->ensureOwner($request, $sticker);

        $rawPhone = trim((string) $request->validated('phone'));
        $linkedJid = $request->user()->whatsapp_jid;
        $target = $rawPhone !== ''
            ? StickerMetadataValidator::normalizeWhatsAppTarget($rawPhone)
            : $linkedJid;
        $botSetting = BotSetting::current();

        if (! $botSetting->bot_enabled) {
            return response()->json([
                'message' => 'Bot WhatsApp sedang dimatikan oleh Admin. Unduh file .webp secara langsung dari galeri.',
                'target' => $target,
            ], 503);
        }

        $workerUrl = trim((string) ($botSetting->worker_url ?: config('services.whatsapp_worker.url', '')));

        if ($workerUrl === '') {
            return response()->json([
                'message' => 'Worker WhatsApp (ourin-baileys) belum dikonfigurasi oleh Admin. Unduh file .webp secara langsung dari studio.',
                'target' => $target,
            ], 503);
        }

        $baseUrl = $request->getSchemeAndHttpHost();
        $disk = Storage::disk('public');
        $imageBase64 = $disk->exists($sticker->image_path)
            ? base64_encode((string) $disk->get($sticker->image_path))
            : null;
        $audioBase64 = ($sticker->audio_path && $disk->exists($sticker->audio_path))
            ? base64_encode((string) $disk->get($sticker->audio_path))
            : null;

        $response = Http::timeout(20)->post(rtrim($workerUrl, '/').'/send-sticker', [
            'phone' => $rawPhone !== '' ? $target : null,
            'jid' => $rawPhone === '' ? $linkedJid : null,
            'sticker_id' => $sticker->id,
            'sticker_type' => $sticker->sticker_type,
            'pack_name' => $sticker->pack_name,
            'author_name' => $sticker->author_name,
            'emojis' => $sticker->emojis ?? [],
            'image_url' => $baseUrl.$sticker->imageUrl(),
            'audio_url' => $sticker->audioUrl() ? $baseUrl.$sticker->audioUrl() : null,
            'image_base64' => $imageBase64,
            'audio_base64' => $audioBase64,
        ]);

        if (! $response->successful()) {
            $workerMessage = $response->json('message');

            return response()->json([
                'message' => is_string($workerMessage) && $workerMessage !== ''
                    ? $workerMessage
                    : 'Gagal mengirim stiker melalui worker WhatsApp.',
                'worker_status' => $response->status(),
            ], 502);
        }

        return response()->json([
            'message' => 'Stiker berhasil diteruskan ke worker WhatsApp.',
            'target' => $target,
            'sticker_id' => $sticker->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSticker(Sticker $sticker, int $viewerId): array
    {
        $botPhone = StickerMetadataValidator::normalizeWhatsAppTarget((string) (BotSetting::current()->bot_phone ?: '6285713150253'))
            ?: '6285713150253';
        $shareCode = $sticker->share_code;
        $claimUrl = $shareCode
            ? "https://wa.me/{$botPhone}?text=".rawurlencode("AMBIL {$shareCode}")
            : null;

        return [
            'id' => $sticker->id,
            'share_code' => $shareCode,
            'wa_claim_url' => $claimUrl,
            'user_id' => $sticker->user_id,
            'title' => $sticker->title,
            'pack_name' => $sticker->pack_name,
            'author_name' => $sticker->author_name,
            'emojis' => $sticker->emojis,
            'sticker_type' => $sticker->sticker_type,
            'image_path' => $sticker->image_path,
            'image_url' => $sticker->imageUrl(),
            'audio_path' => $sticker->audio_path,
            'audio_url' => $sticker->audioUrl(),
            'audio_duration_ms' => $sticker->audio_duration_ms,
            'mime_type' => $sticker->mime_type,
            'file_size' => $sticker->file_size,
            'is_public' => $sticker->is_public,
            'is_owner' => StickerOwnership::allows($viewerId, $sticker->user_id),
            'date' => $sticker->created_at?->diffForHumans(),
            'created_at' => $sticker->created_at?->toIso8601String(),
            'user' => [
                'id' => $sticker->user?->id,
                'name' => $sticker->user?->name,
            ],
        ];
    }
}
