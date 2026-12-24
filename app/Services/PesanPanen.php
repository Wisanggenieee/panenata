<?php

namespace App\Services;

use App\Models\Panen;
use App\Models\Pesanan;
use App\Models\User;
use App\Support\Berat;
use App\Support\Format;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Membuat pesanan, dan menghitung rincian yang dilihat pembeli sebelum memesan. */
class PesanPanen
{
    public function buat(Panen $panen, User $pembeli, string $jumlahKg): Pesanan
    {
        return DB::transaction(function () use ($panen, $pembeli, $jumlahKg) {
            // Baris panen dikunci, supaya dua pesanan yang datang bersamaan tidak sama-sama lolos batas.
            $panen = Panen::bisaDipesan()->lockForUpdate()->find($panen->id)
                ?? $this->tolak('Panen ini sudah tidak menerima pesanan.');

            $sisa = $this->sisaBatas($panen, $pembeli);

            if (Berat::keOns($jumlahKg) > $sisa) {
                $this->tolak($this->pesanBatas($panen, $sisa));
            }

            $pesanan = new Pesanan(['jumlah_kg' => $jumlahKg]);
            $pesanan->kode = 'PN-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
            $pesanan->panen()->associate($panen);
            $pesanan->pembeli()->associate($pembeli);
            // Harga disalin dari database saat memesan. Harga dari form tidak pernah dibaca.
            $pesanan->harga = $panen->harga;
            // AB-02: DP dibayar dalam 24 jam.
            $pesanan->batas_bayar = now()->addDay();
            $pesanan->save();

            return $pesanan;
        });
    }

    /** @return array{total: string, dp: string, sisa: string, jumlah: string, judul: string, isi: string, penuh: bool} */
    public function rincian(Panen $panen, float $jumlahKg, ?User $pembeli): array
    {
        $dipesan = max(0, Berat::keOns(min($jumlahKg, 999999)));
        $sisaBatas = $this->sisaBatas($panen, $pembeli);
        $lain = $panen->pesanan()->berjalan()->oldest('id')->get();

        $jatah = PembagianKuota::perkiraanJatah(
            Berat::keOns($panen->perkiraan_kg),
            $lain->map(fn (Pesanan $pesanan) => Berat::keOns($pesanan->jumlah_kg))->all(),
            $lain->pluck('pembeli_id')->all(),
            $dipesan,
            $pembeli->id ?? 0,
        );

        $jumlah = Format::kg(Berat::keKg($dipesan));

        [$judul, $isi] = match (true) {
            $dipesan < 10 => ['Isi jumlahnya dulu', 'Pesanan paling sedikit 1 kg.'],
            $dipesan > $sisaBatas => [$this->pesanBatas($panen, $sisaBatas), 'Batas ini ditentukan petani supaya yang lain kebagian.'],
            $jatah < $dipesan => ['Perkiraan jatahmu '.Format::kg(Berat::keKg($jatah))." dari $jumlah", 'Pesanan sudah melebihi perkiraan, jadi yang besar dibagi rata.'],
            default => ["Perkiraan jatahmu $jumlah, penuh", 'Pesanan kecil dipenuhi dulu walau panen kurang.'],
        };

        return [
            'jumlah' => $jumlah,
            'total' => Format::rupiah(HitungTagihan::total($dipesan, $panen->harga)),
            'dp' => Format::rupiah(HitungTagihan::dp($dipesan, $panen->harga)),
            'sisa' => Format::rupiah(HitungTagihan::sisaBayar($dipesan, $dipesan, $panen->harga)),
            'judul' => $judul,
            'isi' => $isi,
            'penuh' => $dipesan >= 10 && $dipesan <= $sisaBatas && $jatah === $dipesan,
        ];
    }

    /** AB-03: batas per orang dihitung dari semua pesanan orang itu yang masih berjalan di panen ini. */
    public function sisaBatas(Panen $panen, ?User $pembeli): int
    {
        $sudah = $pembeli
            ? $panen->pesanan()->whereBelongsTo($pembeli, 'pembeli')->berjalan()->sum('jumlah_kg')
            : 0;

        return max(0, Berat::keOns($panen->batas_per_orang) - Berat::keOns($sudah));
    }

    private function pesanBatas(Panen $panen, int $sisa): string
    {
        $batas = Berat::keOns($panen->batas_per_orang);

        return 'Maksimal '.Format::kg(Berat::keKg($batas)).' per orang'
            .($sisa < $batas ? '. Kamu sudah memesan '.Format::kg(Berat::keKg($batas - $sisa)) : '');
    }

    private function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['jumlah_kg' => $pesan]);
    }
}
