<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'username',
        'email',
        'foto_profil',
        'peran',
        'status',
        'sesi_aktif',
        'wajib_ganti_sandi',
        'last_login_at',
        'last_login_ip',
        'failed_login_attempts',
        'locked_until',
        'preferensi_notifikasi_json',
        'preferensi_dashboard_json',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
            'sesi_aktif' => 'boolean',
            'wajib_ganti_sandi' => 'boolean',
            'preferensi_notifikasi_json' => 'array',
            'preferensi_dashboard_json' => 'array',
            'password' => 'hashed',
        ];
    }
}
