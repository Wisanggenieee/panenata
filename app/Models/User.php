<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Peran;
use App\Enums\StatusAkun;
use App\Enums\StatusPersetujuan;
use App\Models\Concerns\BisaDikembalikan;
use App\Services\SimpanFoto;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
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
    use BisaDikembalikan, HasFactory, Notifiable, Prunable, SoftDeletes;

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

    /** U-13: hanya petani aktif yang profilnya sudah disetujui admin. */
    public function bolehBukaPanen(): bool
    {
        return $this->peran === Peran::Petani && $this->aktif()
            && $this->profilPetani?->status_persetujuan === StatusPersetujuan::Disetujui;
    }

    /** Mencari petani dari nama atau desanya. */
    #[Scope]
    protected function cariPetani(Builder $query, string $kata): void
    {
        if ($kata === '') {
            return;
        }

        $pola = '%'.addcslashes($kata, '%_\\').'%';
        $query->where(fn (Builder $query) => $query
            ->whereLike('name', $pola)
            ->orWhereHas('profilPetani', fn (Builder $profil) => $profil->whereLike('desa', $pola)));
    }

    /** Mencari pembeli dari nama atau nomor HP-nya. */
    #[Scope]
    protected function cariPembeli(Builder $query, string $kata): void
    {
        if ($kata === '') {
            return;
        }

        $angka = preg_replace('/\D/', '', $kata);
        $query->where(fn (Builder $query) => $query
            ->whereLike('name', '%'.addcslashes($kata, '%_\\').'%')
            ->when($angka !== '', fn (Builder $query) => $query->orWhereLike('no_hp', "%$angka%")));
    }

    /** AB-14: pernah memesan atau pernah membuka panen, termasuk panen yang sudah dihapus. */
    public function punyaTransaksi(): bool
    {
        return $this->pesanan()->exists() || $this->panen()->withTrashed()->exists();
    }

    /** Dihapus permanen setelah 30 hari. */
    public function prunable(): Builder
    {
        return static::query()->lewatMasaSimpan()->doesntHave('pesanan')
            ->whereDoesntHave('panen', fn (Builder $panen) => $panen->withTrashed());
    }

    protected function pruning(): void
    {
        if ($this->profilPetani) {
            app(SimpanFoto::class)->hapus($this->profilPetani->foto_lahan);
            $this->profilPetani->delete();
        }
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

    /** Pesanan yang masuk ke panen petani ini. */
    public function pesananMasuk(): HasManyThrough
    {
        return $this->hasManyThrough(Pesanan::class, Panen::class, 'petani_id');
    }

    /** Pesanan yang dibuat pembeli ini. */
    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'pembeli_id');
    }

    /** Semua pembayaran dari pesanan pembeli ini. */
    public function pembayaran(): HasManyThrough
    {
        return $this->hasManyThrough(Pembayaran::class, Pesanan::class, 'pembeli_id');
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
