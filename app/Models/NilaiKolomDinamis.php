<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiKolomDinamis extends Model
{
    protected $table = 'nilai_kolom_dinamis';

    protected $fillable = [
        'penerima_id',
        'kolom_id',
        'nilai',
    ];

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(Penerima::class, 'penerima_id');
    }

    public function kolom(): BelongsTo
    {
        return $this->belongsTo(KolomDinamis::class, 'kolom_id');
    }
}

