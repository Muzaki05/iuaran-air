<?php

use App\Models\Tagihan;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\User;
use App\Models\Warga;

function createTagihanForDeletionTest(array $attributes = []): Tagihan
{
    static $sequence = 1;

    $warga = Warga::create([
        'nik' => '320000000000' . str_pad((string) $sequence++, 4, '0', STR_PAD_LEFT),
        'nama_kepala_keluarga' => 'Warga Tagihan Test',
        'alamat' => 'Jalan Test',
        'rt' => '001',
        'rw' => '001',
    ]);

    return Tagihan::create(array_merge([
        'warga_id' => $warga->id,
        'bulan' => 7,
        'tahun' => 2026,
        'nominal' => 5000,
        'jatuh_tempo' => '2026-07-31',
        'status' => 'belum_bayar',
        'keterangan' => 'Tagihan test',
    ], $attributes));
}

it('stores the selected month as a number', function () {
    $user = User::factory()->create();
    $warga = Warga::create([
        'nik' => '3200000000000002',
        'nama_kepala_keluarga' => 'Warga Tagihan Test',
        'alamat' => 'Jalan Test',
        'rt' => '001',
        'rw' => '001',
    ]);

    $this->actingAs($user)
        ->post(route('tagihan.store'), [
            'warga_id' => $warga->id,
            'bulan' => '10',
            'tahun' => 2026,
            'nominal' => 5000,
            'jatuh_tempo' => '2026-11-28',
            'status' => 'belum_bayar',
            'keterangan' => 'Tagihan bulan Oktober',
        ])
        ->assertRedirect(route('tagihan.index'));

    expect(Tagihan::firstOrFail()->bulan)->toBe(10);
});

it('uses the configured tariff as the default in billing forms', function () {
    Pengaturan::create(['tarif_iuran_air' => 6000]);

    $petugas = User::factory()->create(['role' => 'petugas']);
    $this->actingAs($petugas)
        ->get(route('tagihan.index'))
        ->assertOk()
        ->assertSee('value="6000"', false)
        ->assertSee('Rp6.000 per bulan');

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)
        ->get(route('tagihan.generate.form'))
        ->assertOk()
        ->assertSee('name="nominal" value="6000"', false);
});

it('shares a rolling period list between admin and petugas forms', function () {
    $petugas = User::factory()->create(['role' => 'petugas', 'rt' => '001']);
    $admin = User::factory()->create(['role' => 'admin']);
    $futureYear = now()->year + 12;

    createTagihanForDeletionTest(['tahun' => $futureYear, 'bulan' => 1]);

    $this->actingAs($petugas)
        ->get(route('tagihan.index'))
        ->assertOk()
        ->assertSee('value="2026-01">Januari 2026', false)
        ->assertSee('value="'.sprintf('%04d-01', $futureYear).'"', false);

    $this->actingAs($admin)
        ->get(route('tagihan.create'))
        ->assertOk()
        ->assertSee('value="2026-01"', false)
        ->assertSee('value="'.sprintf('%04d-01', $futureYear).'"', false);
});

it('sets manual petugas bill due dates to the last day of the selected period', function () {
    $petugas = User::factory()->create(['role' => 'petugas', 'rt' => '001']);
    $warga = Warga::create([
        'nik' => '3200000000002099',
        'nama_kepala_keluarga' => 'Warga Petugas Periode',
        'alamat' => 'Jalan Test',
        'rt' => '001',
        'rw' => '001',
    ]);

    foreach ([
        '2026-12' => '2026-12-31',
        '2027-01' => '2027-01-31',
        '2027-02' => '2027-02-28',
        '2028-02' => '2028-02-29',
    ] as $periode => $jatuhTempo) {
        $this->actingAs($petugas)
            ->post(route('tagihan.store'), [
                'warga_id' => $warga->id,
                'periode' => $periode,
                'nominal' => 6000,
            ])
            ->assertRedirect(route('tagihan.index'));

        [$tahun, $bulan] = explode('-', $periode);
        expect(Tagihan::where('warga_id', $warga->id)
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->value('jatuh_tempo'))->toBe($jatuhTempo);
    }
});

