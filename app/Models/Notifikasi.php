<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    use HasFactory;

    protected $table = 'notifikasi';

    protected $fillable = [
        'warga_id',
        'judul',
        'pesan',
        'jenis',
        'status',
        'waktu_kirim',
        'dibaca_pada',
    ];

    /**
     * Relasi ke Warga.
     */
    public function warga()
    {
        return $this->belongsTo(Warga::class);
    }
}