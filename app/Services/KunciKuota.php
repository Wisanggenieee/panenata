<?php

namespace App\Services;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPanen;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Support\Berat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Menghitung pembagian satu panen, lalu menguncinya. */
class KunciKuota
{
    /**
     * Pembagian kalau hasilnya sekian ons. Tidak menyimpan apa pun.
     *
     * @param  Collection<int, Pesanan>  $pesanan
     * @return Collection<int, array{pesanan: Pesanan, dipesan: int, jatah: int, total: int, dp: int, sisa: int, kembali: int}>
     */
    public function hitung(Collection $pesanan, int $hasil): Collection
    {
        $pesanan = $pesanan->keyBy('id');
        $dipesan = $pesanan->map(fn (Pesanan $satu) => Berat::keOns($satu->jumlah_kg))->all();
        $jatah = PembagianKuota::bagiPerOrang($hasil, $dipesan, $pesanan->map->pembeli_id->all());

        return $pesanan->map(fn (Pesanan $satu, int $id) => $this->baris($satu, $dipesan[$id], $jatah[$id]))->values();
    }

    /**
     * Hanya pesanan yang DP-nya sudah masuk yang ikut dibagi. Setelah dikunci, yang dipakai jatah tersimpan.
     *
     * @return Collection<int, Pesanan>
     */
    public function peserta(Panen $panen): Collection
    {
        return $panen->pesanan()->with('pembeli')->oldest('id')
            ->when($panen->status === StatusPanen::Ditimbang,
                fn ($query) => $query->where('status', StatusPesanan::DpDiterima),
                fn ($query) => $query->whereNotNull('jatah_kg'))
            ->get();
    }

    /** @return array{pesanan: Pesanan, dipesan: int, jatah: int, total: int, dp: int, sisa: int, kembali: int} */
    public function baris(Pesanan $pesanan, int $dipesan, int $jatah): array
    {
        return [
            'pesanan' => $pesanan,
            'dipesan' => $dipesan,
            'jatah' => $jatah,
            'total' => HitungTagihan::total($jatah, $pesanan->harga),
            'dp' => HitungTagihan::dp($dipesan, $pesanan->harga),
            'sisa' => HitungTagihan::sisaBayar($dipesan, $jatah, $pesanan->harga),
            'kembali' => HitungTagihan::dpKembali($dipesan, $jatah, $pesanan->harga),
        ];
    }

    /**
     * AB-06: sekali terkunci, pembagiannya tidak bisa diubah.
     *
     * @param  string  $hasilDilihat  Angka yang dicocokkan admin. Ditolak kalau petani baru saja mengubahnya.
     */
    public function kunci(Panen $panen, string $hasilDilihat, string $fotoDilihat): Panen
    {
        // Semua perubahan jadi satu paket: kalau satu gagal, semuanya batal.
        return DB::transaction(function () use ($panen, $hasilDilihat, $fotoDilihat) {
            // Klik kedua menunggu di sini, lalu melihat statusnya sudah berubah.
            $panen = Panen::lockForUpdate()->findOrFail($panen->id);

            if ($panen->status !== StatusPanen::Ditimbang) {
                throw ValidationException::withMessages(['cocok' => 'Pembagian panen ini sudah dikunci atau belum ditimbang.']);
            }

            if ($hasilDilihat !== $panen->hasil_kg || $fotoDilihat !== $panen->foto_timbangan) {
                throw ValidationException::withMessages(['cocok' => 'Petani baru saja mengubah hasil timbangnya. Cocokkan lagi angka dan fotonya.']);
            }

            $hasil = Berat::keOns($panen->hasil_kg);
            $pesanan = $panen->pesanan()->whereIn('status', [StatusPesanan::MenungguDp, StatusPesanan::DpDiterima])->lockForUpdate()->oldest('id')->get();
            [$ikut, $belumBayar] = $pesanan->partition(fn (Pesanan $satu) => $satu->status === StatusPesanan::DpDiterima);

            foreach ($belumBayar as $satu) {
                $satu->status = StatusPesanan::Batal;
                $satu->batas_bayar = null;
                $satu->save();
            }

            foreach ($this->hitung($ikut, $hasil) as $baris) {
                $this->simpan($baris);
            }

            if ($hasil === 0) {
                $panen->status = StatusPanen::Dibatalkan;
                $panen->alasan_batal = 'Gagal panen, hasil timbangnya 0 kg.';
            } else {
                $panen->status = StatusPanen::Dibagi;
                $panen->dikunci_pada = now();
            }

            $panen->save();

            return $panen;
        });
    }

    /** @param  array{pesanan: Pesanan, dipesan: int, jatah: int, total: int, dp: int, sisa: int, kembali: int}  $baris */
    private function simpan(array $baris): void
    {
        $pesanan = $baris['pesanan'];
        $pesanan->jatah_kg = Berat::keKg($baris['jatah']);

        if ($baris['jatah'] === 0) {
            // AB-09: tidak dapat apa-apa, semua DP kembali.
            $pesanan->status = StatusPesanan::Dikembalikan;
            $pesanan->save();
        } elseif ($baris['sisa'] === 0) {
            // AB-08: DP sudah menutup tagihan, jadi langsung lunas.
            $pesanan->lunaskan();
        } else {
            // AB-07: sisanya dilunasi dalam 2 hari.
            $pesanan->status = StatusPesanan::KuotaDibagi;
            $pesanan->batas_bayar = now()->addDays(2);
            $pesanan->save();
        }

        if ($baris['kembali'] > 0) {
            Pembayaran::catat($pesanan, JenisPembayaran::Pengembalian, $baris['kembali']);
        }
    }
}
