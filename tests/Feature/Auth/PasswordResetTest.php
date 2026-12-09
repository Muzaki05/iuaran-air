<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('password change screen can be rendered from forgot password', function () {
    $response = $this->get('/forgot-password');

    $response
        ->assertStatus(200)
        ->assertSee('class="auth-card"', false)
        ->assertSee('UBAH SANDI')
        ->assertSee('Sandi lama')
        ->assertSee('Sandi baru');
});

test('password can be changed with the current password without email confirmation', function () {
    $user = User::factory()->create();

    $response = $this->post('/forgot-password', [
        'email' => $user->email,
        'current_password' => 'password',
        'password' => 'new-password',
    ]);

    $response
        ->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Sandi berhasil diubah. Silakan masuk dengan sandi baru.');

    $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
});

test('password cannot be changed when the current password is incorrect', function () {
    $user = User::factory()->create();
    $originalPassword = $user->password;

    $response = $this->from('/forgot-password')->post('/forgot-password', [
        'email' => $user->email,
        'current_password' => 'wrong-password',
        'password' => 'new-password',
    ]);

    $response
        ->assertRedirect('/forgot-password')
        ->assertSessionHasErrors('current_password');

    expect($user->refresh()->password)->toBe($originalPassword);
});