it('shows warga only their own bills in the list and dashboard', function () {
    $oman = User::factory()->create(['role' => 'warga', 'name' => 'Oman']);
    $ahmad = User::factory()->create(['role' => 'warga', 'name' => 'Ahmad']);

    $omanWarga = Warga::create([
        'user_id' => $oman->id,
        'nik' => '3200000000001001',
        'nama_kepala_keluarga' => 'Oman',
        'alamat' => 'Jalan Oman',
        'rt' => '001',
        'rw' => '001',
    ]);
    $ahmadWarga = Warga::create([
        'user_id' => $ahmad->id,
        'nik' => '3200000000001002',
        'nama_kepala_keluarga' => 'Ahmad',
        'alamat' => 'Jalan Ahmad',
        'rt' => '001',
        'rw' => '001',
    ]);

    $omanTagihan = createTagihanForDeletionTest([
        'warga_id' => $omanWarga->id,
        'nominal' => 5100,
    ]);
    createTagihanForDeletionTest([
        'warga_id' => $ahmadWarga->id,
        'nominal' => 9900,
    ]);

    $this->actingAs($oman)
        ->get(route('tagihan.index'))
        ->assertOk()
        ->assertSee('Oman')
        ->assertDontSee('Ahmad');

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Rp 5.100')
        ->assertDontSee('Rp 9.900');

    $this->get(route('tagihan.show', $omanTagihan))
        ->assertOk();

    $this->get(route('tagihan.show', Tagihan::where('warga_id', $ahmadWarga->id)->firstOrFail()))
        ->assertForbidden();
});

it('soft deletes an unpaid bill with its deletion details and restores its payment data unchanged', function () {
    $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin SIPADA']);
    $tagihan = createTagihanForDeletionTest([
        'nominal' => 7500,
        'keterangan' => 'Data tagihan asli',
    ]);
    $pembayaran = Pembayaran::create([
        'tagihan_id' => $tagihan->id,
        'metode' => 'qris',
        'jumlah_bayar' => 7500,
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->delete(route('tagihan.destroy', $tagihan), [
            'deletion_reason' => 'Salah input',
        ])
        ->assertRedirect(route('tagihan.index'))
        ->assertSessionHas('success', 'Tagihan berhasil dihapus.');

    $deletedTagihan = Tagihan::onlyTrashed()->with('deletedBy')->findOrFail($tagihan->id);
    expect($deletedTagihan->deleted_by)->toBe($admin->id)
        ->and($deletedTagihan->deletedBy->name)->toBe('Admin SIPADA')
        ->and($deletedTagihan->deletion_reason)->toBe('Salah input')
        ->and($deletedTagihan->deleted_at)->not->toBeNull()
        ->and($deletedTagihan->nominal)->toBe(7500)
        ->and($deletedTagihan->bulan)->toBe(7)
        ->and($deletedTagihan->tahun)->toBe(2026);

    $this->get(route('tagihan.deleted'))
        ->assertOk()
        ->assertSee('Admin SIPADA')
        ->assertSee('Salah input')
        ->assertSee('Warga Tagihan Test')
        ->assertSee('Rp 7.500');

    expect(Pembayaran::findOrFail($pembayaran->id)->tagihan_id)->toBe($tagihan->id);

    $this->post(route('tagihan.restore', $tagihan->id))
        ->assertRedirect(route('tagihan.deleted'))
        ->assertSessionHas('success', 'Tagihan berhasil dipulihkan.');

    $restoredTagihan = Tagihan::findOrFail($tagihan->id);
    expect($restoredTagihan->nominal)->toBe(7500)
        ->and($restoredTagihan->bulan)->toBe(7)
        ->and($restoredTagihan->tahun)->toBe(2026)
        ->and($restoredTagihan->status)->toBe('belum_bayar')
        ->and($restoredTagihan->keterangan)->toBe('Data tagihan asli')
        ->and($restoredTagihan->warga_id)->toBe($tagihan->warga_id)
        ->and($restoredTagihan->deleted_by)->toBeNull()
        ->and($restoredTagihan->deletion_reason)->toBeNull()
        ->and(Pembayaran::where('tagihan_id', $tagihan->id)->count())->toBe(1)
        ->and(Pembayaran::findOrFail($pembayaran->id)->status)->toBe('pending');
});

it('allows an overdue bill without a successful payment to be deleted', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tagihan = createTagihanForDeletionTest(['status' => 'terlambat']);

    $this->actingAs($admin)
        ->delete(route('tagihan.destroy', $tagihan), [
            'deletion_reason' => 'Kesalahan periode tagihan',
        ])
        ->assertRedirect(route('tagihan.index'))
        ->assertSessionHas('success', 'Tagihan berhasil dihapus.');

    expect(Tagihan::onlyTrashed()->find($tagihan->id)->deletion_reason)
        ->toBe('Kesalahan periode tagihan');
});

it('rejects deletion of a bill marked as paid with the required message', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tagihan = createTagihanForDeletionTest(['status' => 'lunas']);

    $this->actingAs($admin)
        ->delete(route('tagihan.destroy', $tagihan), [
            'deletion_reason' => 'Data tidak sesuai',
        ])
        ->assertRedirect(route('tagihan.index'))
        ->assertSessionHas('error', 'Tagihan ini sudah lunas dan memiliki riwayat pembayaran. Penghapusan tidak diizinkan.');

    expect(Tagihan::find($tagihan->id))->not->toBeNull()
        ->and(Tagihan::onlyTrashed()->find($tagihan->id))->toBeNull();
});

