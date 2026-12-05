<?php

use App\Support\StickerMetadataValidator;

test('memvalidasi batas durasi audio stiker maksimal 10 detik', function (?int $durationMs, bool $expected): void {
    expect(StickerMetadataValidator::isAudioDurationAllowed($durationMs))->toBe($expected);
})->with([
    'tanpa audio' => [null, true],
    '1 detik valid' => [1000, true],
    'tepat 10 detik valid' => [10000, true],
    'nol tidak valid' => [0, false],
    'melebihi 10 detik ditolak' => [10001, false],
]);

test('menormalisasi nomor whatsapp ke format internasional 62', function (string $input, ?string $expected): void {
    expect(StickerMetadataValidator::normalizeWhatsAppTarget($input))->toBe($expected);
})->with([
    'awalan 08 dengan strip' => ['0812-3456-7890', '6281234567890'],
    'awalan +62 dengan spasi' => ['+62 812 3456 7890', '6281234567890'],
    'terlalu pendek' => ['08123', null],
    'bukan angka' => ['abc-def', null],
]);

test('mendeteksi tipe stiker berdasarkan mime dan keberadaan audio', function (string $mime, bool $hasAudio, string $expected): void {
    expect(StickerMetadataValidator::detectStickerType($mime, $hasAudio))->toBe($expected);
})->with([
    'png tanpa audio -> static' => ['image/png', false, 'static'],
    'gif tanpa audio -> animated' => ['image/gif', false, 'animated'],
    'png dengan audio -> audio' => ['image/png', true, 'audio'],
    'gif dengan audio -> audio' => ['image/gif', true, 'audio'],
]);

test('membersihkan spasi berlebih dan memotong panjang nama pack', function (): void {
    expect(StickerMetadataValidator::sanitizePackName('  Yume   Sticker   Pack  '))->toBe('Yume Sticker Pack');
    expect(mb_strlen(StickerMetadataValidator::sanitizePackName(str_repeat('A', 120))))->toBe(80);
});
