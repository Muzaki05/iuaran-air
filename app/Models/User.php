<?php

namespace App\Models;

use App\Models\AktivitasLog;
use App\Models\Warga;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'rt',
        'status',
        'photo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Relasi ke warga
    public function warga()
    {
        return $this->hasOne(Warga::class);
    }

    // Relasi ke aktivitas log
    public function aktivitasLogs()
    {
        return $this->hasMany(AktivitasLog::class);
    }

}