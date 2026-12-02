<?php

use App\Support\StickerOwnership;

test('memeriksa kepemilikan stiker berdasarkan user_id', function (int $userId, ?int $ownerId, bool $expected): void {
    expect(StickerOwnership::allows($userId, $ownerId))->toBe($expected);
})->with([
    'pemilik sah' => [7, 7, true],
    'pengguna lain' => [8, 7, false],
    'tanpa pemilik' => [7, null, false],
]);
