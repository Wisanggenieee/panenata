<?php

namespace App\Enums;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Tab di halaman admin Pembeli. */
enum KelompokPembeli: string
{
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';
    case Terhapus = 'terhapus';

    public static function dari(User $pembeli): self
    {
        return match (true) {
            $pembeli->trashed() => self::Terhapus,
            $pembeli->aktif() => self::Aktif,
            default => self::Nonaktif,
        };
    }

    /** @param Builder<User> $query */
    public function saring(Builder $query): void
    {
        $query->where('peran', Peran::Pembeli);

        match ($this) {
            self::Aktif => $query->where('status', StatusAkun::Aktif),
            self::Nonaktif => $query->where('status', StatusAkun::Nonaktif),
            self::Terhapus => $query->terhapus(),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Nonaktif => 'Nonaktif',
            self::Terhapus => 'Terhapus',
        };
    }

    /** Warna label status: hijau, kuning, merah, atau abu. */
    public function warna(): string
    {
        return match ($this) {
            self::Aktif => 'hijau',
            self::Nonaktif => 'merah',
            self::Terhapus => 'abu',
        };
    }
}
