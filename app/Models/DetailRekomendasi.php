<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailRekomendasi extends Model
{
    protected $table = 'detail_rekomendasi';
    public $timestamps = true;
    const UPDATED_AT = null;

    protected $fillable = [
        'hasil_wma_rekomendasi_id',
        'aturan_forward_chaining_id',
        'kode_rule',
        'kondisi_if',
        'kesimpulan_then',
    ];

    public function hasilWmaRekomendasi(): BelongsTo
    {
        return $this->belongsTo(HasilWmaRekomendasi::class);
    }

    public function aturanForwardChaining(): BelongsTo
    {
        return $this->belongsTo(AturanForwardChaining::class);
    }
}