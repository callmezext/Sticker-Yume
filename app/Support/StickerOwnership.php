<?php

namespace App\Support;

class StickerOwnership
{
    public static function allows(int $userId, ?int $ownerId): bool
    {
        return $ownerId !== null && $userId === $ownerId;
    }
}
