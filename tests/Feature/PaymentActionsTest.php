<?php

use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use App\Models\Warga;

it('allows admin to open the payment index', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('pembayaran.index'))
        ->assertOk();
});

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
        ->assertSee('warga-payment-layout')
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

    $this->get(route('pembayaran.create', [
        'jenis_pembayaran' => 'tahunan',
        'warga_id' => $warga->id,
        'tahun' => $tagihan->tahun,
    ]))
        ->assertOk()
        ->assertSee('name="jenis_pembayaran" value="tahunan" checked', false)
        ->assertSee('id="annual-warga"', false)
        ->assertSee('value="'.$warga->id.'" selected', false)
        ->assertSee('value="'.$tagihan->tahun.'" selected', false);
});

it('admin can record an annual cash payment and settle only unpaid monthly bills', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $warga = Warga::create([
        'nik' => '3200000000004001',
        'nama_kepala_keluarga' => 'Warga Tahunan Bayar',
        'alamat' => 'Jalan Test',
        'rt' => '001',
        'rw' => '001',
    ]);

    $tagihanIds = [];
    foreach (range(1, 12) as $bulan) {
        $tagihanIds[] = Tagihan::create([
            'warga_id' => $warga->id,
            'bulan' => $bulan,
            'tahun' => 2027,
            'nominal' => 6000,
            'jatuh_tempo' => sprintf('2027-%02d-28', $bulan),
            'status' => $bulan <= 2 ? 'lunas' : 'belum_bayar',
        ])->id;
    }

    $this->actingAs($admin)
        ->post(route('pembayaran.store'), [
            'jenis_pembayaran' => 'tahunan',
            'warga_id' => $warga->id,
            'tahun' => 2027,
            'metode_pembayaran' => 'Tunai',
            'waktu_bayar' => now()->toDateTimeString(),
        ])
        ->assertRedirect();

    $pembayaran = Pembayaran::firstOrFail();
    expect($pembayaran->jenis_pembayaran)->toBe('tahunan')
        ->and($pembayaran->tahun_pembayaran)->toBe(2027)
        ->and($pembayaran->jumlah_bayar)->toBe(60000)
        ->and($pembayaran->status)->toBe('berhasil')
        ->and($pembayaran->tagihanTahunan()->count())->toBe(10);

    expect(Tagihan::whereIn('id', $tagihanIds)
        ->where('status', 'lunas')
        ->count())->toBe(12);
});

it('annual payment rejects residents outside a petugas RT', function () {
    $petugas = User::factory()->create(['role' => 'petugas', 'rt' => '001']);
    $warga = Warga::create([
        'nik' => '3200000000004002',
        'nama_kepala_keluarga' => 'Warga RT Lain',
        'alamat' => 'Jalan Test',
        'rt' => '002',
        'rw' => '001',
    ]);
    Tagihan::create([
        'warga_id' => $warga->id,
        'bulan' => 1,
        'tahun' => 2027,
        'nominal' => 6000,
        'jatuh_tempo' => '2027-01-31',
        'status' => 'belum_bayar',
    ]);

    $this->actingAs($petugas)
        ->post(route('pembayaran.store'), [
            'jenis_pembayaran' => 'tahunan',
            'warga_id' => $warga->id,
            'tahun' => 2027,
            'metode_pembayaran' => 'Tunai',
            'waktu_bayar' => now()->toDateTimeString(),
        ])
        ->assertSessionHasErrors('warga_id');

    expect(Pembayaran::count())->toBe(0);
});
