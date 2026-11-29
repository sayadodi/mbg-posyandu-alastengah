<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const SESSION_DEV_FULL_ACCESS = 'mbg_dev_full_access';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'dusun_id',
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

    public function dusun(): BelongsTo
    {
        return $this->belongsTo(Dusun::class, 'dusun_id');
    }

    public function isDeveloper(): bool
    {
        return $this->role === 'developer';
    }

    public function hasDeveloperFullAccess(): bool
    {
        if (! $this->isDeveloper()) {
            return false;
        }

        try {
            return (bool) session(self::SESSION_DEV_FULL_ACCESS, false);
        } catch (\Throwable) {
            return false;
        }
    }

    public function canAccessPosyanduData(): bool
    {
        return ! $this->isDeveloper() || $this->hasDeveloperFullAccess();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin' || $this->hasDeveloperFullAccess();
    }

    public function isPetugasDusun(): bool
    {
        return $this->role === 'petugas_dusun';
    }
}
