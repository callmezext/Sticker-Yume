<?php

use App\Models\BotSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(LazilyRefreshDatabase::class);

it('menetapkan role admin otomatis untuk gunturafandy5@gmail.com dan role user untuk lainnya', function (): void {
    $this->postJson('/api/register', [
        'name' => 'Guntur Admin',
        'email' => 'gunturafandy5@gmail.com',
        'password' => 'secret1234',
        'password_confirmation' => 'secret1234',
    ])->assertCreated()
        ->assertJsonPath('user.role', 'admin');

    $this->postJson('/api/register', [
        'name' => 'User Biasa',
        'email' => 'biasa@example.test',
        'password' => 'secret1234',
        'password_confirmation' => 'secret1234',
    ])->assertCreated()
        ->assertJsonPath('user.role', 'user');
});

it('menolak akses endpoint admin bot untuk user biasa dengan 403', function (): void {
    $regularUser = User::factory()->create([
        'email' => 'userbiasa@example.test',
        'role' => 'user',
    ]);

    Sanctum::actingAs($regularUser, ['stickers:read']);

    $this->getJson('/api/admin/bot')->assertForbidden();
    $this->postJson('/api/admin/bot/toggle')->assertForbidden();
    $this->putJson('/api/admin/bot', [
        'bot_name' => 'Hack Bot',
        'worker_url' => 'http://127.0.0.1:4010',
        'max_duration_seconds' => 5,
        'allow_public_gallery' => true,
    ])->assertForbidden();
    $this->postJson('/api/admin/bot/connect')->assertForbidden();
});

it('mengizinkan admin gunturafandy5@gmail.com mengatur, menyalakan, dan menghubungkan worker bot', function (): void {
    $admin = User::factory()->create([
        'email' => 'gunturafandy5@gmail.com',
        'password' => Hash::make('secret1234'),
        'role' => 'admin',
    ]);

    Sanctum::actingAs($admin, ['stickers:read', 'stickers:create', 'stickers:update', 'stickers:delete', 'stickers:send']);

    $this->getJson('/api/admin/bot')
        ->assertOk()
        ->assertJsonPath('data.bot_enabled', false);

    $this->postJson('/api/admin/bot/toggle')
        ->assertOk()
        ->assertJsonPath('data.bot_enabled', true);

    $this->putJson('/api/admin/bot', [
        'bot_name' => 'YUME WA Bot Prod',
        'worker_url' => 'http://192.168.1.105:4010',
        'max_duration_seconds' => 5,
        'allow_public_gallery' => true,
    ])->assertOk()
        ->assertJsonPath('data.bot_name', 'YUME WA Bot Prod')
        ->assertJsonPath('data.worker_url', 'http://192.168.1.105:4010');

    Http::fake([
        'http://192.168.1.105:4010/connect' => Http::response(['status' => 'connected'], 200),
    ]);

    $this->postJson('/api/admin/bot/connect')
        ->assertOk()
        ->assertJsonPath('data.connection_status', 'connected');

    expect(BotSetting::current()->bot_enabled)->toBeTrue();
});
