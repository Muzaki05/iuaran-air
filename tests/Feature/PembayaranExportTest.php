<?php

use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use App\Models\Warga;
use PhpOffice\PhpSpreadsheet\IOFactory;

it('exports filtered payment history for the petugas RT only', function () {
    $petugas = User::factory()->create([
        'role' => 'petugas',
        'rt' => '001',
    ]);

    $createPayment = function (string $nik, string $name, string $rt, string $status) use ($petugas): void {
        $warga = Warga::create([
            'nik' => $nik,
            'nama_kepala_keluarga' => $name,
            'alamat' => 'Jalan Test',
            'rt' => $rt,
            'rw' => '001',
        ]);
        $tagihan = Tagihan::create([
            'warga_id' => $warga->id,
            'bulan' => 7,
            'tahun' => 2026,
            'nominal' => 50000,
            'jatuh_tempo' => '2026-07-31',
            'status' => 'lunas',
        ]);

        Pembayaran::create([
            'tagihan_id' => $tagihan->id,
            'petugas_id' => $petugas->id,
            'metode' => 'cash',
            'jumlah_bayar' => 50000,
            'status' => $status,
            'waktu_bayar' => now(),
        ]);
    };

    $createPayment('3200000000000001', 'Warga RT 001', '001', 'berhasil');
    $createPayment('3200000000000002', 'Warga RT 002', '002', 'berhasil');
    $createPayment('3200000000000003', 'Pembayaran Pending', '001', 'pending');

    $response = $this->actingAs($petugas)
        ->get(route('pembayaran.export', ['status' => 'lunas']))
        ->assertOk()
        ->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

    $temporaryFile = tempnam(sys_get_temp_dir(), 'pembayaran-export-');

    try {
        file_put_contents($temporaryFile, $response->streamedContent());
        $sheet = IOFactory::load($temporaryFile)->getActiveSheet();

        expect($sheet->getCell('B2')->getValue())->toBe('Warga RT 001')
            ->and($sheet->getHighestRow())->toBe(2);
    } finally {
        unlink($temporaryFile);
    }
});
