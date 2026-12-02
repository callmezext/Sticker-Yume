<?php

use App\Support\TokenAbilityResolver;

test('memetakan mode login ke daftar ability token yang sesuai', function (?string $mode, array $expected): void {
    expect(TokenAbilityResolver::resolve($mode))->toBe($expected);
})->with([
    'null default ke read' => [null, ['blogs:read']],
    'string kosong default ke read' => ['', ['blogs:read']],
    'mode read' => ['read', ['blogs:read']],
    'mode edit' => ['edit', ['blogs:read', 'blogs:update']],
    'mode delete' => ['delete', ['blogs:read', 'blogs:delete']],
    'mode manage' => ['manage', ['blogs:read', 'blogs:create', 'blogs:update', 'blogs:delete']],
    'normalisasi huruf besar dan spasi' => [' MANAGE ', ['blogs:read', 'blogs:create', 'blogs:update', 'blogs:delete']],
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
