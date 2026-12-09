<?php

namespace Database\Seeders;

use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Database\Seeder;

class PembayaranSeeder extends Seeder
{
    public function run(): void
    {
        $petugas = User::where('role', 'petugas')->first();

        $tagihan = Tagihan::first();

        if ($tagihan && $petugas) {
            Pembayaran::create([
                'tagihan_id'    => $tagihan->id,
                'petugas_id'    => $petugas->id,
                'metode'        => 'cash',
                'jumlah_bayar'  => 5000,
                'catatan'       => 'Pembayaran contoh',
                'status'        => 'berhasil',
                'waktu_bayar'   => now(),
            ]);

            $tagihan->update([
                'status' => 'lunas',
            ]);
        }
    }
}