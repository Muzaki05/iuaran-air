<?php

use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use App\Models\Warga;

function createUnpaidTagihan(): Tagihan
{
    static $sequence = 1;

    $warga = Warga::create([
        'nik' => '320000000000' . str_pad((string) $sequence++, 4, '0', STR_PAD_LEFT),
        'nama_kepala_keluarga' => 'Warga Test',
        'alamat' => 'Jalan Test',
        'rt' => '001',
        'rw' => '001',
    ]);

    return Tagihan::create([
        'warga_id' => $warga->id,
        'bulan' => 7,
        'tahun' => 2026,
        'nominal' => 50000,
        'jatuh_tempo' => '2026-07-31',
        'status' => 'belum_bayar',
    ]);
}

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('keeps a QRIS bill unpaid until Midtrans confirms settlement', function () {
    $tagihan = createUnpaidTagihan();

    $this->post(route('pembayaran.store'), [
        'tagihan_id' => $tagihan->id,
        'metode_pembayaran' => 'QRIS',
        'jumlah_bayar' => 1,
    ])->assertRedirect();

    $pembayaran = Pembayaran::firstOrFail();
    expect($pembayaran->jumlah_bayar)->toBe(50000);
    expect($pembayaran->metode)->toBe('qris');
    expect($pembayaran->status)->toBe('pending');
    expect($tagihan->fresh()->status)->toBe('belum_bayar');

    $orderId = 'SIPADA-'.$pembayaran->id.'-test';
    $pembayaran->update(['midtrans_order_id' => $orderId]);
    $serverKey = 'test-server-key';
    config(['midtrans.server_key' => $serverKey]);
    $payload = [
        'order_id' => $orderId,
        'status_code' => '200',
        'gross_amount' => '50000.00',
        'transaction_status' => 'settlement',
        'transaction_id' => 'test-transaction',
    ];
    $payload['signature_key'] = hash(
        'sha512',
        $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey,
    );

    $this->postJson(route('midtrans.notification'), $payload)
        ->assertOk()
        ->assertJson(['status' => 'ok']);

    expect($pembayaran->fresh()->status)->toBe('berhasil');
    expect($tagihan->fresh()->status)->toBe('lunas');
});

it('rejects a notification with an invalid signature', function () {
    config(['midtrans.server_key' => 'test-server-key']);

    $this->postJson(route('midtrans.notification'), [
        'order_id' => 'unknown-order',
        'status_code' => '200',
        'gross_amount' => '50000.00',
        'transaction_status' => 'settlement',
        'signature_key' => 'invalid',
    ])->assertForbidden();
});

it('records cash payments as successful and settles the bill', function () {
    $tagihan = createUnpaidTagihan();

    $this->post(route('pembayaran.store'), [
        'tagihan_id' => $tagihan->id,
        'metode_pembayaran' => 'Tunai',
        'waktu_bayar' => now()->toDateTimeString(),
    ])->assertRedirect();

    expect(Pembayaran::firstOrFail()->status)->toBe('berhasil');
    expect($tagihan->fresh()->status)->toBe('lunas');
});

it('does not process a repeated Midtrans settlement notification twice', function () {
    $tagihan = createUnpaidTagihan();

    $this->post(route('pembayaran.store'), [
        'tagihan_id' => $tagihan->id,
        'metode_pembayaran' => 'QRIS',
    ]);

    $pembayaran = Pembayaran::firstOrFail();
    $orderId = 'SIPADA-'.$pembayaran->id.'-idem';
    $pembayaran->update(['midtrans_order_id' => $orderId]);
    config(['midtrans.server_key' => 'test-server-key']);

    $payload = [
        'order_id' => $orderId,
        'status_code' => '200',
        'gross_amount' => '50000.00',
        'transaction_status' => 'settlement',
        'transaction_id' => 'idem-transaction',
    ];
    $payload['signature_key'] = hash(
        'sha512',
        $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key',
    );

    $this->postJson(route('midtrans.notification'), $payload)->assertOk();
    $this->postJson(route('midtrans.notification'), $payload)->assertOk();

    expect(Pembayaran::where('tagihan_id', $tagihan->id)->count())->toBe(1)
        ->and(Pembayaran::firstOrFail()->status)->toBe('berhasil')
        ->and($tagihan->fresh()->status)->toBe('lunas');
});

it('rejects Midtrans notification when the payment amount differs from the bill', function () {
    $tagihan = createUnpaidTagihan();

    $this->post(route('pembayaran.store'), [
        'tagihan_id' => $tagihan->id,
        'metode_pembayaran' => 'QRIS',
    ]);

    $pembayaran = Pembayaran::firstOrFail();
    $orderId = 'SIPADA-'.$pembayaran->id.'-amount';
    $pembayaran->update(['midtrans_order_id' => $orderId]);
    config(['midtrans.server_key' => 'test-server-key']);

    $payload = [
        'order_id' => $orderId,
        'status_code' => '200',
        'gross_amount' => '49000.00',
        'transaction_status' => 'settlement',
        'transaction_id' => 'amount-transaction',
    ];
    $payload['signature_key'] = hash(
        'sha512',
        $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key',
    );

    $this->postJson(route('midtrans.notification'), $payload)
        ->assertStatus(422);

    expect($pembayaran->fresh()->status)->toBe('pending')
        ->and($tagihan->fresh()->status)->toBe('belum_bayar');
});

