<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isPelatih(): bool
    {
        return $this->role === 'pelatih';
    }

    public function isAnggota(): bool
    {
        return $this->role === 'anggota';
    }

    public function anggota(): HasOne
    {
        return $this->hasOne(Anggota::class);
    }

    public function penilaianEvaluasi(): HasMany
    {
        return $this->hasMany(PenilaianEvaluasi::class, 'pelatih_id');
    }
}
