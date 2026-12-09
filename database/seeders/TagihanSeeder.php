<?php

namespace Database\Seeders;

use App\Models\Tagihan;
use App\Models\Warga;
use Illuminate\Database\Seeder;

class TagihanSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Warga::all() as $warga) {
            Tagihan::create([
                'warga_id'     => $warga->id,
                'bulan'        => 7,
                'tahun'        => 2026,
                'nominal'      => 5000,
                'jatuh_tempo'  => '2026-07-31',
                'status'       => 'belum_bayar',
                'keterangan'   => 'Tagihan bulan Juli 2026',
            ]);
        }
    }
}