<?php

namespace App\Support;

use App\Models\User;

class UserRoleResolver
{
    /**
     * @var list<string>
     */
    public const array ADMIN_EMAILS = [
        'gunturafandy5@gmail.com',
    ];

    public static function resolveForEmail(?string $email): string
    {
        if ($email === null || trim($email) === '') {
            return 'user';
        }

        return in_array(strtolower(trim($email)), self::ADMIN_EMAILS, true)
            ? 'admin'
            : 'user';
    }

    public static function isAdmin(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->role === 'admin' || self::resolveForEmail($user->email) === 'admin';
    }
}
