<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

it('mendaftarkan pengguna baru dengan payload valid', function (): void {
    $response = $this->postJson('/api/register', [
        'name' => 'Rina Pratama',
        'email' => 'rina@example.test',
        'password' => 'secret1234',
        'password_confirmation' => 'secret1234',
    ]);

    $response->assertCreated()
        ->assertJsonPath('message', 'User created successfully')
        ->assertJsonPath('user.name', 'Rina Pratama')
        ->assertJsonPath('user.email', 'rina@example.test');

    $user = User::where('email', 'rina@example.test')->first();
    expect($user)->not->toBeNull();
    expect(Hash::check('secret1234', $user->password))->toBeTrue();
});

it('menolak registrasi dengan data tidak valid', function (array $payload, string $invalidField): void {
    User::factory()->create(['email' => 'existing@example.test']);

    $this->postJson('/api/register', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$invalidField]);
})->with([
    'email duplikat' => [
        [
            'name' => 'Duplikat',
            'email' => 'existing@example.test',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ],
        'email',
    ],
    'password kurang dari 8 karakter' => [
        [
            'name' => 'Pendek',
            'email' => 'pendek@example.test',
            'password' => '12345',
            'password_confirmation' => '12345',
        ],
        'password',
    ],
    'konfirmasi password tidak cocok' => [
        [
            'name' => 'Tidak Cocok',
            'email' => 'mismatch@example.test',
            'password' => 'secret1234',
            'password_confirmation' => 'berbeda123',
        ],
        'password',
    ],
    'nama kosong' => [
        [
            'name' => '',
            'email' => 'noname@example.test',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ],
        'name',
    ],
]);

it('login berhasil dan menerbitkan token dengan ability sesuai mode', function (?string $mode, array $expectedAbilities): void {
    $user = User::factory()->create([
        'email' => 'login@example.test',
        'password' => Hash::make('secret1234'),
    ]);

    $payload = [
        'email' => $user->email,
        'password' => 'secret1234',
    ];

    if ($mode !== null) {
        $payload['mode'] = $mode;
    }

    $response = $this->postJson('/api/login', $payload)
        ->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('abilities', $expectedAbilities)
        ->assertJsonPath('user.id', $user->id);

    expect($response->json('token'))->toBeString()->not->toBeEmpty();
})->with([
    'default tanpa mode' => [null, ['blogs:read']],
    'mode read' => ['read', ['blogs:read']],
    'mode edit' => ['edit', ['blogs:read', 'blogs:update']],
    'mode delete' => ['delete', ['blogs:read', 'blogs:delete']],
    'mode manage' => ['manage', ['blogs:read', 'blogs:create', 'blogs:update', 'blogs:delete']],
]);

it('menolak login dengan password salah atau mode tidak valid', function (array $payload, string $invalidField): void {
    User::factory()->create([
        'email' => 'valid@example.test',
        'password' => Hash::make('secret1234'),
    ]);

    $this->postJson('/api/login', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$invalidField]);
})->with([
    'password salah' => [
        ['email' => 'valid@example.test', 'password' => 'wrongpassword', 'mode' => 'read'],
        'email',
    ],
    'mode tidak dikenali' => [
        ['email' => 'valid@example.test', 'password' => 'secret1234', 'mode' => 'superadmin'],
        'mode',
    ],
]);

it('menampilkan profil untuk user terautentikasi dan menolak tamu', function (): void {
    $this->getJson('/api/profile')->assertUnauthorized();

    $user = User::factory()->create([
        'name' => 'Budi Santoso',
        'email' => 'budi@example.test',
        'password' => Hash::make('secret1234'),
    ]);

    $token = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'secret1234',
        'mode' => 'manage',
    ])->json('token');

    $this->withToken($token)
        ->getJson('/api/profile')
        ->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('abilities', ['blogs:read', 'blogs:create', 'blogs:update', 'blogs:delete']);
});

it('logout mencabut token aktif dari database', function (): void {
    $user = User::factory()->create([
        'email' => 'logout@example.test',
        'password' => Hash::make('secret1234'),
    ]);

    $token = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'secret1234',
        'mode' => 'read',
    ])->json('token');

    $this->assertDatabaseCount('personal_access_tokens', 1);

    $this->withToken($token)
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logout');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});
