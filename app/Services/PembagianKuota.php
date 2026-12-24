<?php

namespace App\Services;

/** Pembagian adil (Max-Min Fairness). Hanya berhitung, tidak menyentuh database. */
class PembagianKuota
{
    /**
     * Pesanan kecil dipenuhi dulu, sisanya dibagi rata ke pesanan yang lebih besar.
     *
     * @param  int  $hasil  Hasil timbang dalam ons
     * @param  array<int|string, int>  $pesanan  Berat pesanan dalam ons, urut dari yang memesan lebih dulu
     * @return array<int|string, int> Jatah dalam ons, dengan kunci dan urutan yang sama seperti $pesanan
     */
    public static function bagi(int $hasil, array $pesanan): array
    {
        $jatah = $pesanan;
        $sisaHasil = $hasil;
        $sisaOrang = count($pesanan);

        // asort menjaga urutan yang nilainya sama, jadi pemesan lebih dulu didahulukan.
        asort($pesanan);

        foreach ($pesanan as $kunci => $dipesan) {
            // Dibulatkan ke atas, sehingga sisa pembulatan jatuh ke pesanan terkecil, 1 ons per orang.
            $bagianRata = (int) ceil($sisaHasil / $sisaOrang);

            $jatah[$kunci] = min($dipesan, $bagianRata);
            $sisaHasil -= $jatah[$kunci];
            $sisaOrang--;
        }

        return $jatah;
    }

    /**
     * Jatah untuk pesanan yang baru mau dibuat, kalau hasilnya sama dengan perkiraan petani.
     *
     * @param  array<int|string, int>  $pesananLain  Dalam ons
     */
    public static function perkiraanJatah(int $perkiraan, array $pesananLain, int $pesananBaru): int
    {
        $jatah = self::bagi($perkiraan, [...array_values($pesananLain), $pesananBaru]);

        return end($jatah);
    }
}
