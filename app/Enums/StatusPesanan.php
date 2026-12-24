<?php

namespace App\Enums;

enum StatusPesanan: string
{
    case MenungguDp = 'menunggu_dp';
    case DpDiterima = 'dp_diterima';
    case KuotaDibagi = 'kuota_dibagi';
    case Lunas = 'lunas';
    case Diambil = 'diambil';
    case Batal = 'batal';
    case Dikembalikan = 'dikembalikan';
    case Hangus = 'hangus';

    /** @return list<self> Pesanan yang belum berakhir. */
    public static function berjalan(): array
    {
        return [self::MenungguDp, self::DpDiterima, self::KuotaDibagi, self::Lunas];
    }

    /** @return list<self> Pesanan yang ikut dihitung sebagai "dipesan". Yang batal dan dikembalikan tidak. */
    public static function terhitung(): array
    {
        return [...self::berjalan(), self::Diambil, self::Hangus];
    }

    /** @return list<self> Pesanan yang sudah dibayar penuh, jadi punya nota. */
    public static function bernota(): array
    {
        return [self::Lunas, self::Diambil];
    }

    public function label(): string
    {
        return match ($this) {
            self::MenungguDp => 'Menunggu DP',
            self::DpDiterima => 'DP diterima',
            self::KuotaDibagi => 'Kuota dibagi',
            self::Lunas => 'Lunas',
            self::Diambil => 'Diambil',
            self::Batal => 'Batal',
            self::Dikembalikan => 'Dikembalikan',
            self::Hangus => 'Hangus',
        };
    }

    /** Warna label status: hijau, kuning, merah, atau abu. */
    public function warna(): string
    {
        return match ($this) {
            self::MenungguDp, self::KuotaDibagi => 'kuning',
            self::DpDiterima, self::Lunas, self::Diambil => 'hijau',
            self::Batal, self::Hangus => 'merah',
            self::Dikembalikan => 'abu',
        };
    }
}
