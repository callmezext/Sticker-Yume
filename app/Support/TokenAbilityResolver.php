<?php

namespace App\Support;

use InvalidArgumentException;

class TokenAbilityResolver
{
    /**
     * @var list<string>
     */
    public const array VALID_MODES = ['read', 'edit', 'delete', 'manage'];

    /**
     * Resolve Sanctum token abilities for the given login mode.
     *
     * @return list<string>
     */
    public static function resolve(?string $mode): array
    {
        $normalized = ($mode === null || trim($mode) === '') ? 'read' : strtolower(trim($mode));

        return match ($normalized) {
            'read' => ['stickers:read'],
            'edit' => ['stickers:read', 'stickers:update'],
            'delete' => ['stickers:read', 'stickers:delete'],
            'manage' => ['stickers:read', 'stickers:create', 'stickers:update', 'stickers:delete', 'stickers:send'],
            default => throw new InvalidArgumentException("Mode token tidak valid: {$mode}"),
        };
    }

    public static function isValidMode(string $mode): bool
    {
        return in_array(strtolower(trim($mode)), self::VALID_MODES, true);
    }

    /**
     * @return list<string>
     */
    public static function modes(): array
    {
        return self::VALID_MODES;
    }
}
