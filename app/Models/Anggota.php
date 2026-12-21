<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Anggota extends Model
{
    protected $table = 'anggota';
    public $timestamps = false;

    protected $fillable = ['user_id', 'jenis_suara_id', 'nrp', 'angkatan', 'status_aktif'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jenisSuara(): BelongsTo
    {
        return $this->belongsTo(JenisSuara::class);
    }
}