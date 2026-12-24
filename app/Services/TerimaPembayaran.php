<?php

namespace App\Services;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Satu-satunya tempat yang mengubah pembayaran menjadi diterima. */
class TerimaPembayaran
{
    public function __construct(private Midtrans $midtrans) {}

    /** Bertanya ke Midtrans, lalu mencatat jawabannya. */
    public function periksa(Pembayaran $pembayaran): StatusPembayaran
    {
        if ($pembayaran->status === StatusPembayaran::Diterima) {
            return $pembayaran->status;
        }

        // Ditanyakan sebelum transaksi database dibuka, supaya baris tidak terkunci selama menunggu internet.
        $kabar = $this->midtrans->status($pembayaran);

        return DB::transaction(function () use ($pembayaran, $kabar) {
            $pesanan = Pesanan::lockForUpdate()->findOrFail($pembayaran->pesanan_id);
            $pembayaran = Pembayaran::lockForUpdate()->findOrFail($pembayaran->id);

            // Kabar kedua untuk pembayaran yang sama berhenti di sini.
            if ($pembayaran->status === StatusPembayaran::Diterima) {
                return $pembayaran->status;
            }

            if ($this->sudahDibayar($kabar) && $this->cocok($pembayaran, $kabar)) {
                $this->terima($pesanan, $pembayaran, $kabar);
            } elseif ($this->tidakJadi($pembayaran, $kabar)) {
                $pembayaran->status = StatusPembayaran::Kedaluwarsa;
                $pembayaran->save();
            }

            return $pembayaran->status;
        });
    }

    /** @param  array<string, mixed>  $kabar */
    private function terima(Pesanan $pesanan, Pembayaran $pembayaran, array $kabar): void
    {
        $pembayaran->status = StatusPembayaran::Diterima;
        $pembayaran->id_midtrans = $kabar['transaction_id'] ?? null;
        $pembayaran->dibayar_pada = now();
        $pembayaran->save();

        if ($pembayaran->jenis === JenisPembayaran::Dp && $pesanan->status === StatusPesanan::MenungguDp) {
            $pesanan->status = StatusPesanan::DpDiterima;
            $pesanan->batas_bayar = null;
            $pesanan->save();
        } elseif ($pembayaran->jenis === JenisPembayaran::Pelunasan && $pesanan->status === StatusPesanan::KuotaDibagi) {
            $pesanan->lunaskan();
        } else {
            // Uangnya masuk setelah pesanan batal, atau dibayar dua kali. Dicatat supaya admin mengembalikannya.
            Pembayaran::catat($pesanan, JenisPembayaran::Pengembalian, $pembayaran->jumlah);
        }
    }

    /** @param  array<string, mixed>|null  $kabar */
    private function sudahDibayar(?array $kabar): bool
    {
        return in_array($kabar['transaction_status'] ?? null, ['settlement', 'capture'], true)
            && ($kabar['fraud_status'] ?? 'accept') === 'accept';
    }

    /** @param  array<string, mixed>  $kabar */
    private function cocok(Pembayaran $pembayaran, array $kabar): bool
    {
        $cocok = ($kabar['order_id'] ?? null) === $pembayaran->kode
            && ($kabar['gross_amount'] ?? null) === "{$pembayaran->jumlah}.00";

        if (! $cocok) {
            Log::warning('Jumlah dari Midtrans tidak cocok dengan tagihan.', ['kode' => $pembayaran->kode]);
        }

        return $cocok;
    }

    /** @param  array<string, mixed>|null  $kabar */
    private function tidakJadi(Pembayaran $pembayaran, ?array $kabar): bool
    {
        // Halaman bayar paling lama berlaku 15 menit. Setelah 1 jam tidak dikenal Midtrans, pasti tidak dibayar.
        return $kabar === null
            ? $pembayaran->created_at->lt(now()->subHour())
            : in_array($kabar['transaction_status'] ?? null, ['expire', 'cancel', 'deny', 'failure'], true);
    }
}
