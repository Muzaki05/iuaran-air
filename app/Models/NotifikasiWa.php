<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotifikasiWa extends Model
{
    protected $table = 'notifikasi_was';

    protected $fillable = [
        'tagihan_id',
        'warga_id',
        'nama_penerima',
        'no_hp',
        'periode',
        'pesan_singkat',
        'pesan_lengkap',
        'status',
        'keterangan',
        'dikirim_pada',
    ];

    protected $casts = [
        'dikirim_pada' => 'datetime',
    ];

    public function tagihan()
    {
        return $this->belongsTo(Tagihan::class, 'tagihan_id');
    }

    public function warga()
    {
        return $this->belongsTo(Warga::class, 'warga_id');
    }
}