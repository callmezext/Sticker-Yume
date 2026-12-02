<?php

namespace App\Support;

class StickerMetadataValidator
{
    public const int MAX_AUDIO_DURATION_MS = 5000;

    public static function isAudioDurationAllowed(?int $durationMs): bool
    {
        if ($durationMs === null) {
            return true;
        }

        return $durationMs > 0 && $durationMs <= self::MAX_AUDIO_DURATION_MS;
    }

    public static function normalizeWhatsAppTarget(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        $length = strlen($digits);
        if ($length < 10 || $length > 15) {
            return null;
        }

        return $digits;
    }

    public static function detectStickerType(string $mimeType, bool $hasAudio): string
    {
        if ($hasAudio) {
            return 'audio';
        }

        $normalized = strtolower(trim($mimeType));
        if ($normalized === 'image/gif' || str_starts_with($normalized, 'video/')) {
            return 'animated';
        }

        return 'static';
    }

    public static function sanitizePackName(string $value): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($value)) ?? '';

        return mb_substr($collapsed, 0, 80);
    }
}
