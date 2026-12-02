<?php

use App\Models\User;
use App\Support\UserRoleResolver;

test('menentukan role admin untuk gunturafandy5@gmail.com secara case-insensitive', function (?string $email, string $expectedRole): void {
    expect(UserRoleResolver::resolveForEmail($email))->toBe($expectedRole);
})->with([
    'email admin persis' => ['gunturafandy5@gmail.com', 'admin'],
    'email admin huruf besar & spasi' => [' GunturAfandy5@gmail.com ', 'admin'],
    'user biasa' => ['user@example.test', 'user'],
    'null email' => [null, 'user'],
]);

test('memeriksa helper isAdmin pada model User', function (): void {
    $admin = new User(['email' => 'gunturafandy5@gmail.com', 'role' => 'admin']);
    $user = new User(['email' => 'biasa@example.test', 'role' => 'user']);

    expect(UserRoleResolver::isAdmin($admin))->toBeTrue();
    expect(UserRoleResolver::isAdmin($user))->toBeFalse();
    expect(UserRoleResolver::isAdmin(null))->toBeFalse();
});
