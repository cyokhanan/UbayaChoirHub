<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenilaianEvaluasi extends Model
{
    protected $table = 'penilaian_evaluasi';

    # Catatan: kolom target_key adalah generated column di MySQL, jadi sengaja tidak dimasukkan ke $fillable
    protected $fillable = [
        'jadwal_latihan_id',
        'pelatih_id',
        'tipe_evaluasi',
        'jenis_suara_id',
        'rata_rata_sesi',
        'catatan_pelatih',
    ];

    protected function casts(): array
    {
        return [
            'rata_rata_sesi' => 'decimal:2',
        ];
    }

    public function jadwalLatihan(): BelongsTo
    {
        return $this->belongsTo(JadwalLatihan::class);
    }

    public function pelatih(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelatih_id');
    }

    public function jenisSuara(): BelongsTo
    {
        return $this->belongsTo(JenisSuara::class);
    }

    public function detailNilaiKriteria(): HasMany
    {
        return $this->hasMany(DetailNilaiKriteria::class);
    }
}