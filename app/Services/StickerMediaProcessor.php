<?php

namespace App\Services;

use App\Models\BotSetting;
use App\Support\StickerMetadataValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StickerMediaProcessor
{
    private const int MAX_WHATSAPP_WEBP_BYTES = 972800;

    private const int MAX_CONCURRENT_FFMPEG = 2;

    /**
     * Store and convert uploaded image/GIF/short-video into 512x512 WebP when possible.
     *
     * @return array{path: string, mime_type: string, file_size: int, sticker_type: string}
     */
    public function storeImage(
        UploadedFile $image,
        bool $hasAudio,
        string $aspectMode = 'square',
        ?int $startMs = null,
        ?int $endMs = null
    ): array {
        $disk = Storage::disk('public');
        $sourceMime = $image->getMimeType() ?: 'image/png';
        $isVideo = str_starts_with(strtolower($sourceMime), 'video/');
        $stickerType = StickerMetadataValidator::detectStickerType($sourceMime, $hasAudio);
        $uuid = Str::uuid()->toString();
        $maxSeconds = $this->maxDurationSeconds();

        if (! app()->runningUnitTests() && $this->convertMediaToWebp($image, $uuid, $disk->path('stickers/images'), $isVideo, $aspectMode, $maxSeconds, $startMs, $endMs)) {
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
     * Store and trim/convert uploaded audio (or extracted video audio) to <= maxDurationSeconds Opus OGG.
     *
     * @return array{path: string, duration_ms: int}
     */
    public function storeAudio(
        UploadedFile $audio,
        ?int $declaredDurationMs = null,
        ?int $startMs = null,
        ?int $endMs = null
    ): array {
        $disk = Storage::disk('public');
        $uuid = Str::uuid()->toString();
        $maxSeconds = $this->maxDurationSeconds();
        $maxMs = $maxSeconds * 1000;
        $trim = $this->resolveTrimWindow($startMs, $endMs, $maxSeconds);
        $fallbackDurationMs = min($declaredDurationMs ?? $trim['durationMs'], $maxMs);

        if (! app()->runningUnitTests() && $this->convertAudioToOpus($audio->getRealPath() ?: '', $uuid, $disk->path('stickers/audio'), $trim['startSec'], $trim['durationSec'])) {
            $relativePath = "stickers/audio/{$uuid}.ogg";
            $probedMs = $this->probeAudioDurationMs($disk->path($relativePath), $maxMs);

            return [
                'path' => $relativePath,
                'duration_ms' => $probedMs ?? $fallbackDurationMs,
            ];
        }

        $ext = strtolower($audio->getClientOriginalExtension() ?: 'ogg');
        $relativePath = $audio->storeAs('stickers/audio', "{$uuid}.{$ext}", 'public');

        return [
            'path' => $relativePath,
            'duration_ms' => $fallbackDurationMs,
        ];
    }

    /**
     * Attempt to extract audio track from an uploaded video when user left audio optional.
     *
     * @return array{path: string, duration_ms: int}|null
     */
    public function extractAudioFromVideo(UploadedFile $video, ?int $startMs = null, ?int $endMs = null): ?array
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
        $maxSeconds = $this->maxDurationSeconds();
        $maxMs = $maxSeconds * 1000;
        $trim = $this->resolveTrimWindow($startMs, $endMs, $maxSeconds);

        if (! $this->convertAudioToOpus($sourcePath, $uuid, $disk->path('stickers/audio'), $trim['startSec'], $trim['durationSec'])) {
            return null;
        }

        $relativePath = "stickers/audio/{$uuid}.ogg";
        $probedMs = $this->probeAudioDurationMs($disk->path($relativePath), $maxMs);

        return [
            'path' => $relativePath,
            'duration_ms' => $probedMs ?? $trim['durationMs'],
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

    private function maxDurationSeconds(): int
    {
        return BotSetting::current()->maxDurationSeconds();
    }

    /**
     * @return array{startSec: float, durationSec: float, durationMs: int}
     */
    private function resolveTrimWindow(?int $startMs, ?int $endMs, int $maxSeconds): array
    {
        $maxMs = $maxSeconds * 1000;
        $safeStartMs = max(0, $startMs ?? 0);
        $durationMs = ($endMs !== null && $endMs > $safeStartMs)
            ? min($endMs - $safeStartMs, $maxMs)
            : $maxMs;
        $durationMs = max(200, $durationMs);

        return [
            'startSec' => round($safeStartMs / 1000, 3),
            'durationSec' => round($durationMs / 1000, 3),
            'durationMs' => $durationMs,
        ];
    }

    private function convertMediaToWebp(
        UploadedFile $media,
        string $uuid,
        string $targetDir,
        bool $isVideo,
        string $aspectMode = 'square',
        int $maxSeconds = StickerMetadataValidator::DEFAULT_MAX_DURATION_SECONDS,
        ?int $startMs = null,
        ?int $endMs = null
    ): bool {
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
        $trim = $this->resolveTrimWindow($startMs, $endMs, $maxSeconds);

        return $this->withFfmpegSlot(function () use ($sourcePath, $targetPath, $targetDir, $uuid, $scaleFilter, $isVideo, $trim): bool {
            $ok = $this->runWebpEncode($sourcePath, $targetPath, $scaleFilter, $isVideo, $trim['startSec'], $trim['durationSec'], 12, 75);
            if (! $ok) {
                return false;
            }

            // Keep animated video WebP stickers compact for WhatsApp delivery limits.
            if ($isVideo && filesize($targetPath) > self::MAX_WHATSAPP_WEBP_BYTES) {
                foreach ([[10, 52], [8, 40]] as [$fps, $quality]) {
                    $retryPath = $targetDir.DIRECTORY_SEPARATOR."{$uuid}-opt.webp";
                    if ($this->runWebpEncode($sourcePath, $retryPath, $scaleFilter, true, $trim['startSec'], $trim['durationSec'], $fps, $quality)) {
                        if (filesize($retryPath) < filesize($targetPath)) {
                            rename($retryPath, $targetPath);
                        } else {
                            @unlink($retryPath);
                        }
                    }
                    if (filesize($targetPath) <= self::MAX_WHATSAPP_WEBP_BYTES) {
                        break;
                    }
                }
            }

            return is_file($targetPath) && filesize($targetPath) > 0;
        });
    }

    private function runWebpEncode(
        string $sourcePath,
        string $targetPath,
        string $scaleFilter,
        bool $isVideo,
        float $startSec,
        float $durationSec,
        int $fps,
        int $quality
    ): bool {
        $filter = $isVideo ? "fps={$fps},{$scaleFilter}" : $scaleFilter;

        $args = ['ffmpeg', '-y'];
        if ($isVideo && $startSec > 0) {
            $args[] = '-ss';
            $args[] = number_format($startSec, 3, '.', '');
        }
        $args[] = '-i';
        $args[] = $sourcePath;
        if ($isVideo) {
            $args[] = '-t';
            $args[] = number_format($durationSec, 3, '.', '');
        }
        array_push(
            $args,
            '-vf',
            $filter,
            '-vcodec',
            'libwebp',
            '-lossless',
            '0',
            '-compression_level',
            '6',
            '-q:v',
            (string) $quality,
            '-loop',
            '0',
            '-an',
            $targetPath
        );

        $result = Process::timeout(45)->run($args);

        return $result->successful() && is_file($targetPath) && filesize($targetPath) > 0;
    }

    private function convertAudioToOpus(
        string $sourcePath,
        string $uuid,
        string $targetDir,
        float $startSec,
        float $durationSec
    ): bool {
        if ($sourcePath === '') {
            return false;
        }

        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $targetPath = $targetDir.DIRECTORY_SEPARATOR."{$uuid}.ogg";

        return $this->withFfmpegSlot(function () use ($sourcePath, $startSec, $durationSec, $targetPath): bool {
            $args = ['ffmpeg', '-y'];
            if ($startSec > 0) {
                $args[] = '-ss';
                $args[] = number_format($startSec, 3, '.', '');
            }
            array_push(
                $args,
                '-i',
                $sourcePath,
                '-t',
                number_format($durationSec, 3, '.', ''),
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
                $targetPath
            );

            $result = Process::timeout(25)->run($args);

            return $result->successful() && is_file($targetPath) && filesize($targetPath) > 0;
        });
    }

    /**
     * Limit concurrent FFmpeg processes on 2-core servers using non-blocking then blocking flock slots.
     */
    private function withFfmpegSlot(callable $callback): bool
    {
        $lockDir = storage_path('app/locks');
        if (! is_dir($lockDir)) {
            @mkdir($lockDir, 0775, true);
        }

        $handles = [];
        $acquired = null;

        for ($i = 0; $i < self::MAX_CONCURRENT_FFMPEG; $i++) {
            $fh = @fopen($lockDir.DIRECTORY_SEPARATOR."ffmpeg-slot-{$i}.lock", 'c');
            if ($fh !== false) {
                $handles[$i] = $fh;
                if (@flock($fh, LOCK_EX | LOCK_NB)) {
                    $acquired = $fh;
                    break;
                }
            }
        }

        if ($acquired === null && $handles !== []) {
            $chosen = $handles[array_rand($handles)];
            @flock($chosen, LOCK_EX);
            $acquired = $chosen;
        }

        try {
            return (bool) $callback();
        } finally {
            if ($acquired !== null) {
                @flock($acquired, LOCK_UN);
            }
            foreach ($handles as $fh) {
                @fclose($fh);
            }
        }
    }

    private function probeAudioDurationMs(string $filePath, int $maxMs): ?int
    {
        if (! is_file($filePath)) {
            return null;
        }

        $result = Process::timeout(5)->run([
            'ffprobe',
            '-v',
            'error',
            '-show_entries',
            'format=duration',
            '-of',
            'default=noprint_wrappers=1:nokey=1',
            $filePath,
        ]);

        if (! $result->successful()) {
            return null;
        }

        $seconds = (float) trim($result->output());
        if ($seconds <= 0) {
            return null;
        }

        return max(100, min((int) round($seconds * 1000), $maxMs));
    }
}
