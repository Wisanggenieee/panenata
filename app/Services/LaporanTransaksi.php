<?php

namespace App\Services;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;
use App\Models\Pembayaran;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/** Laporan uang yang benar-benar sudah berpindah. Totalnya dijumlahkan dari baris yang sama dengan yang ditampilkan. */
class LaporanTransaksi
{
    /** @return Collection<int, Pembayaran> */
    public function ambil(?CarbonInterface $dari, ?CarbonInterface $sampai, ?string $namaPanen): Collection
    {
        return Pembayaran::query()
            ->whereIn('status', [StatusPembayaran::Diterima, StatusPembayaran::Dikembalikan])
            // Hari pertama dihitung sejak 00.00, dan hari terakhir sampai 23.59.
            ->when($dari, fn ($query) => $query->where('dibayar_pada', '>=', $dari->startOfDay()))
            ->when($sampai, fn ($query) => $query->where('dibayar_pada', '<=', $sampai->endOfDay()))
            ->when($namaPanen, fn ($query) => $query->whereHas('panen', fn ($panen) => $panen->withTrashed()->where('nama', $namaPanen)))
            ->with(['panen' => fn ($query) => $query->withTrashed()->with('petani'), 'pesanan.pembeli'])
            ->latest('dibayar_pada')->latest('id')
            ->get();
    }

    /**
     * @param  Collection<int, Pembayaran>  $transaksi
     * @return array{masuk: int, diteruskan: int, dikembalikan: int, ditahan: int}
     */
    public function total(Collection $transaksi): array
    {
        $masuk = (int) $transaksi->reject->keluar()->sum('jumlah');
        $diteruskan = (int) $transaksi->where('jenis', JenisPembayaran::Penyaluran)->sum('jumlah');
        $dikembalikan = (int) $transaksi->where('jenis', JenisPembayaran::Pengembalian)->sum('jumlah');

        return [
            'masuk' => $masuk,
            'diteruskan' => $diteruskan,
            'dikembalikan' => $dikembalikan,
            'ditahan' => $masuk - $diteruskan - $dikembalikan,
        ];
    }
}
