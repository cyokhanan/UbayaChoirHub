<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodeEvaluasi extends Model
{
    protected $table = 'periode_evaluasi';

    protected $fillable = [
        'nama_periode',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_sesi_wma',
        'status_periode',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
        ];
    }

    public function jadwalLatihan(): HasMany
    {
        return $this->hasMany(JadwalLatihan::class)->orderBy('pertemuan_ke');
    }
}