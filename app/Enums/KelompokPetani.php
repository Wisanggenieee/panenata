<?php

namespace App\Enums;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Pengelompokan petani di halaman admin. Dihitung dari status akun dan status persetujuan, jadi tidak disimpan. */
enum KelompokPetani: string
{
    case Menunggu = 'menunggu';
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';
    case Ditolak = 'ditolak';
    case BelumLengkap = 'belum_lengkap';
    case Terhapus = 'terhapus';

    public static function dari(User $petani): self
    {
        if ($petani->trashed()) {
            return self::Terhapus;
        }

        if (! $petani->aktif()) {
            return self::Nonaktif;
        }

        return match ($petani->profilPetani?->status_persetujuan) {
            null => self::BelumLengkap,
            StatusPersetujuan::Menunggu => self::Menunggu,
            StatusPersetujuan::Disetujui => self::Aktif,
            StatusPersetujuan::Ditolak => self::Ditolak,
        };
    }

    /** @param Builder<User> $query */
    public function saring(Builder $query): void
    {
        if ($this === self::Terhapus) {
            $query->where('peran', Peran::Petani)->terhapus();

            return;
        }

        $query->where('peran', Peran::Petani)
            ->where('status', $this === self::Nonaktif ? StatusAkun::Nonaktif : StatusAkun::Aktif);

        match ($this) {
            self::Menunggu => $query->whereRelation('profilPetani', 'status_persetujuan', StatusPersetujuan::Menunggu),
            self::Aktif => $query->whereRelation('profilPetani', 'status_persetujuan', StatusPersetujuan::Disetujui),
            self::Ditolak => $query->whereRelation('profilPetani', 'status_persetujuan', StatusPersetujuan::Ditolak),
            self::BelumLengkap => $query->doesntHave('profilPetani'),
            self::Nonaktif, self::Terhapus => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Aktif => 'Aktif',
            self::Nonaktif => 'Nonaktif',
            self::Ditolak => 'Ditolak',
            self::BelumLengkap => 'Belum lengkap',
            self::Terhapus => 'Terhapus',
        };
    }

    /** Warna label status: hijau, kuning, merah, atau abu. */
    public function warna(): string
    {
        return match ($this) {
            self::Menunggu => 'kuning',
            self::Aktif => 'hijau',
            self::Nonaktif => 'merah',
            self::Ditolak, self::BelumLengkap, self::Terhapus => 'abu',
        };
    }
}