it('rejects deletion when a successful payment exists even if the bill status is unpaid', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tagihan = createTagihanForDeletionTest(['status' => 'belum_bayar']);
    $pembayaran = Pembayaran::create([
        'tagihan_id' => $tagihan->id,
        'metode' => 'cash',
        'jumlah_bayar' => $tagihan->nominal,
        'status' => 'berhasil',
        'waktu_bayar' => '2026-07-19 10:00:00',
    ]);

    $this->actingAs($admin)
        ->delete(route('tagihan.destroy', $tagihan), [
            'deletion_reason' => 'Data ganda',
        ])
        ->assertRedirect(route('tagihan.index'))
        ->assertSessionHas('error', 'Tagihan ini sudah lunas dan memiliki riwayat pembayaran. Penghapusan tidak diizinkan.');

    expect(Tagihan::find($tagihan->id))->not->toBeNull()
        ->and(Pembayaran::find($pembayaran->id))->not->toBeNull();
});

it('requires a non-empty deletion reason', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tagihan = createTagihanForDeletionTest();

    $this->actingAs($admin)
        ->from(route('tagihan.index'))
        ->delete(route('tagihan.destroy', $tagihan), [
            'deletion_reason' => '   ',
        ])
        ->assertRedirect(route('tagihan.index'))
        ->assertSessionHasErrors('deletion_reason');

    expect(Tagihan::find($tagihan->id))->not->toBeNull();
});

it('allows only admins to delete bills', function () {
    $tagihan = createTagihanForDeletionTest();

    foreach (['petugas', 'warga'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->delete(route('tagihan.destroy', $tagihan), [
                'deletion_reason' => 'Data tidak sesuai',
            ])
            ->assertForbidden();
    }

    expect(Tagihan::find($tagihan->id))->not->toBeNull();
});

it('allows admins to view deleted bills and restore them without creating a duplicate bill', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tagihan = createTagihanForDeletionTest();
    $tagihan->delete();

    $this->actingAs($admin)
        ->get(route('tagihan.deleted'))
        ->assertOk()
        ->assertSee('Warga Tagihan Test')
        ->assertSee('Pulihkan');

    $this->post(route('tagihan.restore', $tagihan->id))
        ->assertRedirect(route('tagihan.deleted'))
        ->assertSessionHas('success', 'Tagihan berhasil dipulihkan.');

    expect(Tagihan::where('warga_id', $tagihan->warga_id)
        ->where('bulan', $tagihan->bulan)
        ->where('tahun', $tagihan->tahun)
        ->count())->toBe(1);
});

it('restricts deleted bill history and restoration to admins', function () {
    $tagihan = createTagihanForDeletionTest();
    $tagihan->delete();

    foreach (['petugas', 'warga'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('tagihan.deleted'))
            ->assertForbidden();

        $this->post(route('tagihan.restore', $tagihan->id))
            ->assertForbidden();
    }

    expect(Tagihan::onlyTrashed()->find($tagihan->id))->not->toBeNull();
});

it('does not restore a bill when the same resident already has an active bill for that period', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $deletedTagihan = createTagihanForDeletionTest();
    $deletedTagihan->delete();
    $activeTagihan = Tagihan::create([
        'warga_id' => $deletedTagihan->warga_id,
        'bulan' => $deletedTagihan->bulan,
        'tahun' => $deletedTagihan->tahun,
        'nominal' => 6000,
        'jatuh_tempo' => '2026-07-31',
        'status' => 'belum_bayar',
    ]);

    $this->actingAs($admin)
        ->post(route('tagihan.restore', $deletedTagihan->id))
        ->assertRedirect(route('tagihan.deleted'))
        ->assertSessionHas('warning');

    expect(Tagihan::count())->toBe(1)
        ->and(Tagihan::first()->id)->toBe($activeTagihan->id)
        ->and(Tagihan::onlyTrashed()->find($deletedTagihan->id))->not->toBeNull();
});

