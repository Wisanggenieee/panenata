<?php

namespace App\Enums;

enum Peran: string
{
    case Pembeli = 'pembeli';
    case Petani = 'petani';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Pembeli => 'Pembeli',
            self::Petani => 'Petani',
            self::Admin => 'Admin',
        };
    }

    /** Warna label status: hijau, kuning, merah, atau abu. */
    public function warna(): string
    {
        return match ($this) {
            self::Pembeli, self::Petani => 'hijau',
            self::Admin => 'abu',
        };
    }
}
