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
     * Membagi per orang, bukan per pesanan. Tanpa ini, orang yang memecah pesanan 80 kg
     * menjadi 8 kali 10 kg akan dianggap 8 pembeli kecil dan dapat lebih banyak.
     *
     * @param  array<int|string, int>  $pesanan  Berat tiap pesanan dalam ons, urut dari yang lebih dulu
     * @param  array<int|string, int>  $pemesan  Nomor pembeli tiap pesanan, dengan kunci yang sama
     * @return array<int|string, int> Jatah tiap pesanan dalam ons
     */
    public static function bagiPerOrang(int $hasil, array $pesanan, array $pemesan): array
    {
        $milik = [];

        foreach ($pesanan as $kunci => $dipesan) {
            $milik[$pemesan[$kunci]][$kunci] = $dipesan;
        }

        $jatah = $pesanan;

        foreach (self::bagi($hasil, array_map(array_sum(...), $milik)) as $orang => $jatahOrang) {
            $jatah = array_replace($jatah, self::bagi($jatahOrang, $milik[$orang]));
        }

        return $jatah;
    }

    /**
     * Cerita pembagiannya putaran demi putaran, untuk ditunjukkan ke admin.
     * Tiap putaran memenuhi semua pesanan yang tidak lebih besar dari jatah ratanya.
     *
     * @param  array<int|string, int>  $pesanan  Berat tiap orang dalam ons
     * @return list<array{awal: int, rata: int, cukup: list<int|string>, belum: list<int|string>}>
     */
    public static function langkah(int $hasil, array $pesanan): array
    {
        $langkah = [];

        while ($pesanan && $hasil > 0) {
            $rata = intdiv($hasil, count($pesanan));
            $cukup = array_filter($pesanan, fn (int $dipesan) => $dipesan <= $rata);
            $belum = array_diff_key($pesanan, $cukup);
            $langkah[] = ['awal' => $hasil, 'rata' => $rata, 'cukup' => array_keys($cukup), 'belum' => array_keys($belum)];

            if (! $cukup) {
                break;
            }

            $hasil -= array_sum($cukup);
            $pesanan = $belum;
        }

        return $langkah;
    }

    /**
     * Jatah untuk pesanan yang baru mau dibuat, kalau hasilnya sama dengan perkiraan petani.
     *
     * @param  array<int|string, int>  $pesanan  Pesanan yang sudah ada, dalam ons
     * @param  array<int|string, int>  $pemesan  Nomor pembeli tiap pesanan
     */
    public static function perkiraanJatah(int $perkiraan, array $pesanan, array $pemesan, int $dipesan, int $pembeli): int
    {
        return self::bagiPerOrang($perkiraan, $pesanan + ['baru' => $dipesan], $pemesan + ['baru' => $pembeli])['baru'];
    }
}
