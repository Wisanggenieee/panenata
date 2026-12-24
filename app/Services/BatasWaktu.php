<?php

namespace App\Services;

use App\Enums\StatusPanen;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Exceptions\MidtransGagal;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Aturan yang berjalan karena waktu, bukan karena ada yang menekan tombol. */
class BatasWaktu
{
    public function __construct(private TerimaPembayaran $terimaPembayaran, private SelesaikanPanen $selesaikanPanen) {}

    /** @return array{batal: int, hangus: int, selesai: int, ditunda: int} */
    public function jalankan(): array
    {
        $ditunda = $this->tanyaMidtrans();

        return [...$this->akhiriYangLewat($ditunda), 'selesai' => $this->selesaikanPengambilan(), 'ditunda' => count($ditunda)];
    }

    /**
     * Yang baru saja membayar tidak boleh ikut batal, jadi Midtrans ditanya dulu.
     *
     * @return list<int> Pesanan yang ditunda, karena Midtrans sedang tidak bisa ditanya
     */
    private function tanyaMidtrans(): array
    {
        $ditunda = [];

        // Selain yang batas waktunya lewat, halaman bayar yang ditinggal 1 jam juga dirapikan.
        Pembayaran::uangMasuk()->where('status', StatusPembayaran::Menunggu)
            ->where(fn (Builder $query) => $query->where('created_at', '<', now()->subHour())
                ->orWhereHas('pesanan', fn (Builder $pesanan) => $pesanan->where('batas_bayar', '<=', now())))
            ->eachById(function (Pembayaran $pembayaran) use (&$ditunda) {
                try {
                    $this->terimaPembayaran->periksa($pembayaran);
                } catch (MidtransGagal) {
                    $ditunda[] = $pembayaran->pesanan_id;
                }
            });

        return array_values(array_unique($ditunda));
    }

    /**
     * @param  list<int>  $ditunda
     * @return array{batal: int, hangus: int}
     */
    private function akhiriYangLewat(array $ditunda): array
    {
        $jumlah = ['batal' => 0, 'hangus' => 0];

        foreach (Pesanan::lewatBatas()->whereNotIn('id', $ditunda)->get(['id', 'panen_id']) as $pesanan) {
            DB::transaction(function () use ($pesanan, &$jumlah) {
                $panen = Panen::withTrashed()->lockForUpdate()->findOrFail($pesanan->panen_id);
                // Dicari ulang setelah terkunci, siapa tahu baru saja dibayar.
                $pesanan = Pesanan::lewatBatas()->lockForUpdate()->find($pesanan->id);

                if (! $pesanan) {
                    return;
                }

                // AB-02: DP lewat 24 jam batal. AB-07: pelunasan lewat 2 hari hangus dan jatahnya kembali ke petani.
                $pesanan->status = $pesanan->status === StatusPesanan::MenungguDp ? StatusPesanan::Batal : StatusPesanan::Hangus;
                $pesanan->batas_bayar = null;
                $pesanan->save();
                $jumlah[$pesanan->status->value]++;

                $this->selesaikanPanen->akhiriKalauBeres($panen);
            });
        }

        return $jumlah;
    }

    /** AB-11: lewat 2 hari dari jadwal ambil, pesanan yang sudah lunas dianggap selesai. */
    private function selesaikanPengambilan(): int
    {
        $lewat = Panen::where('status', StatusPanen::Dibagi)->where('jadwal_ambil', '<=', now()->subDays(2))->pluck('id');

        foreach ($lewat as $id) {
            DB::transaction(function () use ($id) {
                $panen = Panen::lockForUpdate()->findOrFail($id);
                $panen->pesanan()->where('status', StatusPesanan::Lunas)->lockForUpdate()->get()->each(function (Pesanan $pesanan) {
                    $pesanan->status = StatusPesanan::Diambil;
                    $pesanan->save();
                });
                $this->selesaikanPanen->akhiriKalauBeres($panen);
            });
        }

        // Yang masih menunggu pelunasan belum dihitung selesai, dan dicoba lagi di putaran berikutnya.
        return Panen::whereKey($lewat)->where('status', StatusPanen::MenungguTransfer)->count();
    }
}
