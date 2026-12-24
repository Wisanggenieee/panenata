<?php

namespace App\Enums;

use App\Models\Panen;
use Illuminate\Database\Eloquent\Builder;

/** Tab di halaman admin Panen. Dihitung dari status panen, jadi tidak disimpan. */
enum KelompokPanen: string
{
    case Berjalan = 'berjalan';
    case Selesai = 'selesai';
    case Terhapus = 'terhapus';

    public static function dari(Panen $panen): self
    {
        return match (true) {
            $panen->trashed() => self::Terhapus,
            $panen->status->berakhir() => self::Selesai,
            default => self::Berjalan,
        };
    }

    /** @param Builder<Panen> $query */
    public function saring(Builder $query): void
    {
        $berakhir = array_filter(StatusPanen::cases(), fn (StatusPanen $status) => $status->berakhir());

        match ($this) {
            self::Berjalan => $query->whereNotIn('status', $berakhir),
            self::Selesai => $query->whereIn('status', $berakhir),
            self::Terhapus => $query->terhapus(),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Berjalan => 'Berjalan',
            self::Selesai => 'Selesai',
            self::Terhapus => 'Terhapus',
        };
    }
}