it('admin cannot delete successful cash or QRIS payments', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    foreach (['cash', 'qris'] as $metode) {
        $tagihan = createUnpaidTagihan();
        $tagihan->update(['status' => 'lunas']);
        $pembayaran = Pembayaran::create([
            'tagihan_id' => $tagihan->id,
            'petugas_id' => $admin->id,
            'metode' => $metode,
            'jumlah_bayar' => $tagihan->nominal,
            'status' => 'berhasil',
            'waktu_bayar' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('pembayaran.destroy', $pembayaran))
            ->assertRedirect(route('pembayaran.index'))
            ->assertSessionHas(
                'error',
                'Transaksi pembayaran berhasil tidak dapat dihapus karena merupakan bukti pembayaran warga.'
            );

        expect(Pembayaran::find($pembayaran->id))->not->toBeNull();
    }
});

it('petugas cannot delete successful payments', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $tagihan = createUnpaidTagihan();
    $pembayaran = Pembayaran::create([
        'tagihan_id' => $tagihan->id,
        'petugas_id' => $petugas->id,
        'metode' => 'cash',
        'jumlah_bayar' => $tagihan->nominal,
        'status' => 'berhasil',
        'waktu_bayar' => now(),
    ]);

    $this->actingAs($petugas)
        ->delete(route('pembayaran.destroy', $pembayaran))
        ->assertForbidden();

    expect(Pembayaran::find($pembayaran->id))->not->toBeNull();
});

it('admin cash correction keeps the original transaction and records the admin identity', function () {
    $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Koreksi']);
    $tagihan = createUnpaidTagihan();
    $tagihan->update(['status' => 'lunas']);
    $pembayaran = Pembayaran::create([
        'tagihan_id' => $tagihan->id,
        'petugas_id' => $admin->id,
        'metode' => 'cash',
        'jumlah_bayar' => $tagihan->nominal,
        'status' => 'berhasil',
        'waktu_bayar' => '2026-07-19 10:00:00',
    ]);

    $this->actingAs($admin)
        ->post(route('pembayaran.koreksi', $pembayaran), [
            'reason' => 'Penyesuaian catatan pembayaran',
            'correction_note' => 'Koreksi administratif tanpa perubahan nominal.',
        ])
        ->assertRedirect(route('pembayaran.index'))
        ->assertSessionHas('success');

    $correction = \App\Models\PembayaranCorrection::firstOrFail();
    expect($correction->pembayaran_id)->toBe($pembayaran->id)
        ->and($correction->corrected_by)->toBe($admin->id)
        ->and($correction->status_before)->toBe('berhasil')
        ->and($correction->status_after)->toBe('berhasil')
        ->and($correction->reason)->toBe('Penyesuaian catatan pembayaran')
        ->and(Pembayaran::find($pembayaran->id)->status)->toBe('berhasil')
        ->and(Pembayaran::find($pembayaran->id)->jumlah_bayar)->toBe(50000)
        ->and($tagihan->fresh()->status)->toBe('lunas');

    $this->get(route('pembayaran.koreksi.index'))
        ->assertOk()
        ->assertSee('Admin Koreksi')
        ->assertSee('Penyesuaian catatan pembayaran');
});

it('requires a correction reason', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tagihan = createUnpaidTagihan();
    $pembayaran = Pembayaran::create([
        'tagihan_id' => $tagihan->id,
        'metode' => 'cash',
        'jumlah_bayar' => $tagihan->nominal,
        'status' => 'berhasil',
        'waktu_bayar' => now(),
    ]);

    $this->actingAs($admin)
        ->post(route('pembayaran.koreksi', $pembayaran), [
            'reason' => '   ',
        ])
        ->assertSessionHasErrors('reason');

    expect(\App\Models\PembayaranCorrection::count())->toBe(0);
});

it('does not allow QRIS successful payment to be corrected through cash correction endpoint', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tagihan = createUnpaidTagihan();
    $pembayaran = Pembayaran::create([
        'tagihan_id' => $tagihan->id,
        'metode' => 'qris',
        'jumlah_bayar' => $tagihan->nominal,
        'status' => 'berhasil',
        'waktu_bayar' => now(),
    ]);

    $this->actingAs($admin)
        ->post(route('pembayaran.koreksi', $pembayaran), [
            'reason' => 'Mencoba koreksi QRIS',
        ])
        ->assertSessionHasErrors('reason');

    expect(Pembayaran::find($pembayaran->id)->status)->toBe('berhasil');
});
