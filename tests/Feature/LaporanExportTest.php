<?php

use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use App\Models\Warga;
use PhpOffice\PhpSpreadsheet\IOFactory;

function createLaporanPembayaran(string $nama, string $nik, string $waktuBayar): Pembayaran
{
    $warga = Warga::create([
        'nik' => $nik,
        'nama_kepala_keluarga' => $nama,
        'alamat' => 'Jalan Laporan',
        'rt' => '001',
        'rw' => '001',
    ]);

    $tanggalBayar = \Carbon\Carbon::parse($waktuBayar);
    $tagihan = Tagihan::create([
        'warga_id' => $warga->id,
        'bulan' => $tanggalBayar->month,
        'tahun' => $tanggalBayar->year,
        'nominal' => 5000,
        'jatuh_tempo' => $tanggalBayar->toDateString(),
        'status' => 'lunas',
    ]);

    return Pembayaran::create([
        'tagihan_id' => $tagihan->id,
        'metode' => 'cash',
        'jumlah_bayar' => 5000,
        'status' => 'berhasil',
        'waktu_bayar' => $tanggalBayar,
    ]);
}

test('excel export contains all matching transactions and a summary sheet', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tanggalTerpilih = now()->startOfMonth()->addDays(2);
    createLaporanPembayaran('Warga Sesuai Filter', '3201010101010001', $tanggalTerpilih->toDateString());
    createLaporanPembayaran('Warga Di Luar Filter', '3201010101010002', now()->subMonths(2)->toDateString());

    $response = $this->actingAs($admin)->get(route('laporan.export.excel', [
        'bulan' => $tanggalTerpilih->month,
        'tahun' => $tanggalTerpilih->year,
    ]));

    $response->assertDownload(sprintf('laporan-keuangan-%02d-%d.xlsx', $tanggalTerpilih->month, $tanggalTerpilih->year));

    $temporaryFile = tempnam(sys_get_temp_dir(), 'laporan-export-');

    try {
        file_put_contents($temporaryFile, $response->streamedContent());
        $spreadsheet = IOFactory::load($temporaryFile);

        expect($spreadsheet->getSheetNames())->toBe(['Ringkasan', 'Rincian Transaksi']);
        expect($spreadsheet->getSheet(0)->getCell('B4')->getValue())->toBe(5000);
        expect($spreadsheet->getSheet(1)->getHighestDataRow())->toBe(2);
        expect($spreadsheet->getSheet(1)->getCell('C2')->getValue())->toBe('Warga Sesuai Filter');
        expect($spreadsheet->getSheet(1)->getCell('D2')->getValue())->toBe('3201010101010001');

        $spreadsheet->disconnectWorksheets();
    } finally {
        unlink($temporaryFile);
    }
});

test('pdf export returns a downloadable pdf using the selected report filters', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tanggalTerpilih = now()->startOfMonth()->addDays(2);
    createLaporanPembayaran('Warga PDF Sesuai', '3201010101010003', $tanggalTerpilih->toDateString());
    createLaporanPembayaran('Warga PDF Di Luar', '3201010101010004', now()->subMonths(2)->toDateString());

    $response = $this->actingAs($admin)->get(route('laporan.export.pdf', [
        'bulan' => $tanggalTerpilih->month,
        'tahun' => $tanggalTerpilih->year,
    ]));

    $response->assertDownload(sprintf('laporan-keuangan-%02d-%d.pdf', $tanggalTerpilih->month, $tanggalTerpilih->year));
    expect(substr($response->getContent(), 0, 5))->toBe('%PDF-');
});
