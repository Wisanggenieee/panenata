<?php

namespace App\Enums;

use App\Models\Panen;
use Illuminate\Database\Eloquent\Builder;

/** Pilihan urutan di halaman Cari panen. */
enum UrutanPanen: string
{
    case Terdekat = 'terdekat';
    case Termurah = 'termurah';
    case Longgar = 'longgar';

    /** @param Builder<Panen> $query Sudah memakai denganDipesan() */
    public function terapkan(Builder $query): void
    {
        match ($this) {
            self::Terdekat => $query->orderBy('tanggal_panen'),
            self::Termurah => $query->orderBy('harga'),
            self::Longgar => $query->orderByRaw('coalesce(dipesan, 0) * 1.0 / perkiraan_kg'),
        };

        $query->orderBy('id');
    }

    public function label(): string
    {
        return match ($this) {
            self::Terdekat => 'Panen terdekat',
            self::Termurah => 'Harga termurah',
            self::Longgar => 'Paling longgar',
        };
    }
}
