<?php

namespace Database\Seeders;

use App\Models\Notifikasi;
use App\Models\Warga;
use Illuminate\Database\Seeder;

class NotifikasiSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Warga::all() as $warga) {
            Notifikasi::create([
                'warga_id'      => $warga->id,
                'judul'         => 'Tagihan Baru',
                'pesan'         => 'Tagihan bulan Juli 2026 sebesar Rp5.000 telah diterbitkan.',
                'jenis'         => 'website',
                'status'        => 'pending',
                'waktu_kirim'   => now(),
            ]);
        }
    }
}