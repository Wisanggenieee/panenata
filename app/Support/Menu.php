<?php

namespace App\Support;

use App\Enums\KelompokPetani;
use App\Enums\Peran;
use App\Enums\StatusPanen;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/** Isi menu samping dashboard untuk tiap peran. */
class Menu
{
    /** @return list<array{rute: string, label: string, ikon: string}> */
    public static function untuk(Peran $peran): array
    {
        return match ($peran) {
            Peran::Pembeli => [
                ['rute' => 'pembeli.pesanan', 'label' => 'Pesanan Saya', 'ikon' => 'tas'],
                ['rute' => 'panen.cari', 'label' => 'Cari Panen', 'ikon' => 'daun'],
                ['rute' => 'pembeli.nota', 'label' => 'Nota', 'ikon' => 'berkas'],
            ],
            Peran::Petani => [
                ['rute' => 'petani.ringkasan', 'label' => 'Ringkasan', 'ikon' => 'rumah'],
                ['rute' => 'petani.panen', 'label' => 'Panen Saya', 'ikon' => 'daun'],
                ['rute' => 'petani.profil', 'label' => 'Profil', 'ikon' => 'orang'],
            ],
            Peran::Admin => [
                ['rute' => 'admin.ringkasan', 'label' => 'Ringkasan', 'ikon' => 'rumah'],
                ['rute' => 'admin.petani', 'label' => 'Petani', 'ikon' => 'orang-banyak'],
                ['rute' => 'admin.pembeli', 'label' => 'Pembeli', 'ikon' => 'orang'],
                ['rute' => 'admin.panen', 'label' => 'Panen', 'ikon' => 'daun'],
                ['rute' => 'admin.pembayaran', 'label' => 'Pembayaran', 'ikon' => 'kartu'],
                ['rute' => 'admin.kuota', 'label' => 'Pembagian Kuota', 'ikon' => 'grafik'],
                ['rute' => 'admin.laporan', 'label' => 'Laporan', 'ikon' => 'berkas'],
            ],
        };
    }

    /** Halaman pertama setelah masuk, yaitu menu teratas tiap peran. */
    public static function dashboard(Peran $peran): string
    {
        return route(self::untuk($peran)[0]['rute']);
    }

    /** @return array<string, int> Angka kecil di menu: yang menunggu dikerjakan. */
    public static function hitungan(User $user): array
    {
        return match ($user->peran) {
            Peran::Admin => [
                'admin.petani' => User::query()->tap(fn ($query) => KelompokPetani::Menunggu->saring($query))->count(),
                'admin.panen' => Panen::where('status', StatusPanen::MintaBatal)->count(),
                'admin.pembayaran' => Pembayaran::siapDitransfer()->count(),
                'admin.kuota' => Panen::where('status', StatusPanen::Ditimbang)->count(),
            ],
            Peran::Pembeli => [
                'pembeli.pesanan' => $user->pesanan()->perluDibayar()->count(),
            ],
            Peran::Petani => [
                'petani.ringkasan' => $user->panen()->perluDitimbang()->count(),
            ],
        };
    }

    /** Alamat halaman, atau "#" kalau halamannya belum dibuat di tugas berikutnya. */
    public static function alamat(string $rute): string
    {
        return Route::has($rute) ? route($rute) : '#';
    }
}
