<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalLatihan extends Model
{
    protected $table = 'jadwal_latihan';

    protected $fillable = [
        'periode_evaluasi_id',
        'nama_event',
        'pertemuan_ke',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'lokasi',
        'materi_lagu',
        'jenis_latihan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
        ];
    }

    public function periodeEvaluasi(): BelongsTo
    {
        return $this->belongsTo(PeriodeEvaluasi::class);
    }

    public function penilaianEvaluasi(): HasMany
    {
        return $this->hasMany(PenilaianEvaluasi::class);
    }

    public function hasilWmaRekomendasi(): HasMany
    {
        return $this->hasMany(HasilWmaRekomendasi::class);
    }
}