<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KolomDinamis extends Model
{
    protected $table = 'kolom_dinamis';

    protected $fillable = [
        'kategori_id',
        'nama_kolom',
        'tipe_data',
        'opsi',
        'wajib',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'wajib' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriPenerima::class, 'kategori_id');
    }

    public function nilaiKolom(): HasMany
    {
        return $this->hasMany(NilaiKolomDinamis::class, 'kolom_id');
    }

    /**
     * Pecah daftar opsi untuk tipe_data = 'select'.
     */
    public function opsiList(): array
    {
        if (empty($this->opsi)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $this->opsi))));
    }
}

