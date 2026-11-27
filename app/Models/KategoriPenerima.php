<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class KategoriPenerima extends Model
{
    public const CACHE_KEY = 'mbg_kategori_penerima_all_v1';

    protected $table = 'kategori_penerima';

    protected $fillable = [
        'nama',
        'kode',
        'keterangan',
    ];

    protected static function booted(): void
    {
        static::saved(static fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(static fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function allCached(): Collection
    {
        $cached = Cache::remember(self::CACHE_KEY, now()->addMinutes(10), static fn () => self::orderBy('id')->get());
        if ($cached->isEmpty()) {
            Cache::forget(self::CACHE_KEY);

            return self::orderBy('id')->get();
        }

        return $cached;
    }

    public static function findByKodeOrFail(string $kode): self
    {
        $found = self::allCached()->firstWhere('kode', $kode);

        return $found ?? self::where('kode', $kode)->firstOrFail();
    }

    public function penerima(): HasMany
    {
        return $this->hasMany(Penerima::class, 'kategori_id');
    }

    public function kolomDinamis(): HasMany
    {
        return $this->hasMany(KolomDinamis::class, 'kategori_id');
    }

    /**
     * Ambil kolom dinamis untuk kategori ini (termasuk kolom global kategori_id = null).
     */
    public function kolomAktif(): Collection
    {
        return KolomDinamis::query()
            ->where(function ($query) {
                $query->where('kategori_id', $this->id)
                    ->orWhereNull('kategori_id');
            })
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }
}

