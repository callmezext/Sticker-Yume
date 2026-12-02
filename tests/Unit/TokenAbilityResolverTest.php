<?php

use App\Support\TokenAbilityResolver;

test('memetakan mode login ke daftar ability token stiker yang sesuai', function (?string $mode, array $expected): void {
    expect(TokenAbilityResolver::resolve($mode))->toBe($expected);
})->with([
    'null default ke read' => [null, ['stickers:read']],
    'string kosong default ke read' => ['', ['stickers:read']],
    'mode read' => ['read', ['stickers:read']],
    'mode edit' => ['edit', ['stickers:read', 'stickers:update']],
    'mode delete' => ['delete', ['stickers:read', 'stickers:delete']],
    'mode manage' => ['manage', ['stickers:read', 'stickers:create', 'stickers:update', 'stickers:delete', 'stickers:send']],
    'normalisasi huruf besar dan spasi' => [' MANAGE ', ['stickers:read', 'stickers:create', 'stickers:update', 'stickers:delete', 'stickers:send']],
]);

test('melempar InvalidArgumentException untuk mode token tidak valid', function (): void {
    expect(fn () => TokenAbilityResolver::resolve('admin'))
        ->toThrow(InvalidArgumentException::class);
});

test('memvalidasi daftar mode token yang diizinkan', function (string $mode, bool $expected): void {
    expect(TokenAbilityResolver::isValidMode($mode))->toBe($expected);
})->with([
    'read valid' => ['read', true],
    'edit valid' => ['edit', true],
    'delete valid' => ['delete', true],
    'manage valid' => ['manage', true],
    'mode asing tidak valid' => ['owner', false],
]);
