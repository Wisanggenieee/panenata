<?php

namespace App\Enums;

/**
 * Dp dan Pelunasan adalah uang masuk. Pengembalian dan Penyaluran adalah uang keluar.
 */
enum JenisPembayaran: string
{
    case Dp = 'dp';
    case Pelunasan = 'pelunasan';
    case Pengembalian = 'pengembalian';
    case Penyaluran = 'penyaluran';

    public function label(): string
    {
        return match ($this) {
            self::Dp => 'DP',
            self::Pelunasan => 'Pelunasan',
            self::Pengembalian => 'Pengembalian DP',
            self::Penyaluran => 'Penyaluran ke petani',
        };
    }

    /** Warna label status: hijau, kuning, merah, atau abu. */
    public function warna(): string
    {
        return match ($this) {
            self::Dp, self::Pelunasan => 'hijau',
            self::Pengembalian, self::Penyaluran => 'abu',
        };
    }
}
