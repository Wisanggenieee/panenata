<?php

namespace App\Enums;

enum StatusPembayaran: string
{
    case Menunggu = 'menunggu';
    case Diterima = 'diterima';
    case Kedaluwarsa = 'kedaluwarsa';
    case Dikembalikan = 'dikembalikan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Diterima => 'Diterima',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::Dikembalikan => 'Dikembalikan',
        };
    }

    /** Warna label status: hijau, kuning, merah, atau abu. */
    public function warna(): string
    {
        return match ($this) {
            self::Menunggu => 'kuning',
            self::Diterima => 'hijau',
            self::Kedaluwarsa => 'merah',
            self::Dikembalikan => 'abu',
        };
    }
}
