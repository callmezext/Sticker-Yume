<?php

use App\Models\User;
use App\Services\FirebaseIdTokenVerifier;
use App\Support\OtpCodeGenerator;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

uses(LazilyRefreshDatabase::class);

it('autentikasi firebase google membuat user dan menerbitkan sanctum token', function (): void {
    $verifier = Mockery::mock(FirebaseIdTokenVerifier::class);
    $verifier->shouldReceive('verify')
        ->once()
        ->with('valid-firebase-google-id-token-12345')
        ->andReturn([
            'uid' => 'firebase-uid-google-01',
            'email' => 'googleuser@example.test',
            'name' => 'Google Tester',
            'phone_number' => null,
            'provider' => 'google.com',
            'email_verified' => true,
        ]);

    $this->app->instance(FirebaseIdTokenVerifier::class, $verifier);

    $response = $this->postJson('/api/auth/firebase', [
        'id_token' => 'valid-firebase-google-id-token-12345',
        'mode' => 'manage',
    ]);

    $response->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'googleuser@example.test')
        ->assertJsonPath('user.auth_provider', 'google.com')
        ->assertJsonPath('abilities', ['stickers:read', 'stickers:create', 'stickers:update', 'stickers:delete', 'stickers:send']);

    $this->assertDatabaseHas('users', [
        'firebase_uid' => 'firebase-uid-google-01',
        'email' => 'googleuser@example.test',
        'auth_provider' => 'google.com',
    ]);
});

it('autentikasi firebase phone otp membuat user tanpa email', function (): void {
    $verifier = Mockery::mock(FirebaseIdTokenVerifier::class);
    $verifier->shouldReceive('verify')
        ->once()
        ->with('valid-firebase-phone-id-token-12345')
        ->andReturn([
            'uid' => 'firebase-uid-phone-02',
            'email' => null,
            'name' => null,
            'phone_number' => '+6281234567890',
            'provider' => 'phone',
            'email_verified' => false,
        ]);

    $this->app->instance(FirebaseIdTokenVerifier::class, $verifier);

    $this->postJson('/api/auth/firebase', [
        'id_token' => 'valid-firebase-phone-id-token-12345',
        'mode' => 'read',
    ])->assertOk()
        ->assertJsonPath('user.phone_number', '+6281234567890')
        ->assertJsonPath('user.auth_provider', 'phone')
        ->assertJsonPath('abilities', ['stickers:read']);
});

it('menolak firebase id token tidak valid dengan 401 dan payload kosong dengan 422', function (): void {
    $this->postJson('/api/auth/firebase', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['id_token']);

    $verifier = Mockery::mock(FirebaseIdTokenVerifier::class);
    $verifier->shouldReceive('verify')
        ->once()
        ->andThrow(new RuntimeException('Firebase ID Token tidak valid atau sudah kedaluwarsa.'));

    $this->app->instance(FirebaseIdTokenVerifier::class, $verifier);

    $this->postJson('/api/auth/firebase', [
        'id_token' => 'expired-or-tampered-firebase-token-999',
    ])->assertUnauthorized();
});

it('mengirim dan memverifikasi email otp 6 digit lalu menolak pemakaian ulang', function (): void {
    Mail::fake();

    $this->postJson('/api/auth/otp/request', [
        'email' => 'otpuser@example.test',
    ])->assertOk()
        ->assertJsonPath('expires_in_seconds', 300);

    $this->assertDatabaseHas('email_otp_codes', [
        'email' => 'otpuser@example.test',
    ]);

    $code = '482910';
    DB::table('email_otp_codes')->where('email', 'otpuser@example.test')->update([
        'code_hash' => OtpCodeGenerator::hash('otpuser@example.test', $code, (string) config('app.key')),
    ]);

    $this->postJson('/api/auth/otp/verify', [
        'email' => 'otpuser@example.test',
        'code' => $code,
        'mode' => 'manage',
    ])->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'otpuser@example.test')
        ->assertJsonPath('user.auth_provider', 'email_otp');

    expect(User::where('email', 'otpuser@example.test')->exists())->toBeTrue();

    // Pemakaian ulang kode yang sama harus ditolak 422
    $this->postJson('/api/auth/otp/verify', [
        'email' => 'otpuser@example.test',
        'code' => $code,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);
});

it('menolak kode otp salah atau sudah kedaluwarsa', function (): void {
    DB::table('email_otp_codes')->insert([
        'email' => 'expired@example.test',
        'code_hash' => OtpCodeGenerator::hash('expired@example.test', '112233', (string) config('app.key')),
        'expires_at' => now()->subMinute(),
        'used_at' => null,
        'created_at' => now()->subMinutes(6),
        'updated_at' => now()->subMinutes(6),
    ]);

    $this->postJson('/api/auth/otp/verify', [
        'email' => 'expired@example.test',
        'code' => '112233',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);

    DB::table('email_otp_codes')->insert([
        'email' => 'wrong@example.test',
        'code_hash' => OtpCodeGenerator::hash('wrong@example.test', '654321', (string) config('app.key')),
        'expires_at' => now()->addMinutes(5),
        'used_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->postJson('/api/auth/otp/verify', [
        'email' => 'wrong@example.test',
        'code' => '000000',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);
});
