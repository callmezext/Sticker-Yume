<?php

use App\Models\Sticker;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;

uses(LazilyRefreshDatabase::class);

it('menolak seluruh endpoint stiker tanpa autentikasi', function (): void {
    $sticker = Sticker::factory()->create();

    $this->getJson('/api/stickers')->assertUnauthorized();
    $this->postJson('/api/stickers', [])->assertUnauthorized();
    $this->getJson("/api/stickers/{$sticker->id}")->assertUnauthorized();
    $this->putJson("/api/stickers/{$sticker->id}", [])->assertUnauthorized();
    $this->deleteJson("/api/stickers/{$sticker->id}")->assertUnauthorized();
    $this->postJson("/api/stickers/{$sticker->id}/send-whatsapp", ['phone' => '081234567890'])->assertUnauthorized();
});

it('menolak aksi stiker ketika token tidak memiliki ability yang dibutuhkan', function (): void {
    $owner = User::factory()->create();
    $sticker = Sticker::factory()->for($owner)->create();

    Sanctum::actingAs($owner, ['stickers:read']);
    $this->post('/api/stickers', [
        'title' => 'Tanpa Create',
        'pack_name' => 'Pack',
        'author_name' => 'Owner',
        'image' => UploadedFile::fake()->image('a.png'),
    ], ['Accept' => 'application/json'])->assertForbidden();
    $this->putJson("/api/stickers/{$sticker->id}", [
        'title' => 'Tanpa Update',
        'pack_name' => 'Pack',
        'author_name' => 'Owner',
    ])->assertForbidden();
    $this->deleteJson("/api/stickers/{$sticker->id}")->assertForbidden();
    $this->postJson("/api/stickers/{$sticker->id}/send-whatsapp", ['phone' => '081234567890'])->assertForbidden();

    Sanctum::actingAs($owner, ['stickers:create']);
    $this->getJson('/api/stickers')->assertForbidden();
    $this->getJson("/api/stickers/{$sticker->id}")->assertForbidden();
});

it('menolak pengguna lain membaca stiker privat, mengubah, menghapus, atau mengirim stiker milik orang lain', function (): void {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $privateSticker = Sticker::factory()->for($owner)->create([
        'title' => 'Stiker Privat',
        'is_public' => false,
    ]);

    Sanctum::actingAs($otherUser, ['stickers:read', 'stickers:create', 'stickers:update', 'stickers:delete', 'stickers:send']);

    $this->getJson("/api/stickers/{$privateSticker->id}")->assertForbidden();
    $this->putJson("/api/stickers/{$privateSticker->id}", [
        'title' => 'Ubah Paksa',
        'pack_name' => 'Hack',
        'author_name' => 'Other',
    ])->assertForbidden();
    $this->deleteJson("/api/stickers/{$privateSticker->id}")->assertForbidden();
    $this->postJson("/api/stickers/{$privateSticker->id}/send-whatsapp", ['phone' => '081234567890'])->assertForbidden();

    $this->assertDatabaseHas('stickers', [
        'id' => $privateSticker->id,
        'title' => 'Stiker Privat',
    ]);
});
