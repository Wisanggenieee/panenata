<?php

namespace App\Support;

/**
 * Berat dihitung dalam ons (1 ons = 0,1 kg) sebagai bilangan bulat.
 * Angka desimal di komputer bisa meleset sedikit: 0,1 + 0,2 hasilnya 0,30000000000000004.
 */
class Berat
{
    /** "6.7" kg menjadi 67 ons. */
    public static function keOns(int|float|string $kg): int
    {
        return (int) round((float) $kg * 10);
    }

    /** 67 ons menjadi 6.7 kg. */
    public static function keKg(int $ons): float
    {
        return $ons / 10;
    }
}