it('generates twelve monthly bills for an annual billing request', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $warga = Warga::create([
        'nik' => '3200000000003001',
        'nama_kepala_keluarga' => 'Warga Tahunan',
        'alamat' => 'Jalan Tahunan',
        'rt' => '001',
        'rw' => '001',
        'status' => 'aktif',
    ]);

    $this->actingAs($admin)
        ->post(route('tagihan.generate-tahunan.store'), [
            'tahun' => 2027,
            'nominal' => 6000,
            'keterangan' => 'Iuran air tahunan',
            'warga_ids' => [$warga->id],
        ])
        ->assertRedirect(route('tagihan.index', ['tahun' => 2027]))
        ->assertSessionHas('success');

    expect(Tagihan::where('warga_id', $warga->id)
        ->where('tahun', 2027)
        ->count())->toBe(12);

    expect(Tagihan::where('warga_id', $warga->id)
        ->where('tahun', 2027)
        ->where('nominal', 6000)
        ->count())->toBe(12);

    expect(Tagihan::where('warga_id', $warga->id)
        ->where('tahun', 2027)
        ->where('bulan', 2)
        ->value('jatuh_tempo'))->toBe('2027-02-28');

    expect(Tagihan::where('warga_id', $warga->id)
        ->where('tahun', 2027)
        ->where('bulan', 12)
        ->value('jatuh_tempo'))->toBe('2027-12-31');
});

it('skips existing periods and prevents duplicate annual generation', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $warga = Warga::create([
        'nik' => '3200000000003002',
        'nama_kepala_keluarga' => 'Warga Duplikasi',
        'alamat' => 'Jalan Duplikasi',
        'rt' => '002',
        'rw' => '001',
        'status' => 'aktif',
    ]);

    foreach ([1, 2, 3] as $bulan) {
        Tagihan::create([
            'warga_id' => $warga->id,
            'bulan' => $bulan,
            'tahun' => 2027,
            'nominal' => 5000,
            'jatuh_tempo' => sprintf('2027-%02d-28', $bulan),
            'status' => 'lunas',
            'keterangan' => 'Tagihan lama',
        ]);
    }

    $payload = [
        'tahun' => 2027,
        'nominal' => 6000,
        'warga_ids' => [$warga->id],
    ];

    $this->actingAs($admin)
        ->post(route('tagihan.generate-tahunan.store'), $payload)
        ->assertRedirect(route('tagihan.index', ['tahun' => 2027]))
        ->assertSessionHas('success');

    expect(Tagihan::where('warga_id', $warga->id)
        ->where('tahun', 2027)
        ->count())->toBe(12);

    expect(Tagihan::where('warga_id', $warga->id)
        ->whereIn('bulan', [1, 2, 3])
        ->where('tahun', 2027)
        ->pluck('nominal')
        ->every(fn ($nominal) => $nominal === 5000))->toBeTrue();

    $this->post(route('tagihan.generate-tahunan.store'), $payload)
        ->assertSessionHas('success');

    expect(Tagihan::where('warga_id', $warga->id)
        ->where('tahun', 2027)
        ->count())->toBe(12);
});

it('uses february 29 in leap years for annual due dates', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $warga = Warga::create([
        'nik' => '3200000000003003',
        'nama_kepala_keluarga' => 'Warga Kabisat',
        'alamat' => 'Jalan Kabisat',
        'rt' => '003',
        'rw' => '001',
        'status' => 'aktif',
    ]);

    $this->actingAs($admin)
        ->post(route('tagihan.generate-tahunan.store'), [
            'tahun' => 2028,
            'nominal' => 6000,
            'warga_ids' => [$warga->id],
        ])
        ->assertRedirect(route('tagihan.index', ['tahun' => 2028]));

    expect(Tagihan::where('warga_id', $warga->id)
        ->where('tahun', 2028)
        ->where('bulan', 2)
        ->value('jatuh_tempo'))->toBe('2028-02-29');
});

it('restricts annual generation routes and page to admins', function () {
    foreach (['petugas', 'warga'] as $role) {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route('tagihan.generate-tahunan.form'))
            ->assertForbidden();

        $this->post(route('tagihan.generate-tahunan.store'), [
            'tahun' => 2027,
            'nominal' => 6000,
            'warga_ids' => [],
        ])->assertForbidden();
    }
});
