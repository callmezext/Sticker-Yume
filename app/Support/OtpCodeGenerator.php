<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;

class OtpCodeGenerator
{
    public const int EXPIRY_MINUTES = 5;

    public static function generate(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public static function hash(string $email, string $code, string $secret): string
    {
        $normalizedEmail = strtolower(trim($email));

        return hash_hmac('sha256', "{$normalizedEmail}|{$code}", $secret);
    }

    public static function verify(string $email, string $code, string $expectedHash, string $secret): bool
    {
        $computed = self::hash($email, $code, $secret);

        return hash_equals($expectedHash, $computed);
    }

    public static function isExpired(DateTimeInterface $expiresAt, ?DateTimeInterface $now = null): bool
    {
        $reference = $now ?? new DateTimeImmutable;

        return $expiresAt <= $reference;
    }
}
