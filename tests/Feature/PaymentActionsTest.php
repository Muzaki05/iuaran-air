<?php

use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use App\Models\Warga;

it('shows warga a selected bill to pay and prevents marking it paid with cash', function () {
    $user = User::factory()->create(['role' => 'warga']);
    $warga = Warga::create([
        'user_id' => $user->id,
        'nik' => '3200000000001001',
        'nama_kepala_keluarga' => 'Warga Pembayaran',
        'alamat' => 'Jalan Test',
        'rt' => '001',
        'rw' => '001',
    ]);
    $tagihan = Tagihan::create([
        'warga_id' => $warga->id,
        'bulan' => now()->month,
        'tahun' => now()->year,
        'nominal' => 25000,
        'jatuh_tempo' => now()->endOfMonth()->toDateString(),
        'status' => 'belum_bayar',
    ]);

    $this->actingAs($user)
        ->get(route('pembayaran.create', ['tagihan_id' => $tagihan->id]))
        ->assertOk()
        ->assertSee('value="'.$tagihan->id.'" data-nominal="25000" selected', false)
        ->assertSee('QRIS (Midtrans)')
        ->assertDontSee('value="Tunai"', false);

    $this->post(route('pembayaran.store'), [
        'tagihan_id' => $tagihan->id,
        'metode_pembayaran' => 'Tunai',
    ])->assertSessionHasErrors('metode_pembayaran');

    expect(Pembayaran::count())->toBe(0)
        ->and($tagihan->fresh()->status)->toBe('belum_bayar');
});

it('preselects the warga and bill when a petugas starts a payment from tagihan', function () {
    $petugas = User::factory()->create([
        'role' => 'petugas',
        'rt' => '001',
    ]);
    $warga = Warga::create([
        'nik' => '3200000000001002',
        'nama_kepala_keluarga' => 'Warga Petugas',
        'alamat' => 'Jalan Test',
        'rt' => '001',
        'rw' => '001',
    ]);
    $tagihan = Tagihan::create([
        'warga_id' => $warga->id,
        'bulan' => now()->month,
        'tahun' => now()->year,
        'nominal' => 25000,
        'jatuh_tempo' => now()->endOfMonth()->toDateString(),
        'status' => 'belum_bayar',
    ]);

    $this->actingAs($petugas)
        ->get(route('tagihan.index'))
        ->assertOk()
        ->assertSee(route('pembayaran.index', [
            'warga_id' => $warga->id,
            'tagihan_id' => $tagihan->id,
        ]), false);

    $this->get(route('pembayaran.index', [
        'warga_id' => $warga->id,
        'tagihan_id' => $tagihan->id,
    ]))
        ->assertOk()
        ->assertSee('value="'.$warga->id.'" selected', false)
        ->assertSee('const oldTagihanPetugasId = "'.$tagihan->id.'"', false);
});
