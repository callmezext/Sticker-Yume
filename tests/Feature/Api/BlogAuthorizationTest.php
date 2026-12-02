<?php

use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(LazilyRefreshDatabase::class);

it('menolak seluruh endpoint blog tanpa autentikasi', function (): void {
    $blog = Blog::factory()->create();

    $this->getJson('/api/blogs')->assertUnauthorized();
    $this->postJson('/api/blogs', ['title' => 'Judul', 'content' => 'Konten blog'])->assertUnauthorized();
    $this->getJson("/api/blog/{$blog->id}")->assertUnauthorized();
    $this->putJson("/api/blog/{$blog->id}", ['title' => 'Ubah', 'content' => 'Konten baru'])->assertUnauthorized();
    $this->deleteJson("/api/blog/{$blog->id}")->assertUnauthorized();
});

it('menolak aksi blog ketika token tidak memiliki ability yang dibutuhkan', function (): void {
    $owner = User::factory()->create();
    $blog = Blog::factory()->for($owner)->create();

    Sanctum::actingAs($owner, ['blogs:read']);
    $this->postJson('/api/blogs', ['title' => 'Tanpa Create', 'content' => 'Harus ditolak 403'])->assertForbidden();
    $this->putJson("/api/blog/{$blog->id}", ['title' => 'Tanpa Update', 'content' => 'Harus ditolak 403'])->assertForbidden();
    $this->deleteJson("/api/blog/{$blog->id}")->assertForbidden();

    Sanctum::actingAs($owner, ['blogs:create']);
    $this->getJson('/api/blogs')->assertForbidden();
    $this->getJson("/api/blog/{$blog->id}")->assertForbidden();
});

it('menolak pengguna lain membaca, mengubah, atau menghapus blog yang bukan miliknya', function (): void {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $blog = Blog::factory()->for($owner)->create([
        'title' => 'Catatan Rahasia',
        'content' => 'Hanya boleh diakses pemilik.',
    ]);

    Sanctum::actingAs($otherUser, ['blogs:read', 'blogs:create', 'blogs:update', 'blogs:delete']);

    $this->getJson("/api/blog/{$blog->id}")->assertForbidden();
    $this->putJson("/api/blog/{$blog->id}", [
        'title' => 'Percobaan Ubah',
        'content' => 'Tidak boleh tersimpan',
    ])->assertForbidden();
    $this->deleteJson("/api/blog/{$blog->id}")->assertForbidden();

    $this->assertDatabaseHas('blogs', [
        'id' => $blog->id,
        'title' => 'Catatan Rahasia',
    ]);
});
