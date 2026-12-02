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
     * Store and convert uploaded image/GIF/5s-video into 512x512 WebP when possible.
     *
     * @return array{path: string, mime_type: string, file_size: int, sticker_type: string}
     */
    public function storeImage(UploadedFile $image, bool $hasAudio, string $aspectMode = 'square'): array
    {
        $disk = Storage::disk('public');
        $sourceMime = $image->getMimeType() ?: 'image/png';
        $isVideo = str_starts_with(strtolower($sourceMime), 'video/');
        $stickerType = StickerMetadataValidator::detectStickerType($sourceMime, $hasAudio);
        $uuid = Str::uuid()->toString();

        if (! app()->runningUnitTests() && $this->convertMediaToWebp($image, $uuid, $disk->path('stickers/images'), $isVideo, $aspectMode)) {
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
     * Store and optionally trim/convert uploaded audio (or extracted video audio) to <= 5s Opus OGG.
     *
     * @return array{path: string, duration_ms: int}
     */
    public function storeAudio(UploadedFile $audio, ?int $declaredDurationMs = null): array
    {
        $disk = Storage::disk('public');
        $uuid = Str::uuid()->toString();
        $durationMs = min($declaredDurationMs ?? 5000, StickerMetadataValidator::MAX_AUDIO_DURATION_MS);

        if (! app()->runningUnitTests() && $this->convertAudioToOpus($audio->getRealPath() ?: '', $uuid, $disk->path('stickers/audio'))) {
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

    /**
     * Attempt to extract audio track from an uploaded 5s video when user left audio optional.
     *
     * @return array{path: string, duration_ms: int}|null
     */
    public function extractAudioFromVideo(UploadedFile $video): ?array
    {
        $sourceMime = strtolower((string) $video->getMimeType());
        if (! str_starts_with($sourceMime, 'video/') || app()->runningUnitTests()) {
            return null;
        }

        $sourcePath = $video->getRealPath();
        if (! $sourcePath) {
            return null;
        }

        $disk = Storage::disk('public');
        $uuid = Str::uuid()->toString();

        if (! $this->convertAudioToOpus($sourcePath, $uuid, $disk->path('stickers/audio'))) {
            return null;
        }

        return [
            'path' => "stickers/audio/{$uuid}.ogg",
            'duration_ms' => StickerMetadataValidator::MAX_AUDIO_DURATION_MS,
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

    private function convertMediaToWebp(UploadedFile $media, string $uuid, string $targetDir, bool $isVideo, string $aspectMode = 'square'): bool
    {
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $sourcePath = $media->getRealPath();
        if (! $sourcePath) {
            return false;
        }

        $targetPath = $targetDir.DIRECTORY_SEPARATOR."{$uuid}.webp";
        $scaleFilter = $aspectMode === 'original'
            ? "scale='if(gt(iw,ih),min(512,iw),-2)':'if(gt(iw,ih),-2,min(512,ih))'"
            : 'scale=512:512:force_original_aspect_ratio=decrease,pad=512:512:(ow-iw)/2:(oh-ih)/2:color=0x00000000';
        $filter = $isVideo
            ? "fps=12,{$scaleFilter}"
            : $scaleFilter;

        $args = ['ffmpeg', '-y', '-i', $sourcePath];
        if ($isVideo) {
            $args[] = '-t';
            $args[] = '5';
        }
        array_push(
            $args,
            '-vf',
            $filter,
            '-vcodec',
            'libwebp',
            '-lossless',
            '0',
            '-q:v',
            '75',
            '-loop',
            '0',
            '-an',
            $targetPath
        );

        $result = Process::timeout(20)->run($args);

        return $result->successful() && is_file($targetPath) && filesize($targetPath) > 0;
    }

    private function convertAudioToOpus(string $sourcePath, string $uuid, string $targetDir): bool
    {
        if ($sourcePath === '') {
            return false;
        }

        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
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
            '-ac',
            '1',
            '-ar',
            '48000',
            '-avoid_negative_ts',
            'make_zero',
            $targetPath,
        ]);

        return $result->successful() && is_file($targetPath) && filesize($targetPath) > 0;
    }
}
