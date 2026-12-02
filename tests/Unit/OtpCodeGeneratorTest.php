<?php

use App\Support\OtpCodeGenerator;

test('menghasilkan kode otp tepat 6 digit numerik', function (): void {
    for ($i = 0; $i < 10; $i++) {
        $code = OtpCodeGenerator::generate();
        expect($code)->toMatch('/^\d{6}$/');
    }
});

test('memverifikasi hash kode otp secara case-insensitive terhadap email', function (): void {
    $secret = 'test-secret-key';
    $hash = OtpCodeGenerator::hash('User@Example.TEST', '094512', $secret);

    expect(OtpCodeGenerator::verify('user@example.test', '094512', $hash, $secret))->toBeTrue();
    expect(OtpCodeGenerator::verify('user@example.test', '000000', $hash, $secret))->toBeFalse();
    expect(OtpCodeGenerator::verify('other@example.test', '094512', $hash, $secret))->toBeFalse();
});

test('mendeteksi status kedaluwarsa kode otp', function (): void {
    $now = new DateTimeImmutable('2026-12-02 12:00:00');
    $past = new DateTimeImmutable('2026-12-02 11:59:59');
    $future = new DateTimeImmutable('2026-12-02 12:05:00');

    expect(OtpCodeGenerator::isExpired($past, $now))->toBeTrue();
    expect(OtpCodeGenerator::isExpired($now, $now))->toBeTrue();
    expect(OtpCodeGenerator::isExpired($future, $now))->toBeFalse();
});
