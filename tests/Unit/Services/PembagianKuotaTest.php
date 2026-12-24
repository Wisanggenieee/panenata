<?php

namespace Tests\Unit\Services;

use App\Services\HitungTagihan;
use App\Services\PembagianKuota;
use App\Support\Berat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PembagianKuotaTest extends TestCase
{
    /** @return array<string, array{float, list<float>}> */
    public static function kasus(): array
    {
        return [
            'U-01 panen kurang' => [70, [10, 30, 30]],
            'U-02 sangat kurang' => [20, [6.7, 6.7, 6.6]],
            'U-03 pas' => [120, [10, 30, 80]],
            'U-04 gagal panen' => [0, [0, 0, 0]],
            'U-05 pengepul dapat 20' => [50, [10, 20, 20]],
            'U-06 berlebih' => [200, [10, 30, 80]],
            'sisa pembulatan 1 ons' => [25, [8.4, 8.3, 8.3]],
            'hasil pecahan' => [33.3, [10, 11.7, 11.6]],
        ];
    }

    /** @param list<float> $harapan */
    #[DataProvider('kasus')]
    public function test_hasil_sama_dengan_hitungan_tangan(float $hasil, array $harapan): void
    {
        $jatah = PembagianKuota::bagi(Berat::keOns($hasil), [100, 300, 800]);

        $this->assertSame(array_map(Berat::keOns(...), $harapan), $jatah);
    }

    public function test_urutan_memesan_tidak_mengubah_jatah_dan_kuncinya_tetap(): void
    {
        $this->assertSame(
            ['pengepul' => 300, 'rina' => 100, 'joko' => 300],
            PembagianKuota::bagi(700, ['pengepul' => 800, 'rina' => 100, 'joko' => 300]),
        );
    }

    public function test_pesanan_sama_besar_mendahulukan_yang_memesan_lebih_dulu(): void
    {
        $this->assertSame([34, 33, 33], PembagianKuota::bagi(100, [500, 500, 500]));
    }

    public function test_u06_kelebihan_hasil_tetap_milik_petani(): void
    {
        $this->assertSame(800, 2000 - array_sum(PembagianKuota::bagi(2000, [100, 300, 800])));
    }

    public function test_tanpa_pesanan_tidak_ada_yang_dibagi(): void
    {
        $this->assertSame([], PembagianKuota::bagi(700, []));
    }

    public function test_200_percobaan_acak_selalu_memenuhi_aturan(): void
    {
        // Angka awal acak ditetapkan, supaya kalau gagal bisa diulang dengan angka yang sama.
        mt_srand(2026);

        for ($i = 0; $i < 200; $i++) {
            $pesanan = array_map(fn () => mt_rand(10, 1500), range(1, mt_rand(1, 12)));
            $hasil = mt_rand(0, 8000);
            $jatah = PembagianKuota::bagi($hasil, $pesanan);
            $pesan = json_encode(compact('hasil', 'pesanan', 'jatah'));

            $this->assertSame(min($hasil, array_sum($pesanan)), array_sum($jatah), "Hasil harus habis dibagi: $pesan");

            foreach ($jatah as $kunci => $dapat) {
                $this->assertLessThanOrEqual($pesanan[$kunci], $dapat, "Jatah melebihi pesanan: $pesan");
                $this->assertGreaterThanOrEqual(0, $dapat, $pesan);

                // Adil: yang belum terpenuhi tidak boleh kalah lebih dari 1 ons dari siapa pun.
                if ($dapat < $pesanan[$kunci]) {
                    $this->assertGreaterThanOrEqual(max($jatah) - 1, $dapat, "Tidak rata: $pesan");
                }
            }
        }
    }

    public function test_perkiraan_jatah_pesanan_baru(): void
    {
        $this->assertSame(300, PembagianKuota::perkiraanJatah(700, [100, 300], [1, 2], 800, 3));
        $this->assertSame(50, PembagianKuota::perkiraanJatah(700, [], [], 50, 3));
        // Orang yang sama memesan lagi: jatahnya digabung, bukan dapat bagian baru.
        $this->assertSame(200, PembagianKuota::perkiraanJatah(700, [100, 300], [3, 2], 800, 3) - 100);
    }

    public function test_memecah_pesanan_tidak_menambah_jatah(): void
    {
        $sekali = PembagianKuota::bagiPerOrang(700, ['a' => 100, 'b' => 300, 'c' => 800], ['a' => 1, 'b' => 2, 'c' => 3]);
        $this->assertSame(['a' => 100, 'b' => 300, 'c' => 300], $sekali);

        $dipecah = PembagianKuota::bagiPerOrang(700, ['a' => 100, 'b' => 300, 'c1' => 400, 'c2' => 400], ['a' => 1, 'b' => 2, 'c1' => 3, 'c2' => 3]);
        $this->assertSame(['a' => 100, 'b' => 300, 'c1' => 150, 'c2' => 150], $dipecah);
    }

    public function test_tagihan_contoh_cabai_di_prd(): void
    {
        $harga = 20000;
        $baris = [[100, 100, 200000, 60000, 140000], [300, 300, 600000, 180000, 420000], [800, 300, 600000, 480000, 120000]];

        foreach ($baris as [$dipesan, $jatah, $total, $dp, $sisa]) {
            $this->assertSame($total, HitungTagihan::total($jatah, $harga));
            $this->assertSame($dp, HitungTagihan::dp($dipesan, $harga));
            $this->assertSame($sisa, HitungTagihan::sisaBayar($dipesan, $jatah, $harga));
            $this->assertSame(0, HitungTagihan::dpKembali($dipesan, $jatah, $harga));
        }
    }

    public function test_u04_gagal_panen_mengembalikan_semua_dp(): void
    {
        $kembali = array_map(fn (int $dipesan) => HitungTagihan::dpKembali($dipesan, 0, 20000), [100, 300, 800]);

        $this->assertSame(720000, array_sum($kembali));
        $this->assertSame(0, HitungTagihan::sisaBayar(800, 0, 20000));
    }

    public function test_u05_kelebihan_dp_pengepul_dikembalikan(): void
    {
        $this->assertSame(80000, HitungTagihan::dpKembali(800, 200, 20000));
        $this->assertSame(0, HitungTagihan::sisaBayar(800, 200, 20000));
    }

    public function test_uang_selalu_rupiah_bulat(): void
    {
        $this->assertSame(833, HitungTagihan::total(1, 8333));
        $this->assertSame(250, HitungTagihan::dp(1, 8333));
    }
}
