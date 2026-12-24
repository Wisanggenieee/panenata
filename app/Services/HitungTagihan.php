<?php

namespace App\Services;

/** Semua hitungan uang satu pesanan. Berat dalam ons (0,1 kg), hasilnya rupiah bulat. */
class HitungTagihan
{
    /** AB-02: DP 30% dari jumlah pesanan. */
    public const PERSEN_DP = 30;

    public static function total(int $ons, int $hargaPerKg): int
    {
        return (int) round($ons * $hargaPerKg / 10);
    }

    /** DP dihitung dari berat yang dipesan, bukan dari jatah. */
    public static function dp(int $dipesan, int $hargaPerKg): int
    {
        return (int) round(self::total($dipesan, $hargaPerKg) * self::PERSEN_DP / 100);
    }

    /** AB-08: kalau DP sudah menutup tagihan, sisa bayarnya Rp0. */
    public static function sisaBayar(int $dipesan, int $jatah, int $hargaPerKg): int
    {
        return max(0, self::total($jatah, $hargaPerKg) - self::dp($dipesan, $hargaPerKg));
    }

    /** AB-08 dan AB-09: kelebihan DP dikembalikan. Kalau jatahnya 0, DP kembali semua. */
    public static function dpKembali(int $dipesan, int $jatah, int $hargaPerKg): int
    {
        return max(0, self::dp($dipesan, $hargaPerKg) - self::total($jatah, $hargaPerKg));
    }
}
