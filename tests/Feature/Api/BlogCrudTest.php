<?php

use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(LazilyRefreshDatabase::class);

it('create dan simpan blog testing beserta user_id pemilik', function (): void {
    $owner = User::factory()->create();
    Sanctum::actingAs($owner, ['blogs:create']);
    $payload = ['title' => 'Catatan baru', 'content' => 'Isi blog praktikum'];

    $response = $this->postJson('/api/blogs', $payload)
        ->assertCreated()
        ->assertJsonPath('data.title', $payload['title'])
        ->assertJsonPath('data.user_id', $owner->id);

    $this->assertDatabaseHas('blogs', [
        'id' => $response->json('data.id'),
        'user_id' => $owner->id,
        ...$payload,
    ]);
});

it('list atau menampilkan daftar blog kepada pengguna yang punya izin membaca', function (): void {
    $owner = User::factory()->create();
    $blog = $owner->blogs()->create(['title' => 'Catatan', 'content' => 'Isi blog']);
    Sanctum::actingAs($owner, ['blogs:read']);

    $this->getJson('/api/blogs')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $blog->id)
        ->assertJsonPath('data.0.user.id', $owner->id)
        ->assertJsonPath('data.0.is_owner', true);
});

it('mendukung filter milik sendiri dan pencarian pada daftar blog', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    Blog::factory()->for($owner)->create(['title' => 'Panduan Sanctum', 'content' => 'Token dan abilities']);
    Blog::factory()->for($other)->create(['title' => 'Catatan Lain', 'content' => 'Milik user lain']);

    Sanctum::actingAs($owner, ['blogs:read']);

    $this->getJson('/api/blogs?mine=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Panduan Sanctum');

    $this->getJson('/api/blogs?q=Sanctum')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Panduan Sanctum');
});

it('menampilkan detail blog kepada pengguna yang punya izin membaca', function (): void {
    $owner = User::factory()->create();
    $blog = $owner->blogs()->create(['title' => 'Catatan pribadi', 'content' => 'Isi detail pribadi']);
    Sanctum::actingAs($owner, ['blogs:read']);

    $this->getJson("/api/blog/{$blog->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $blog->id)
        ->assertJsonPath('data.user_id', $owner->id);
});

it('ubah judul dan isi blog dari milik pribadi', function (): void {
    $owner = User::factory()->create();
    $blog = $owner->blogs()->create(['title' => 'Judul awal', 'content' => 'Isi awal']);
    Sanctum::actingAs($owner, ['blogs:update']);
    $payload = ['title' => 'Judul baru', 'content' => 'Isi baru yang valid'];

    $this->putJson("/api/blog/{$blog->id}", $payload)
        ->assertOk()
        ->assertJsonPath('data.title', $payload['title']);

    $this->assertDatabaseHas('blogs', [
        'id' => $blog->id,
        'user_id' => $owner->id,
        ...$payload,
    ]);
});

it('hapus blog dari milik pribadi dengan izin hapus', function (): void {
    $owner = User::factory()->create();
    $blog = $owner->blogs()->create(['title' => 'Catatan lama', 'content' => 'Isi catatan lama']);
    Sanctum::actingAs($owner, ['blogs:delete']);

    $this->deleteJson("/api/blog/{$blog->id}")->assertOk();

    $this->assertModelMissing($blog);
});

it('menolak payload blog tidak valid pada create dan update', function (): void {
    $owner = User::factory()->create();
    $blog = Blog::factory()->for($owner)->create();

    Sanctum::actingAs($owner, ['blogs:create', 'blogs:update']);

    $this->postJson('/api/blogs', ['title' => 'Ab', 'content' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'content']);

    $this->putJson("/api/blog/{$blog->id}", ['title' => '', 'content' => '123'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'content']);
});

it('mengembalikan 404 ketika blog tidak ditemukan', function (): void {
    $owner = User::factory()->create();
    Sanctum::actingAs($owner, ['blogs:read', 'blogs:update', 'blogs:delete']);

    $this->getJson('/api/blog/999999')->assertNotFound();
    $this->putJson('/api/blog/999999', ['title' => 'Valid Title', 'content' => 'Valid Content'])->assertNotFound();
    $this->deleteJson('/api/blog/999999')->assertNotFound();
});
