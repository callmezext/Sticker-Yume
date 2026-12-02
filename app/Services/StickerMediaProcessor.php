<?php

namespace App\Services;

use App\Support\StickerMetadataValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StickerMediaProcessor
{
    /**
     * Store and convert uploaded sticker image into 512x512 WebP when possible.
     *
     * @return array{path: string, mime_type: string, file_size: int, sticker_type: string}
     */
    public function storeImage(UploadedFile $image, bool $hasAudio): array
    {
        $disk = Storage::disk('public');
        $sourceMime = $image->getMimeType() ?: 'image/png';
        $stickerType = StickerMetadataValidator::detectStickerType($sourceMime, $hasAudio);
        $uuid = Str::uuid()->toString();

        if (! app()->runningUnitTests() && $this->convertImageToWebp($image, $uuid, $disk->path('stickers/images'))) {
            $relativePath = "stickers/images/{$uuid}.webp";

            return [
                'path' => $relativePath,
                'mime_type' => 'image/webp',
                'file_size' => (int) $disk->size($relativePath),
                'sticker_type' => $stickerType,
            ];
        }

        $ext = strtolower($image->getClientOriginalExtension() ?: 'webp');
        $relativePath = $image->storeAs('stickers/images', "{$uuid}.{$ext}", 'public');

        return [
            'path' => $relativePath,
            'mime_type' => $sourceMime,
            'file_size' => (int) ($image->getSize() ?: 0),
            'sticker_type' => $stickerType,
        ];
    }

    /**
     * Store and optionally trim/convert uploaded audio to <= 5s Opus OGG.
     *
     * @return array{path: string, duration_ms: int}
     */
    public function storeAudio(UploadedFile $audio, ?int $declaredDurationMs = null): array
    {
        $disk = Storage::disk('public');
        $uuid = Str::uuid()->toString();
        $durationMs = min($declaredDurationMs ?? 5000, StickerMetadataValidator::MAX_AUDIO_DURATION_MS);

        if (! app()->runningUnitTests() && $this->convertAudioToOpus($audio, $uuid, $disk->path('stickers/audio'))) {
            return [
                'path' => "stickers/audio/{$uuid}.ogg",
                'duration_ms' => $durationMs,
            ];
        }

        $ext = strtolower($audio->getClientOriginalExtension() ?: 'ogg');
        $relativePath = $audio->storeAs('stickers/audio', "{$uuid}.{$ext}", 'public');

        return [
            'path' => $relativePath,
            'duration_ms' => $durationMs,
        ];
    }

    public function deleteFiles(?string $imagePath, ?string $audioPath): void
    {
        $disk = Storage::disk('public');

        if ($imagePath && $disk->exists($imagePath)) {
            $disk->delete($imagePath);
        }

        if ($audioPath && $disk->exists($audioPath)) {
            $disk->delete($audioPath);
        }
    }

    private function convertImageToWebp(UploadedFile $image, string $uuid, string $targetDir): bool
    {
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $sourcePath = $image->getRealPath();
        if (! $sourcePath) {
            return false;
        }

        $targetPath = $targetDir.DIRECTORY_SEPARATOR."{$uuid}.webp";
        $filter = 'scale=512:512:force_original_aspect_ratio=decrease,pad=512:512:(ow-iw)/2:(oh-ih)/2:color=0x00000000';

        $result = Process::timeout(15)->run([
            'ffmpeg',
            '-y',
            '-i',
            $sourcePath,
            '-vf',
            $filter,
            '-vcodec',
            'libwebp',
            '-lossless',
            '0',
            '-q:v',
            '78',
            '-loop',
            '0',
            '-an',
            $targetPath,
        ]);

        return $result->successful() && is_file($targetPath) && filesize($targetPath) > 0;
    }

    private function convertAudioToOpus(UploadedFile $audio, string $uuid, string $targetDir): bool
    {
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $sourcePath = $audio->getRealPath();
        if (! $sourcePath) {
            return false;
        }

        $targetPath = $targetDir.DIRECTORY_SEPARATOR."{$uuid}.ogg";

        $result = Process::timeout(15)->run([
            'ffmpeg',
            '-y',
            '-i',
            $sourcePath,
            '-t',
            '5',
            '-vn',
            '-c:a',
            'libopus',
            '-b:a',
            '64k',
            $targetPath,
        ]);

        return $result->successful() && is_file($targetPath) && filesize($targetPath) > 0;
    }
}
