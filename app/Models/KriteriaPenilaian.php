<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KriteriaPenilaian extends Model
{
    protected $table = 'kriteria_penilaian';
    public $timestamps = false;

    protected $fillable = [
        'kode_kriteria',
        'nama_kriteria',
        'standar_minimum',
        'deskripsi_rubrik',
    ];

    protected function casts(): array
    {
        return [
            'standar_minimum' => 'decimal:2',
        ];
    }

    public function detailNilaiKriteria(): HasMany
    {
        return $this->hasMany(DetailNilaiKriteria::class);
    }

    public function aturanForwardChaining(): HasMany
    {
        return $this->hasMany(AturanForwardChaining::class);
    }

    public function hasilWmaRekomendasi(): HasMany
    {
        return $this->hasMany(HasilWmaRekomendasi::class);
    }
}