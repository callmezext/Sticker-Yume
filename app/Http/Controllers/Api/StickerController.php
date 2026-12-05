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
use App\Support\UserRoleResolver;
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

    public function browsePublic(Request $request): JsonResponse
    {
        if (! BotSetting::current()->allow_public_gallery) {
            return response()->json(['data' => []]);
        }

        $query = Sticker::with('user:id,name')
            ->where('is_public', true)
            ->latest();

        $this->applyStickerFilters($query, $request);

        $stickers = $query->get()
            ->map(fn (Sticker $sticker): array => $this->formatSticker($sticker, 0))
            ->values();

        return response()->json([
            'data' => $stickers,
        ]);
    }

    public function readPublic(int $id): JsonResponse
    {
        $sticker = Sticker::with('user:id,name')
            ->where('is_public', true)
            ->findOrFail($id);

        return response()->json([
            'message' => 'Detail stiker berhasil ditampilkan',
            'data' => $this->formatSticker($sticker, 0),
        ]);
    }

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

        $this->applyStickerFilters($query, $request);

        $stickers = $query->get()
            ->map(fn (Sticker $sticker): array => $this->formatSticker($sticker, $userId))
            ->values();

        return response()->json([
            'data' => $stickers,
        ]);
    }

    private function applyStickerFilters($query, Request $request): void
    {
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

        $emojis = isset($validated['emojis']) ? trim((string) $validated['emojis']) : null;
        $packName = StickerMetadataValidator::sanitizePackName($validated['pack_name']);
        $authorName = StickerMetadataValidator::DEFAULT_AUTHOR_WATERMARK;

        $this->broadcastStickerToChannel(
            $request,
            $imageResult['path'],
            $audioResult['path'] ?? null,
            $imageResult['sticker_type'],
            $packName,
            $authorName,
            $emojis,
            null
        );

        return response()->json([
            'message' => 'Stiker berhasil dibuat tanpa login (mode tamu).',
            'data' => [
                'guest' => true,
                'title' => trim($validated['title']),
                'pack_name' => $packName,
                'author_name' => $authorName,
                'emojis' => $emojis,
                'sticker_type' => $imageResult['sticker_type'],
                'mime_type' => $imageResult['mime_type'],
                'file_size' => $imageResult['file_size'],
                'audio_duration_ms' => $audioResult['duration_ms'] ?? null,
                'image_path' => $imageResult['path'],
                'audio_path' => $audioResult['path'] ?? null,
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
            'author_name' => $this->resolveAuthorWatermark($request->user(), $validated['author_name'] ?? null),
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

        if ($sticker->is_public) {
            $this->broadcastStickerToChannel(
                $request,
                $sticker->image_path,
                $sticker->audio_path,
                $sticker->sticker_type,
                $sticker->pack_name,
                $sticker->author_name,
                $sticker->emojis,
                $sticker->id
            );
        }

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
        $mediaStartMs = isset($validated['media_start_ms']) ? (int) $validated['media_start_ms'] : null;
        $mediaEndMs = isset($validated['media_end_ms']) ? (int) $validated['media_end_ms'] : null;
        $audioStartMs = isset($validated['audio_start_ms']) ? (int) $validated['audio_start_ms'] : null;
        $audioEndMs = isset($validated['audio_end_ms']) ? (int) $validated['audio_end_ms'] : null;

        $audioResult = $audioFile !== null
            ? $this->mediaProcessor->storeAudio(
                $audioFile,
                isset($validated['audio_duration_ms']) ? (int) $validated['audio_duration_ms'] : null,
                $audioStartMs,
                $audioEndMs
            )
            : $this->mediaProcessor->extractAudioFromVideo($mediaFile, $mediaStartMs, $mediaEndMs);

        $hasAudio = $audioResult !== null;
        $aspectMode = (string) ($validated['aspect_mode'] ?? 'square');
        $imageResult = $this->mediaProcessor->storeImage($mediaFile, $hasAudio, $aspectMode, $mediaStartMs, $mediaEndMs);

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
            'author_name' => $this->resolveAuthorWatermark($request->user(), $validated['author_name'] ?? null),
            'emojis' => isset($validated['emojis']) ? trim((string) $validated['emojis']) : null,
            'is_public' => array_key_exists('is_public', $validated) ? (bool) $validated['is_public'] : $sticker->is_public,
        ]);

        $sticker->load('user:id,name');

        if ($sticker->is_public) {
            $this->broadcastStickerToChannel(
                $request,
                $sticker->image_path,
                $sticker->audio_path,
                $sticker->sticker_type,
                $sticker->pack_name,
                $sticker->author_name,
                $sticker->emojis,
                $sticker->id
            );
        }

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

        return $this->dispatchStickerToWorker(
            $request,
            $rawPhone !== '' ? $target : null,
            $rawPhone === '' ? $linkedJid : null,
            $target,
            $sticker->image_path,
            $sticker->audio_path,
            $sticker->sticker_type,
            $sticker->pack_name,
            $sticker->author_name,
            $sticker->emojis ?? [],
            $sticker->id
        );
    }

    public function sendPublicWhatsApp(int $id, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^(?:\+?62|0)8[0-9]{8,13}$/'],
        ], [
            'phone.required' => 'Nomor WhatsApp tujuan wajib diisi.',
            'phone.regex' => 'Format nomor WhatsApp harus diawali 08 atau 628.',
        ]);

        $sticker = Sticker::where('is_public', true)->findOrFail($id);
        $target = StickerMetadataValidator::normalizeWhatsAppTarget((string) $validated['phone']);

        return $this->dispatchStickerToWorker(
            $request,
            $target,
            null,
            $target,
            $sticker->image_path,
            $sticker->audio_path,
            $sticker->sticker_type,
            $sticker->pack_name,
            $sticker->author_name,
            $sticker->emojis ?? [],
            $sticker->id
        );
    }

    public function sendGuestWhatsApp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^(?:\+?62|0)8[0-9]{8,13}$/'],
            'image_path' => ['required', 'string', 'max:255'],
            'audio_path' => ['nullable', 'string', 'max:255'],
            'sticker_type' => ['nullable', 'string', 'in:static,animated,audio'],
            'pack_name' => ['nullable', 'string', 'max:80'],
            'author_name' => ['nullable', 'string', 'max:80'],
        ], [
            'phone.required' => 'Nomor WhatsApp tujuan wajib diisi.',
            'phone.regex' => 'Format nomor WhatsApp harus diawali 08 atau 628.',
        ]);

        $imagePath = ltrim((string) $validated['image_path'], '/');
        $audioPath = isset($validated['audio_path']) ? ltrim((string) $validated['audio_path'], '/') : null;
        if (str_contains($imagePath, '..') || ! str_starts_with($imagePath, 'stickers/images/')) {
            return response()->json(['message' => 'Path gambar tidak valid.'], 422);
        }
        if ($audioPath !== null && (str_contains($audioPath, '..') || ! str_starts_with($audioPath, 'stickers/audio/'))) {
            return response()->json(['message' => 'Path audio tidak valid.'], 422);
        }

        $target = StickerMetadataValidator::normalizeWhatsAppTarget((string) $validated['phone']);

        return $this->dispatchStickerToWorker(
            $request,
            $target,
            null,
            $target,
            $imagePath,
            $audioPath,
            (string) ($validated['sticker_type'] ?? ($audioPath ? 'audio' : 'static')),
            (string) ($validated['pack_name'] ?? 'Yume Pack'),
            StickerMetadataValidator::DEFAULT_AUTHOR_WATERMARK,
            [],
            null
        );
    }

    /**
     * @param  array<int, string>|string|null  $emojis
     */
    private function dispatchStickerToWorker(
        Request $request,
        ?string $phone,
        ?string $jid,
        ?string $target,
        string $imagePath,
        ?string $audioPath,
        string $stickerType,
        string $packName,
        string $authorName,
        array|string|null $emojis,
        ?int $stickerId
    ): JsonResponse {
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

        $payload = $this->buildWorkerStickerPayload(
            $request,
            $phone,
            $jid,
            $imagePath,
            $audioPath,
            $stickerType,
            $packName,
            $authorName,
            $emojis,
            $stickerId
        );

        $response = Http::timeout(45)->post(rtrim($workerUrl, '/').'/send-sticker', $payload);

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
            'sticker_id' => $stickerId,
        ]);
    }

    /**
     * @param  array<int, string>|string|null  $emojis
     */
    private function broadcastStickerToChannel(
        Request $request,
        string $imagePath,
        ?string $audioPath,
        string $stickerType,
        string $packName,
        string $authorName,
        array|string|null $emojis,
        ?int $stickerId
    ): void {
        $channelJid = trim((string) config('services.whatsapp_worker.channel_jid', ''));
        if ($channelJid === '') {
            return;
        }

        $botSetting = BotSetting::current();
        if (! $botSetting->bot_enabled) {
            return;
        }

        $workerUrl = trim((string) ($botSetting->worker_url ?: config('services.whatsapp_worker.url', '')));
        if ($workerUrl === '') {
            return;
        }

        try {
            $payload = $this->buildWorkerStickerPayload(
                $request,
                null,
                $channelJid,
                $imagePath,
                $audioPath,
                $stickerType,
                $packName,
                $authorName,
                $emojis,
                $stickerId
            );

            $payload['async'] = true;
            Http::timeout(3)->post(rtrim($workerUrl, '/').'/send-sticker', $payload);
        } catch (\Throwable) {
            // Channel broadcast is best-effort and must not fail sticker creation.
        }
    }

    /**
     * @param  array<int, string>|string|null  $emojis
     * @return array<string, mixed>
     */
    private function buildWorkerStickerPayload(
        Request $request,
        ?string $phone,
        ?string $jid,
        string $imagePath,
        ?string $audioPath,
        string $stickerType,
        string $packName,
        string $authorName,
        array|string|null $emojis,
        ?int $stickerId
    ): array {
        $baseUrl = $request->getSchemeAndHttpHost();
        $disk = Storage::disk('public');
        $imageBase64 = $disk->exists($imagePath)
            ? base64_encode((string) $disk->get($imagePath))
            : null;
        $audioBase64 = ($audioPath && $disk->exists($audioPath))
            ? base64_encode((string) $disk->get($audioPath))
            : null;

        return [
            'phone' => $phone,
            'jid' => $jid,
            'sticker_id' => $stickerId,
            'sticker_type' => $stickerType,
            'pack_name' => $packName,
            'author_name' => $authorName,
            'emojis' => $emojis ?? [],
            'image_url' => $baseUrl.Storage::url($imagePath),
            'audio_url' => $audioPath ? $baseUrl.Storage::url($audioPath) : null,
            'image_base64' => $imageBase64,
            'audio_base64' => $audioBase64,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveAuthorWatermark(?\App\Models\User $user, ?string $submittedAuthor): string
    {
        if (UserRoleResolver::isAdmin($user)) {
            $cleaned = trim((string) $submittedAuthor);
            if ($cleaned !== '') {
                return $cleaned;
            }
        }

        return StickerMetadataValidator::DEFAULT_AUTHOR_WATERMARK;
    }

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
