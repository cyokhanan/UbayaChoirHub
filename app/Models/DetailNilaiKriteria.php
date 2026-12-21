<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailNilaiKriteria extends Model
{
    protected $table = 'detail_nilai_kriteria';
    public $timestamps = false;

    protected $fillable = [
        'penilaian_evaluasi_id',
        'kriteria_penilaian_id',
        'nilai',
        'status_ambang',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
        ];
    }

    public function penilaianEvaluasi(): BelongsTo
    {
        return $this->belongsTo(PenilaianEvaluasi::class);
    }

    public function kriteriaPenilaian(): BelongsTo
    {
        return $this->belongsTo(KriteriaPenilaian::class);
    }
}