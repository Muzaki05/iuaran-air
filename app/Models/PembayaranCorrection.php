<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PembayaranCorrection extends Model
{
    use HasFactory;

    protected $table = 'pembayaran_corrections';

    protected $fillable = [
        'pembayaran_id',
        'corrected_by',
        'original_snapshot',
        'status_before',
        'status_after',
        'reason',
        'correction_note',
        'corrected_at',
    ];

    protected function casts(): array
    {
        return [
            'original_snapshot' => 'array',
            'corrected_at' => 'datetime',
        ];
    }

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class, 'pembayaran_id');
    }

    public function correctedBy()
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }
}
