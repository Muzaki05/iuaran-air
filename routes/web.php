<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TagihanController;
use App\Http\Controllers\WargaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('tagihan.index');
});

Route::post('/midtrans/notification', MidtransNotificationController::class)
    ->name('midtrans.notification');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {

    // Rute Template Excel, Import, Generate Akun & Export Kredensial Warga diletakkan sebelum resource agar tidak bentrok dengan {warga}
    Route::get('warga/template-excel', [WargaController::class, 'downloadTemplate'])->name('warga.template-excel');
    Route::post('warga/import', [WargaController::class, 'import'])->name('warga.import');
    Route::post('warga/generate-akun', [WargaController::class, 'generateAkun'])->name('warga.generate-akun');
    Route::post('warga/export-kredensial', [WargaController::class, 'exportKredensial'])->name('warga.export-kredensial');
    Route::put('warga/{warga}/password', [WargaController::class, 'updatePassword'])
        ->middleware('role:admin')
        ->name('warga.password.update');

    Route::resource('warga', WargaController::class);

    // ==========================================
    // RUTE MODUL TAGIHAN & GENERATE BULANAN
    // ==========================================
    // Rute Generate Tagihan Bulanan (Harus diletakkan di atas resource 'tagihan' agar tidak dianggap parameter {id})
    Route::get('/tagihan/generate', [TagihanController::class, 'createGenerate'])->name('tagihan.generate.form');
    Route::post('/tagihan/generate', [TagihanController::class, 'storeGenerate'])->name('tagihan.generate.store');
    Route::middleware('role:admin')->group(function () {
        Route::get('/tagihan/generate-tahunan', [TagihanController::class, 'createGenerateTahunan'])->name('tagihan.generate-tahunan.form');
        Route::post('/tagihan/generate-tahunan', [TagihanController::class, 'storeGenerateTahunan'])->name('tagihan.generate-tahunan.store');
    });

    // Rute Notifikasi WhatsApp Tagihan (diletakkan sebelum resource 'tagihan' agar aman)
    Route::post('/tagihan/kirim-wa-massal', [TagihanController::class, 'kirimPengingatMassal'])->name('tagihan.kirim-wa.massal');
    Route::post('/tagihan/{id}/kirim-wa', [TagihanController::class, 'kirimPengingat'])->name('tagihan.kirim-wa');

    Route::middleware('role:admin')->group(function () {
        Route::get('/tagihan/terhapus', [TagihanController::class, 'deleted'])->name('tagihan.deleted');
        Route::post('/tagihan/{id}/restore', [TagihanController::class, 'restore'])->name('tagihan.restore');
    });

    Route::resource('tagihan', TagihanController::class);

    // ==========================================
    // RUTE MODUL PEMBAYARAN & MIDTRANS
    // ==========================================
    Route::middleware('role:admin')->group(function () {
        Route::get('/pembayaran/koreksi/riwayat', [PembayaranController::class, 'koreksiIndex'])->name('pembayaran.koreksi.index');
        Route::post('/pembayaran/{id}/koreksi', [PembayaranController::class, 'koreksi'])->name('pembayaran.koreksi');
    });

    Route::get('/pembayaran/export', [PembayaranController::class, 'export'])->name('pembayaran.export');
    Route::resource('pembayaran', PembayaranController::class);

    // Rute untuk mengambil Snap Token Midtrans (QRIS / Online Payment)
    Route::post('/pembayaran/{id}/snap-token', [PembayaranController::class, 'generateSnapToken'])->name('pembayaran.snap');
    Route::post('/pembayaran/{id}/sync-status', [PembayaranController::class, 'syncMidtransStatus'])->name('pembayaran.sync');

    // ==========================================
    // RUTE KHUSUS ADMIN: LAPORAN & PENGATURAN
    // ==========================================
    Route::middleware('role:admin')->group(function () {
        // RUTE MODUL LAPORAN KEUANGAN
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export/excel', [LaporanController::class, 'exportExcel'])->name('laporan.export.excel');
        Route::get('/laporan/export/pdf', [LaporanController::class, 'exportPdf'])->name('laporan.export.pdf');

        // RUTE MODUL PENGATURAN SISTEM
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan/desa', [PengaturanController::class, 'updateDesa'])->name('pengaturan.desa.update');
        Route::post('/pengaturan/pengguna', [PengaturanController::class, 'storePengguna'])->name('pengaturan.pengguna.store');
        Route::put('/pengaturan/hak-akses', [PengaturanController::class, 'updateHakAkses'])->name('pengaturan.hak-akses.update');
        Route::post('/pengaturan/backup', [PengaturanController::class, 'backupDatabase'])->name('pengaturan.backup');
        Route::post('/pengaturan/clear-cache', [PengaturanController::class, 'clearCache'])->name('pengaturan.clear-cache');
    });

    // Profil Pengguna
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

});

require __DIR__.'/auth.php';