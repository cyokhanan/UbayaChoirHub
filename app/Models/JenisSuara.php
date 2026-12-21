<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisSuara extends Model
{
    protected $table = 'jenis_suara';
    public $timestamps = false;

    protected $fillable = ['nama_suara', 'singkatan', 'deskripsi'];

    public function anggota(): HasMany
    {
        return $this->hasMany(Anggota::class);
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