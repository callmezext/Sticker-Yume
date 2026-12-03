<?php

use App\Models\BotSetting;
use App\Models\Sticker;
use App\Models\User;
use App\Support\OtpCodeGenerator;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(LazilyRefreshDatabase::class);

it('menghasilkan kode tautan whatsapp dan url wa.me untuk user', function (): void {
    $user = User::factory()->create();
    BotSetting::current()->update(['bot_phone' => '6285713150253']);

    Sanctum::actingAs($user, ['stickers:read']);

    $res = $this->postJson('/api/whatsapp/link-code')
        ->assertOk()
        ->assertJsonPath('bot_phone', '6285713150253')
        ->assertJsonPath('whatsapp_linked', false);

    $code = $res->json('link_code');
    expect($code)->toStartWith('YUME-');
    expect($res->json('wa_link_url'))->toContain('https://wa.me/6285713150253?text=LINK%20'.$code);
});

it('menautkan whatsapp_jid secara permanen ketika worker melaporkan kode valid', function (): void {
    $user = User::factory()->create([
        'whatsapp_link_code' => 'YUME-ABC123',
    ]);

    $this->postJson('/api/wa-worker/link', [
        'code' => 'yume-abc123',
        'jid' => '6285704625364@s.whatsapp.net',
        'phone' => '6285704625364',
    ])->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('whatsapp_jid', '6285704625364@s.whatsapp.net');

    expect($user->fresh()->whatsapp_jid)->toBe('6285704625364@s.whatsapp.net');
});

it('mengambil stiker berdasarkan share_code untuk dibalas oleh worker whatsapp', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('stickers/images/claim.webp', 'webp-bytes');
    Storage::disk('public')->put('stickers/audio/claim.ogg', 'ogg-bytes');

    $sticker = Sticker::factory()->create([
        'share_code' => 'STK-998877',
        'sticker_type' => 'audio',
        'image_path' => 'stickers/images/claim.webp',
        'audio_path' => 'stickers/audio/claim.ogg',
    ]);

    $this->getJson('/api/wa-worker/sticker/stk-998877')
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('sticker_id', $sticker->id)
        ->assertJsonPath('sticker_type', 'audio')
        ->assertJsonPath('image_base64', base64_encode('webp-bytes'))
        ->assertJsonPath('audio_base64', base64_encode('ogg-bytes'));
});

it('mengirim stiker langsung ke whatsapp_jid tertaut tanpa mengisi nomor manual', function (): void {
    $user = User::factory()->create([
        'whatsapp_jid' => '146356144459782@lid',
    ]);
    $sticker = Sticker::factory()->for($user)->create();

    BotSetting::current()->update([
        'bot_enabled' => true,
        'worker_url' => 'http://127.0.0.1:4010',
    ]);

    Http::fake([
        'http://127.0.0.1:4010/send-sticker' => Http::response(['ok' => true], 200),
    ]);

    Sanctum::actingAs($user, ['stickers:send']);

    $this->postJson("/api/stickers/{$sticker->id}/send-whatsapp", [])
        ->assertOk()
        ->assertJsonPath('target', '146356144459782@lid');
});

