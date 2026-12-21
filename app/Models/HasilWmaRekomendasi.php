<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HasilWmaRekomendasi extends Model
{
    protected $table = 'hasil_wma_rekomendasi';

    protected $fillable = [
        'jadwal_latihan_id',
        'tipe_target',
        'jenis_suara_id',
        'kriteria_penilaian_id',
        'nilai_terakhir',
        'nilai_wma',
        'nilai_wma_sebelumnya',
        'status_tren',
        'peringatan_dini',
    ];

    protected function casts(): array
    {
        return [
            'nilai_terakhir' => 'decimal:2',
            'nilai_wma' => 'decimal:2',
            'nilai_wma_sebelumnya' => 'decimal:2',
            'peringatan_dini' => 'boolean',
        ];
    }

    public function jadwalLatihan(): BelongsTo
    {
        return $this->belongsTo(JadwalLatihan::class);
    }

    public function jenisSuara(): BelongsTo
    {
        return $this->belongsTo(JenisSuara::class);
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