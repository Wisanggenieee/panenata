<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Cara menulis uang, berat, dan tanggal, supaya sama di semua halaman. */
class Format
{
    /** 20000 menjadi "Rp20.000". */
    public static function rupiah(int $jumlah): string
    {
        return ($jumlah < 0 ? '-' : '').'Rp'.number_format(abs($jumlah), 0, ',', '.');
    }

    /** 6.7 menjadi "6,7 kg", dan 30.0 menjadi "30 kg". Database mengirim berat sebagai teks. */
    public static function kg(int|float|string $berat): string
    {
        $angka = number_format((float) $berat, 1, ',', '.');

        // Spasi khusus (nbsp) supaya angka dan satuannya tidak terpisah baris.
        return preg_replace('/,0$/', '', $angka)."\u{00A0}kg";
    }

    /** 0.40 menjadi "0,4 hektare". */
    public static function hektare(float|string $luas): string
    {
        return rtrim(rtrim(number_format((float) $luas, 2, ',', '.'), '0'), ',')."\u{00A0}hektare";
    }

    /** "15 Januari 2027". */
    public static function tanggal(CarbonInterface $tanggal): string
    {
        return $tanggal->locale('id')->translatedFormat('j F Y');
    }

    /** "15 Jan", untuk tempat yang sempit. */
    public static function tanggalPendek(CarbonInterface $tanggal): string
    {
        return $tanggal->locale('id')->translatedFormat('j M');
    }

    /** Selamat pagi, siang, sore, atau malam. */
    public static function salam(): string
    {
        return 'Selamat '.match (true) {
            now()->hour < 11 => 'pagi',
            now()->hour < 15 => 'siang',
            now()->hour < 18 => 'sore',
            default => 'malam',
        };
    }

    /** "15 Jan, 10.20", untuk batas waktu. */
    public static function tanggalJam(CarbonInterface $tanggal): string
    {
        return $tanggal->locale('id')->translatedFormat('j M, H.i');
    }
}
