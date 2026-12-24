<?php

namespace App\Services;

use App\Exceptions\MidtransGagal;
use App\Models\Pembayaran;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Satu-satunya tempat yang berbicara dengan Midtrans. */
class Midtrans
{
    // Alamatnya sengaja ditulis tetap ke Sandbox. Kunci asli ditolak oleh alamat ini, jadi tidak ada uang sungguhan.
    private const SNAP = 'https://app.sandbox.midtrans.com/snap/v1/transactions';

    private const API = 'https://api.sandbox.midtrans.com/v2';

    /** Membuat halaman bayar QRIS, lalu mengembalikan alamatnya. */
    public function buatHalamanBayar(Pembayaran $pembayaran, CarbonInterface $berlakuSampai, string $alamatKembali): string
    {
        // Ditambah 1 detik, supaya waktu yang terpakai kode ini tidak memotong 15 menit menjadi 14.
        $menit = max(1, (int) floor((now()->diffInSeconds($berlakuSampai) + 1) / 60));

        $jawaban = $this->kirim(fn (PendingRequest $http) => $http->post(self::SNAP, [
            'transaction_details' => ['order_id' => $pembayaran->kode, 'gross_amount' => $pembayaran->jumlah],
            'enabled_payments' => ['other_qris', 'gopay'],
            'expiry' => ['start_time' => now()->format('Y-m-d H:i:s O'), 'unit' => 'minutes', 'duration' => $menit],
            'callbacks' => ['finish' => $alamatKembali],
        ]));

        $alamat = $jawaban->json('redirect_url');

        if (! $jawaban->created() || ! is_string($alamat)) {
            throw new MidtransGagal('Midtrans belum bisa membuat halaman bayar. Coba lagi sebentar lagi.');
        }

        return $alamat;
    }

    /**
     * Menanyakan keadaan satu pembayaran. Hasilnya null kalau pembeli belum memilih cara bayar.
     *
     * @return array<string, mixed>|null
     */
    public function status(Pembayaran $pembayaran): ?array
    {
        $jawaban = $this->kirim(fn (PendingRequest $http) => $http->get(self::API."/{$pembayaran->kode}/status"));

        if ($jawaban->notFound() || $jawaban->json('status_code') === '404') {
            return null;
        }

        if (! $jawaban->successful() || ! is_string($jawaban->json('transaction_status'))) {
            throw new MidtransGagal('Midtrans belum bisa menjawab. Coba cek lagi sebentar lagi.');
        }

        return $jawaban->json();
    }

    /**
     * Tanda tangan hanya bisa dibuat oleh yang tahu Server Key, jadi kabar palsu ketahuan di sini.
     *
     * @param  array<string, mixed>  $kabar
     */
    public function tandaTanganCocok(array $kabar): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $isian) {
            if (! is_string($kabar[$isian] ?? null)) {
                return false;
            }
        }

        $seharusnya = hash('sha512', $kabar['order_id'].$kabar['status_code'].$kabar['gross_amount'].$this->kunci());

        return hash_equals($seharusnya, $kabar['signature_key']);
    }

    /** @param  callable(PendingRequest): Response  $permintaan */
    private function kirim(callable $permintaan): Response
    {
        try {
            $jawaban = $permintaan(Http::withBasicAuth($this->kunci(), '')->acceptJson()->connectTimeout(5)->timeout(15));
        } catch (ConnectionException) {
            throw new MidtransGagal('Midtrans tidak bisa dihubungi. Periksa internetmu, lalu coba lagi.');
        }

        if ($jawaban->unauthorized() || $jawaban->json('status_code') === '401') {
            throw new MidtransGagal('Server Key ditolak Midtrans. Pakai kunci dari akun Sandbox.');
        }

        return $jawaban;
    }

    private function kunci(): string
    {
        return config('services.midtrans.server_key') ?: throw new MidtransGagal('Server Key Midtrans belum diisi di berkas .env.');
    }
}
