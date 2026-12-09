<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

test('importing warga from excel does not create login accounts', function () {
    $spreadsheet = new Spreadsheet();
    $spreadsheet->getActiveSheet()->fromArray([
        ['NIK', 'Nama Kepala Keluarga', 'Alamat', 'RT', 'RW', 'No HP', 'Status'],
        ['3201010101010001', 'Ahmad Santoso', 'Desa Cibuntu', '01', '02', '081234567890', 'aktif'],
    ], null, 'A1');

    $temporaryFile = tempnam(sys_get_temp_dir(), 'warga-import-');

    try {
        (new Xlsx($spreadsheet))->save($temporaryFile);
        $excelContent = file_get_contents($temporaryFile);
    } finally {
        unlink($temporaryFile);
        $spreadsheet->disconnectWorksheets();
    }

    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->post(route('warga.import'), [
        'file_excel' => UploadedFile::fake()->createWithContent('warga.xlsx', $excelContent),
    ]);

    $response->assertRedirect(route('warga.index'));
    $response->assertSessionHas('success', 'Import Excel selesai. 1 data warga diproses, 0 baris tidak valid dilewati.');
    $this->assertDatabaseHas('warga', ['nik' => '3201010101010001']);
    $this->assertDatabaseCount('users', 1);
});
