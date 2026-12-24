<?php

namespace App\Http\Controllers\Pembeli;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Exceptions\MidtransGagal;
use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\Midtrans;
use App\Services\TerimaPembayaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class BayarController extends Controller
{
    private const MENIT_BERLAKU = 15;

    public function __construct(private Midtrans $midtrans, private TerimaPembayaran $terimaPembayaran) {}

    /** Membuka halaman bayar Midtrans untuk DP atau pelunasan. */
    public function bayar(Pesanan $pesanan): RedirectResponse
    {
        Gate::authorize('view', $pesanan);

        // Klik ganda menunggu giliran, lalu memakai halaman bayar yang sama.
        return Cache::lock("bayar-{$pesanan->id}", 60)->block(20, function () use ($pesanan) {
            // Siapa tahu sudah dibayar tapi kabarnya belum sampai.
            $this->periksaYangMenunggu($pesanan);
            $pesanan->refresh();

            if (! $pesanan->bisaDibayar()) {
                return $this->kembali($pesanan);
            }

            $alamat = Cache::get($this->kunciAlamat($pesanan)) ?? $this->buatHalamanBayar($pesanan);

            return redirect()->away($alamat);
        });
    }

    /** Dipakai karena laptop tidak bisa menerima notifikasi langsung dari Midtrans. */
    public function cek(Pesanan $pesanan): RedirectResponse
    {
        Gate::authorize('view', $pesanan);
        $this->periksaYangMenunggu($pesanan);

        return $this->kembali($pesanan->refresh());
    }

    private function buatHalamanBayar(Pesanan $pesanan): string
    {
        $jenis = $pesanan->status === StatusPesanan::MenungguDp ? JenisPembayaran::Dp : JenisPembayaran::Pelunasan;
        // Halaman bayar tidak boleh berlaku melewati batas bayar pesanannya.
        $berlakuSampai = now()->addMinutes(self::MENIT_BERLAKU)->min($pesanan->batas_bayar);

        $pembayaran = Pembayaran::catat($pesanan, $jenis, $pesanan->tagihan());

        try {
            $alamat = $this->midtrans->buatHalamanBayar($pembayaran, $berlakuSampai, route('pembeli.pesanan.lihat', $pesanan));
        } catch (MidtransGagal $gagal) {
            // Halamannya tidak pernah sampai ke pembeli, jadi catatannya tidak perlu disimpan.
            $pembayaran->delete();

            throw $gagal;
        }

        // Dilupakan 1 menit lebih awal, supaya pembeli tidak dikirim ke halaman yang hampir habis.
        Cache::put($this->kunciAlamat($pesanan), $alamat, $berlakuSampai->subMinute());

        return $alamat;
    }

    private function periksaYangMenunggu(Pesanan $pesanan): void
    {
        $pesanan->pembayaran()->uangMasuk()->where('status', StatusPembayaran::Menunggu)->oldest('id')->get()
            ->each(function (Pembayaran $pembayaran) use ($pesanan) {
                // QR yang kedaluwarsa atau gagal tidak dipakai lagi.
                if ($this->terimaPembayaran->periksa($pembayaran) !== StatusPembayaran::Menunggu) {
                    Cache::forget($this->kunciAlamat($pesanan));
                }
            });
    }

    /** Statusnya ikut di kunci, supaya halaman bayar DP tidak terpakai untuk pelunasan. */
    private function kunciAlamat(Pesanan $pesanan): string
    {
        return "halaman-bayar-{$pesanan->id}-{$pesanan->status->value}";
    }

    private function kembali(Pesanan $pesanan): RedirectResponse
    {
        [$jenis, $pesan] = match (true) {
            $pesanan->status === StatusPesanan::DpDiterima => ['berhasil', 'DP sudah masuk. Kuotamu dihitung setelah panen ditimbang.'],
            $pesanan->status === StatusPesanan::Lunas => ['berhasil', 'Pesanan lunas. Tunjukkan nota saat mengambil panen.'],
            $pesanan->bisaDibayar() => ['gagal', 'Pembayaran belum masuk. Selesaikan dulu di halaman bayar, lalu cek lagi.'],
            default => ['gagal', 'Pesanan ini sudah tidak bisa dibayar.'],
        };

        return redirect()->route('pembeli.pesanan.lihat', $pesanan)->with($jenis, $pesan);
    }
}
