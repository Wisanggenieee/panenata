<?php

namespace App\Enums;

enum StatusPersetujuan: string
{
    case Menunggu = 'menunggu';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
        };
    }

    /** Warna label status: hijau, kuning, merah, atau abu. */
    public function warna(): string
    {
        return match ($this) {
            self::Menunggu => 'kuning',
            self::Disetujui => 'hijau',
            self::Ditolak => 'abu',
        };
    }
}
