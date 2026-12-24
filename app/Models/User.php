<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Peran;
use App\Enums\StatusAkun;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// peran dan status sengaja tidak ada di Fillable, supaya tidak bisa diisi lewat form.
#[Fillable(['name', 'email', 'password', 'no_hp'])]
#[Hidden(['password', 'remember_token', 'google_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const PESAN_NONAKTIF = 'Akun ini dinonaktifkan. Hubungi admin.';

    /** Sama dengan nilai bawaan di tabel, supaya terbaca sejak akun baru dibuat. */
    protected $attributes = [
        'peran' => 'pembeli',
        'status' => 'aktif',
    ];

    public function aktif(): bool
    {
        return $this->status === StatusAkun::Aktif;
    }

    public function profilPetani(): HasOne
    {
        return $this->hasOne(ProfilPetani::class);
    }

    /** Panen yang dibuka petani ini. */
    public function panen(): HasMany
    {
        return $this->hasMany(Panen::class, 'petani_id');
    }

    /** Pesanan yang dibuat pembeli ini. */
    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'pembeli_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'peran' => Peran::class,
            'status' => StatusAkun::class,
        ];
    }
}
