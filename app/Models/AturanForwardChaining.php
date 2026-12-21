<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AturanForwardChaining extends Model
{
    protected $table = 'aturan_forward_chaining';
    public $timestamps = false;

    protected $fillable = [
        'kode_rule',
        'kriteria_penilaian_id',
        'operator',
        'batas_skor',
        'kondisi_tren_wma',
        'judul_rekomendasi',
        'detail_latihan',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'batas_skor' => 'decimal:2',
            'status_aktif' => 'boolean',
        ];
    }

    public function kriteriaPenilaian(): BelongsTo
    {
        return $this->belongsTo(KriteriaPenilaian::class);
    }

    public function detailRekomendasi(): HasMany
    {
        return $this->hasMany(DetailRekomendasi::class);
    }
}