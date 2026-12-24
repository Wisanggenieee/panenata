<?php

namespace App\Services;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPanen;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pembayaran;
use Illuminate\Support\Facades\DB;

/** Keputusan admin atas permintaan batal dari petani. */
class BatalkanPanen
{
    /** @return bool False kalau permintaannya sudah ditarik atau sudah diputuskan. */
    public function setujui(Panen $panen, string $alasan): bool
    {
        return $this->putuskan($panen, function (Panen $panen) use ($alasan) {
            $panen->status = StatusPanen::Dibatalkan;
            $panen->alasan_batal = $alasan;

            $pesanan = $panen->pesanan()->whereIn('status', [StatusPesanan::MenungguDp, StatusPesanan::DpDiterima])->lockForUpdate()->get();

            foreach ($pesanan as $satu) {
                // AB-09: panen dibatalkan, semua DP dikembalikan.
                if ($satu->status === StatusPesanan::DpDiterima) {
                    $satu->status = StatusPesanan::Dikembalikan;
                    Pembayaran::catat($satu, JenisPembayaran::Pengembalian, $satu->dp());
                } else {
                    $satu->status = StatusPesanan::Batal;
                }

                $satu->batas_bayar = null;
                $satu->save();
            }
        });
    }

    public function tolak(Panen $panen): bool
    {
        return $this->putuskan($panen, function (Panen $panen) {
            $panen->status = StatusPanen::Dibuka;
            $panen->alasan_batal = null;
        });
    }

    /** @param  callable(Panen): void  $ubah */
    private function putuskan(Panen $panen, callable $ubah): bool
    {
        return DB::transaction(function () use ($panen, $ubah) {
            $panen = Panen::lockForUpdate()->findOrFail($panen->id);

            if ($panen->status !== StatusPanen::MintaBatal) {
                return false;
            }

            $ubah($panen);

            return $panen->save();
        });
    }
}
