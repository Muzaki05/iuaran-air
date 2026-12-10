<?php

use App\Models\User;
use App\Models\Warga;
use Illuminate\Support\Facades\Hash;

it('returns generated credentials once and shows the account email in resident data', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $warga = Warga::create([
        'nik' => '3200000000002001',
        'nama_kepala_keluarga' => 'Warga Kredensial',
        'alamat' => 'Jalan Kredensial',
        'rt' => '001',
        'rw' => '001',
    ]);

    $response = $this->actingAs($admin)
        ->postJson(route('warga.generate-akun'), [
            'warga_ids' => [$warga->id],
        ])
        ->assertOk()
        ->assertJsonPath('success', true);

    $credential = $response->json('credentials.0');
    $account = User::where('email', $credential['email'])->firstOrFail();

    expect($credential['password_awal'])->not->toBeEmpty()
        ->and(Hash::check($credential['password_awal'], $account->password))->toBeTrue()
        ->and($warga->fresh()->user_id)->toBe($account->id);

    $this->get(route('warga.index'))
        ->assertOk()
        ->assertSee($credential['email'])
        ->assertSee('Ubah sandi')
        ->assertSee('Password lama tidak dapat ditampilkan kembali.');
});

it('does not expose resident management or account generation to warga users', function () {
    $wargaUser = User::factory()->create(['role' => 'warga']);
    $resident = Warga::create([
        'nik' => '3200000000002002',
        'nama_kepala_keluarga' => 'Warga Lain',
        'alamat' => 'Jalan Lain',
        'rt' => '001',
        'rw' => '001',
    ]);

    $this->actingAs($wargaUser)
        ->get(route('warga.index'))
        ->assertForbidden();

    $this->postJson(route('warga.generate-akun'), [
        'warga_ids' => [$resident->id],
    ])->assertForbidden();
});

it('allows admins to change a resident password and verify the new password', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $warga = Warga::create([
        'nik' => '3200000000002003',
        'nama_kepala_keluarga' => 'Warga Lupa Sandi',
        'alamat' => 'Jalan Sandi',
        'rt' => '001',
        'rw' => '001',
    ]);

    $this->actingAs($admin)
        ->postJson(route('warga.generate-akun'), [
            'warga_ids' => [$warga->id],
        ])
        ->assertOk();

    $account = User::where('name', 'Warga Lupa Sandi')->firstOrFail();
    $passwordBaru = 'SandiBaru123!';

    $this->putJson(route('warga.password.update', $warga->id), [
        'password' => $passwordBaru,
        'password_confirmation' => $passwordBaru,
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonMissingPath('password');

    expect(Hash::check($passwordBaru, $account->fresh()->password))->toBeTrue();
});

it('rejects password changes by non-admin users and mismatched confirmations', function () {
    $wargaUser = User::factory()->create(['role' => 'warga']);
    $resident = Warga::create([
        'nik' => '3200000000002004',
        'nama_kepala_keluarga' => 'Warga Bukan Admin',
        'alamat' => 'Jalan Sandi',
        'rt' => '001',
        'rw' => '001',
    ]);

    $this->actingAs($wargaUser)
        ->putJson(route('warga.password.update', $resident->id), [
            'password' => 'SandiBaru123!',
            'password_confirmation' => 'SandiBaru123!',
        ])
        ->assertForbidden();

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)
        ->postJson(route('warga.generate-akun'), [
            'warga_ids' => [$resident->id],
        ])
        ->assertOk();

    $this->putJson(route('warga.password.update', $resident->id), [
        'password' => 'SandiBaru123!',
        'password_confirmation' => 'TidakSama123!',
    ])->assertJsonValidationErrors('password');
});
