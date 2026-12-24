<?php

namespace App\Enums;

use App\Models\Panen;
use Illuminate\Database\Eloquent\Builder;

/** Tab di halaman admin Panen. Dihitung dari status panen, jadi tidak disimpan. */
enum KelompokPanen: string
{
    case Berjalan = 'berjalan';
    case Selesai = 'selesai';

    public static function dari(Panen $panen): self
    {
        return $panen->status->berakhir() ? self::Selesai : self::Berjalan;
    }

    /** @param Builder<Panen> $query */
    public function saring(Builder $query): void
    {
        $berakhir = array_filter(StatusPanen::cases(), fn (StatusPanen $status) => $status->berakhir());

        $this === self::Selesai ? $query->whereIn('status', $berakhir) : $query->whereNotIn('status', $berakhir);
    }

    public function label(): string
    {
        return match ($this) {
            self::Berjalan => 'Berjalan',
            self::Selesai => 'Selesai',
        };
    }
}