it('mengizinkan tamu membuat stiker tanpa login tanpa menyimpan ke database', function (): void {
    Storage::fake('public');

    $response = $this->post('/api/studio/guest', [
        'title' => 'Stiker Tamu',
        'pack_name' => 'Yume Pack',
        'author_name' => 'Tamu',
        'image' => UploadedFile::fake()->image('tamu.png', 512, 512),
        'audio' => UploadedFile::fake()->create('suara.ogg', 64, 'audio/ogg'),
    ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('data.guest', true)
        ->assertJsonPath('data.sticker_type', 'audio')
        ->assertJsonStructure([
            'data' => ['title', 'pack_name', 'author_name', 'image_url', 'audio_url'],
        ]);

    expect(Sticker::count())->toBe(0);
});

it('dapat mendaftar dengan email, kode otp email, dan password saja', function (): void {
    $this->postJson('/api/auth/otp/request', [
        'email' => 'baru@yume.tech',
    ])->assertOk();

    $record = DB::table('email_otp_codes')
        ->where('email', 'baru@yume.tech')
        ->latest('id')
        ->first();

    expect($record)->not->toBeNull();

    // Uji gagal jika OTP salah
    $this->postJson('/api/register/otp', [
        'email' => 'baru@yume.tech',
        'code' => '000000',
        'password' => 'secret1234',
    ])->assertUnprocessable()->assertJsonValidationErrors(['code']);

    // Sisipkan OTP yang diketahui hash-nya lalu daftar
    $knownCode = '654321';
    DB::table('email_otp_codes')->insert([
        'email' => 'baru@yume.tech',
        'code_hash' => OtpCodeGenerator::hash('baru@yume.tech', $knownCode, (string) config('app.key')),
        'expires_at' => now()->addMinutes(5),
        'used_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->postJson('/api/register/otp', [
        'email' => 'baru@yume.tech',
        'code' => $knownCode,
        'password' => 'secret1234',
    ])->assertCreated()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']])
        ->assertJsonPath('user.email', 'baru@yume.tech')
        ->assertJsonPath('user.name', 'baru');
});

it('mengizinkan tamu melihat galeri publik dan mengirim stiker publik ke whatsapp tanpa login', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('stickers/images/pub.webp', 'webp-bytes');

    $owner = User::factory()->create();
    $publicSticker = Sticker::factory()->create([
        'user_id' => $owner->id,
        'share_code' => 'STK-PUB001',
        'title' => 'Publik',
        'image_path' => 'stickers/images/pub.webp',
        'is_public' => true,
    ]);
    Sticker::factory()->create([
        'user_id' => $owner->id,
        'title' => 'Privat',
        'is_public' => false,
    ]);

    BotSetting::current()->update([
        'bot_enabled' => true,
        'allow_public_gallery' => true,
        'worker_url' => 'http://127.0.0.1:4010',
    ]);

    $this->getJson('/api/gallery/public')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Publik');

    Http::fake([
        'http://127.0.0.1:4010/send-sticker' => Http::response(['ok' => true], 200),
    ]);

    $this->postJson("/api/gallery/public/{$publicSticker->id}/send-whatsapp", [
        'phone' => '085704625364',
    ])->assertOk()
        ->assertJsonPath('target', '6285704625364');
});

it('mengirim stiker otomatis ke saluran whatsapp ketika dibuat dari studio web', function (): void {
    Storage::fake('public');

    config()->set('services.whatsapp_worker.channel_jid', '120363432799967868@newsletter');

    BotSetting::current()->update([
        'bot_enabled' => true,
        'worker_url' => 'http://127.0.0.1:4010',
    ]);

    Http::fake([
        'http://127.0.0.1:4010/send-sticker' => Http::response(['ok' => true], 200),
    ]);

    $this->post('/api/studio/guest', [
        'title' => 'Auto Guest',
        'pack_name' => 'Yume Pack',
        'author_name' => 'Tamu',
        'image' => UploadedFile::fake()->image('guest.png', 512, 512),
        'audio' => UploadedFile::fake()->create('guest.ogg', 64, 'audio/ogg'),
    ], ['Accept' => 'application/json'])->assertCreated();

    $user = User::factory()->create();
    Sanctum::actingAs($user, ['stickers:create']);

    $this->post('/api/stickers', [
        'title' => 'Auto Publik',
        'pack_name' => 'Yume Pack',
        'author_name' => 'Yume',
        'is_public' => true,
        'image' => UploadedFile::fake()->image('pub.png', 512, 512),
    ], ['Accept' => 'application/json'])->assertCreated();

    $this->post('/api/stickers', [
        'title' => 'Privat Saja',
        'pack_name' => 'Yume Pack',
        'author_name' => 'Yume',
        'is_public' => false,
        'image' => UploadedFile::fake()->image('priv.png', 512, 512),
    ], ['Accept' => 'application/json'])->assertCreated();

    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => $request->url() === 'http://127.0.0.1:4010/send-sticker'
        && $request['jid'] === '120363432799967868@newsletter'
        && $request['sticker_type'] === 'audio');
    Http::assertSent(fn ($request) => $request->url() === 'http://127.0.0.1:4010/send-sticker'
        && $request['jid'] === '120363432799967868@newsletter'
        && $request['sticker_type'] === 'static');
});
