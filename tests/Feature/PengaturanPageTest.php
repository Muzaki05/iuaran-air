<?php

use App\Models\User;

test('settings page is displayed', function () {
    $user = User::factory()->create(['role' => 'admin']);

    $response = $this
        ->actingAs($user)
        ->get('/pengaturan');

    $response->assertOk();
});

test('settings access controls only list admin and petugas accounts', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    User::factory()->create(['role' => 'petugas', 'email' => 'petugas@example.com']);
    $warga = User::factory()->create(['role' => 'warga', 'email' => 'warga@example.com']);

    $response = $this
        ->actingAs($admin)
        ->get('/pengaturan');

    $response->assertOk()
        ->assertSee('Admin (1)')
        ->assertSee('Petugas (1)')
        ->assertDontSee('Warga (')
        ->assertDontSee('warga@example.com');

    $this->assertDatabaseHas('users', [
        'id' => $warga->id,
        'role' => 'warga',
    ]);
});

test('settings cannot create or change warga accounts', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $warga = User::factory()->create(['role' => 'warga']);

    $this->actingAs($admin)
        ->post('/pengaturan/pengguna', [
            'name' => 'Akun Warga Baru',
            'email' => 'warga-baru@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'warga',
        ])
        ->assertSessionHasErrors('role');

    $this->actingAs($admin)
        ->put('/pengaturan/hak-akses', [
            'user_id' => $warga->id,
            'role' => 'admin',
        ])
        ->assertSessionHasErrors('user_id');

    $this->assertDatabaseMissing('users', ['email' => 'warga-baru@example.com']);
    $this->assertDatabaseHas('users', [
        'id' => $warga->id,
        'role' => 'warga',
    ]);
});
