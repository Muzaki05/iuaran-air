<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $fillable = [
        'nama_desa',
        'kecamatan',
        'kabupaten',
        'nama_pengelola',
        'kontak_pengelola',
        'tarif_iuran_air',
        'tanggal_jatuh_tempo',
        'last_backup_at',
        'last_backup_file',
    ];

    protected function casts(): array
    {
        return [
            'last_backup_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate([]);
    }
}
