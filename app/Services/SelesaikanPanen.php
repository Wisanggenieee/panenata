<?php

namespace App\Services;

use App\Enums\StatusPanen;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Mengakhiri pesanan dan panen: serah terima, lalu uang ke petani siap ditransfer. */
class SelesaikanPanen
{
    /** AB-11: panen diserahkan setelah kode ambil cocok. */
    public function serahkan(Panen $panen, string $kode): Pesanan
    {
        return DB::transaction(function () use ($panen, $kode) {
            $panen = Panen::lockForUpdate()->findOrFail($panen->id);
            Gate::authorize('serahkan', $panen);
            $pesanan = $panen->pesanan()->where('kode_ambil', $kode)->lockForUpdate()->first();

            if ($pesanan?->status !== StatusPesanan::Lunas) {
                $pesan = $pesanan ? "Kode ini sudah dipakai {$pesanan->pembeli->name}." : 'Kode tidak cocok. Cek lagi di nota pembeli.';

                throw ValidationException::withMessages(['kode' => $pesan])->errorBag("serah$panen->id");
            }

            $pesanan->status = StatusPesanan::Diambil;
            $pesanan->save();
            $this->akhiriKalauBeres($panen);

            return $pesanan;
        });
    }

    /** AB-12: uang petani siap ditransfer setelah tidak ada lagi pesanan yang ditunggu. Baris panennya harus sudah dikunci pemanggil. */
    public function akhiriKalauBeres(Panen $panen): void
    {
        $masihDitunggu = $panen->pesanan()->whereIn('status', StatusPesanan::berjalan())->exists();

        if ($panen->status !== StatusPanen::Dibagi || $masihDitunggu) {
            return;
        }

        $panen->status = StatusPanen::MenungguTransfer;
        $panen->save();
        Pembayaran::catatPenyaluran($panen, UangPanen::hakPetani($panen));
    }
}
