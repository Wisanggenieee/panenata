<?php

namespace App\Support;

class NomorHp
{
    public const POLA = '/^08\d{8,11}$/';

    /** AB-04: "+62 812-3456-7890", "62812...", dan "0812..." dianggap satu nomor yang sama. */
    public static function rapikan(mixed $nomor): ?string
    {
        if (! is_string($nomor)) {
            return null;
        }

        return preg_replace('/^(?:62|(?=8))0?/', '0', preg_replace('/\D/', '', $nomor)) ?: null;
    }

    /** "081234567890" menjadi "0812-3456-7890", supaya mudah dibaca. */
    public static function tulis(?string $nomor): string
    {
        return $nomor ? preg_replace('/^(\d{4})(\d{4})(\d+)$/', '$1-$2-$3', $nomor) : 'Belum diisi';
    }
}
