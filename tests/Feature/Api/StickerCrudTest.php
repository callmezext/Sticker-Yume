<?php

use App\Models\BotSetting;
use App\Models\Sticker;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(LazilyRefreshDatabase::class);

it('membuat stiker statis baru beserta penyimpanan file dan user_id pemilik', function (): void {
    Storage::fake('public');
    $owner = User::factory()->create();
    Sanctum::actingAs($owner, ['stickers:create']);

    $response = $this->post('/api/stickers', [
        'title' => 'Kucing Kaget',
        'pack_name' => 'Rina',
        'author_name' => 'https://sticker.yume.tech',
        'emojis' => 'cat',
        'image' => UploadedFile::fake()->image('kucing.png', 512, 512),
    ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('data.title', 'Kucing Kaget')
        ->assertJsonPath('data.pack_name', 'Rina')
        ->assertJsonPath('data.author_name', 'https://sticker.yume.tech')
        ->assertJsonPath('data.sticker_type', 'static')
        ->assertJsonPath('data.user_id', $owner->id);

    $imagePath = $response->json('data.image_path');
    Storage::disk('public')->assertExists($imagePath);

    $this->assertDatabaseHas('stickers', [
        'id' => $response->json('data.id'),
        'user_id' => $owner->id,
        'title' => 'Kucing Kaget',
    ]);
});

it('membuat audio sticker dengan gambar dan file audio maksimal 10 detik', function (): void {
    Storage::fake('public');
    $owner = User::factory()->create();
    Sanctum::actingAs($owner, ['stickers:create']);

    $response = $this->post('/api/stickers', [
        'title' => 'Halo Suara',
        'pack_name' => 'Yume',
        'author_name' => 'https://sticker.yume.tech',
        'image' => UploadedFile::fake()->image('halo.png', 512, 512),
        'audio' => UploadedFile::fake()->create('halo.ogg', 120, 'audio/ogg'),
        'audio_duration_ms' => 3500,
    ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('data.sticker_type', 'audio')
        ->assertJsonPath('data.audio_duration_ms', 3500);

    Storage::disk('public')->assertExists($response->json('data.image_path'));
    Storage::disk('public')->assertExists($response->json('data.audio_path'));
});

it('menampilkan daftar stiker dengan filter milik sendiri, tipe, dan pencarian', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    Sticker::factory()->for($owner)->withAudio()->create([
        'title' => 'Suara Lucu',
        'pack_name' => 'Audio Collection',
        'is_public' => false,
    ]);
    Sticker::factory()->for($other)->create([
        'title' => 'Stiker Publik',
        'pack_name' => 'Public Pack',
        'is_public' => true,
    ]);
    Sticker::factory()->for($other)->create([
        'title' => 'Stiker Privat Orang Lain',
        'is_public' => false,
    ]);

    Sanctum::actingAs($owner, ['stickers:read']);

    $this->getJson('/api/stickers')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/stickers?mine=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Suara Lucu');

    $this->getJson('/api/stickers?type=audio')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.sticker_type', 'audio');

    $this->getJson('/api/stickers?q=Publik')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Stiker Publik');
});

it('menampilkan detail stiker, memperbarui metadata, dan menghapus beserta file fisiknya', function (): void {
    Storage::fake('public');
    $owner = User::factory()->create();

    Storage::disk('public')->put('stickers/images/demo.webp', 'fake-webp');
    Storage::disk('public')->put('stickers/audio/demo.ogg', 'fake-ogg');

    $sticker = Sticker::factory()->for($owner)->create([
        'title' => 'Judul Awal',
        'pack_name' => 'Pack Awal',
        'author_name' => 'Pembuat Awal',
        'image_path' => 'stickers/images/demo.webp',
        'audio_path' => 'stickers/audio/demo.ogg',
        'sticker_type' => 'audio',
    ]);

    Sanctum::actingAs($owner, ['stickers:read', 'stickers:update', 'stickers:delete']);

    $this->getJson("/api/stickers/{$sticker->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $sticker->id);

    $this->putJson("/api/stickers/{$sticker->id}", [
        'title' => 'Judul Baru',
        'pack_name' => 'Pembuat Baru',
        'author_name' => 'https://sticker.yume.tech',
        'emojis' => 'wave',
        'is_public' => false,
    ])->assertOk()
        ->assertJsonPath('data.title', 'Judul Baru')
        ->assertJsonPath('data.is_public', false);

    $this->deleteJson("/api/stickers/{$sticker->id}")->assertOk();

    $this->assertModelMissing($sticker);
    Storage::disk('public')->assertMissing('stickers/images/demo.webp');
    Storage::disk('public')->assertMissing('stickers/audio/demo.ogg');
});

it('menolak payload tidak valid pada create, update, dan kirim whatsapp', function (): void {
    Storage::fake('public');
    $owner = User::factory()->create();
    $sticker = Sticker::factory()->for($owner)->create();

    Sanctum::actingAs($owner, ['stickers:create', 'stickers:update', 'stickers:send']);

    $this->post('/api/stickers', [
        'title' => 'A',
        'pack_name' => '',
        'author_name' => 'Custom Author',
        'audio_duration_ms' => 10500,
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'pack_name', 'author_name', 'image', 'audio_duration_ms']);

    $this->putJson("/api/stickers/{$sticker->id}", [
        'title' => '',
        'pack_name' => 'P',
        'author_name' => 'Hacked Author',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'pack_name', 'author_name']);

    $this->postJson("/api/stickers/{$sticker->id}/send-whatsapp", [
        'phone' => 'abc',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['phone']);
});

it('mengembalikan 404 ketika stiker tidak ditemukan', function (): void {
    $owner = User::factory()->create();
    Sanctum::actingAs($owner, ['stickers:read', 'stickers:update', 'stickers:delete']);

    $this->getJson('/api/stickers/999999')->assertNotFound();
    $this->putJson('/api/stickers/999999', [
        'title' => 'Valid',
        'pack_name' => 'Pack',
        'author_name' => 'Author',
    ])->assertNotFound();
    $this->deleteJson('/api/stickers/999999')->assertNotFound();
});

it('meneruskan stiker ke worker whatsapp saat bot aktif dan mengembalikan 503 bila mati atau belum terkonfigurasi', function (): void {
    $owner = User::factory()->create();
    $sticker = Sticker::factory()->for($owner)->withAudio()->create();
    Sanctum::actingAs($owner, ['stickers:send']);

    $setting = BotSetting::current();
    $setting->update(['bot_enabled' => false, 'worker_url' => '']);

    $this->postJson("/api/stickers/{$sticker->id}/send-whatsapp", [
        'phone' => '081234567890',
    ])->assertStatus(503)
        ->assertJsonPath('target', '6281234567890');

    $setting->update([
        'bot_enabled' => true,
        'worker_url' => 'http://192.168.1.105:4010',
    ]);

    Http::fake([
        'http://192.168.1.105:4010/send-sticker' => Http::response(['ok' => true], 200),
    ]);

    $this->postJson("/api/stickers/{$sticker->id}/send-whatsapp", [
        'phone' => '0812-3456-7890',
    ])->assertOk()
        ->assertJsonPath('target', '6281234567890')
        ->assertJsonPath('sticker_id', $sticker->id);
});

it('menerima unggahan video mp4 hingga 10 detik untuk dijadikan stiker animasi', function (): void {
    Storage::fake('public');
    $owner = User::factory()->create();
    Sanctum::actingAs($owner, ['stickers:create']);

    $response = $this->post('/api/stickers', [
        'title' => 'Klip Lucu',
        'pack_name' => 'Yume',
        'author_name' => 'https://sticker.yume.tech',
        'image' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'),
    ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('data.sticker_type', 'animated');
});
