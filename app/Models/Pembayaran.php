<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pembayaran extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pembayaran';

    protected $fillable = [
        'tagihan_id',
        'jenis_pembayaran',
        'tahun_pembayaran',
        'petugas_id',
        'metode',
        'jumlah_bayar',
        'bukti_foto',
        'catatan',
        'status',
        'waktu_bayar',
        'midtrans_order_id',
        'midtrans_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'waktu_bayar' => 'datetime',
        ];
    }

    /**
     * Relasi ke Tagihan.
     */
    public function tagihan()
    {
        return $this->belongsTo(Tagihan::class);
    }

    public function tagihanTahunan()
    {
        return $this->belongsToMany(Tagihan::class, 'pembayaran_tagihan', 'pembayaran_id', 'tagihan_id')
            ->withPivot('nominal_saat_bayar')
            ->withTimestamps();
    }

    /**
     * Relasi ke User (Petugas).
     */
    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function koreksi()
    {
        return $this->hasMany(PembayaranCorrection::class, 'pembayaran_id');
    }
}