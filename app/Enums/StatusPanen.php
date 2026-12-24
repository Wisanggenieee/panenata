<?php

namespace App\Enums;

/**
 * "Siap ditimbang" tidak disimpan, karena bisa dihitung dari tanggal panen.
 */
enum StatusPanen: string
{
    case Dibuka = 'dibuka';
    case Ditimbang = 'ditimbang';
    case Dibagi = 'dibagi';
    case MenungguTransfer = 'menunggu_transfer';
    case Selesai = 'selesai';
    case MintaBatal = 'minta_batal';
    case Dibatalkan = 'dibatalkan';

    /** Sudah berakhir, tidak ada lagi yang dikerjakan. */
    public function berakhir(): bool
    {
        return in_array($this, [self::Selesai, self::Dibatalkan], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Dibuka => 'Dibuka',
            self::Ditimbang => 'Siap dibagi',
            self::Dibagi => 'Siap diambil',
            self::MenungguTransfer => 'Menunggu transfer',
            self::Selesai => 'Selesai',
            self::MintaBatal => 'Minta batal',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Warna label status: hijau, kuning, merah, atau abu. */
    public function warna(): string
    {
        return match ($this) {
            self::Dibuka => 'hijau',
            self::Ditimbang, self::Dibagi, self::MenungguTransfer, self::MintaBatal => 'kuning',
            self::Selesai => 'abu',
            self::Dibatalkan => 'merah',
        };
    }
}
