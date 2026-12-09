<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertDontSee('Daftar');
    $response->assertSee('Akun warga dibuat oleh admin.');
});

test('users land on the dashboard after authenticating', function () {
    $user = User::factory()->create();

    $this->get(route('tagihan.index'))
        ->assertRedirect(route('login'));

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard'))
        ->assertSessionHas('success', 'Login berhasil.');
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    $response->assertRedirect('/login')->assertSessionHasErrors('email');

    $this->followingRedirects()
        ->from('/login')
        ->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
        ->assertSee(trans('auth.failed'));
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Anda berhasil keluar.');
});
