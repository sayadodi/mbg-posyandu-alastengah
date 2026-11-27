<?php

namespace App\Models;

use App\Http\Controllers\PortalController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dusun extends Model
{
    protected $table = 'dusun';

    protected $fillable = [
        'nama',
        'keterangan',
    ];

    protected static function booted(): void
    {
        static::saved(static fn () => PortalController::clearPublicStatsCache());
        static::deleted(static fn () => PortalController::clearPublicStatsCache());
    }

    public function penerima(): HasMany
    {
        return $this->hasMany(Penerima::class, 'dusun_id');
    }

    public function masterIbu(): HasMany
    {
        return $this->hasMany(MasterIbu::class, 'dusun_id');
    }
}

