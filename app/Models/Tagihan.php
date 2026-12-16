<?php

namespace App\Models;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tagihan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tagihan';

    protected $fillable = [
        'warga_id',
        'bulan',
        'tahun',
        'nominal',
        'jatuh_tempo',
        'status',
        'keterangan',
        'deleted_by',
        'deletion_reason',
    ];

    public function getBulanLabelAttribute(): string
    {
        return Carbon::create()->month((int) $this->bulan)->translatedFormat('F');
    }

    /**
     * Relasi ke Warga.
     */
    public function warga()
    {
        return $this->belongsTo(Warga::class);
    }

    /**
     * Relasi ke Pembayaran.
     */
    public function pembayaran()
    {
        return $this->hasOne(Pembayaran::class);
    }

    public function pembayaranTahunan()
    {
        return $this->belongsToMany(Pembayaran::class, 'pembayaran_tagihan', 'tagihan_id', 'pembayaran_id')
            ->withPivot('nominal_saat_bayar')
            ->withTimestamps();
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}