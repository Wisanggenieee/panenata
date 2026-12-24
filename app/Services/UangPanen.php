<?php

namespace App\Services;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;
use App\Models\Panen;

/** Uang satu panen, dihitung dari tabel pembayaran. */
class UangPanen
{
    /**
     * AB-12: hak petani adalah semua uang yang masuk dikurangi yang dikembalikan ke pembeli.
     * Pengembalian yang belum ditransfer juga dikurangi, karena uangnya sudah menjadi milik pembeli.
     */
    public static function hakPetani(Panen $panen): int
    {
        $masuk = $panen->pembayaran()->uangMasuk()->where('status', StatusPembayaran::Diterima)->sum('jumlah');
        $kembali = $panen->pembayaran()->where('jenis', JenisPembayaran::Pengembalian)->sum('jumlah');

        return (int) $masuk - (int) $kembali;
    }
}
