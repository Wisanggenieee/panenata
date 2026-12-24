<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Panen;
use App\Models\User;
use Illuminate\View\View;

/** Contoh semua komponen tampilan. Datanya karangan dan tidak menyentuh database. */
class KomponenController extends Controller
{
    public function index(): View
    {
        return view('komponen.index', [
            'daftarPanen' => [
                ['panen' => $this->contohPanen('Tomat', 'tomat', 9000, 150, 'Bu Wati'), 'dipesan' => 95],
                ['panen' => $this->contohPanen('Cabai Merah Keriting', 'cabai', 20000, 100, 'Pak Slamet'), 'dipesan' => 120],
                ['panen' => $this->contohPanen('Jagung Manis', 'jagung', 7000, 150, 'Pak Slamet'), 'dipesan' => 0],
            ],
        ]);
    }

    public function dashboard(Peran $peran): View
    {
        $nama = match ($peran) {
            Peran::Pembeli => 'Pak Joko',
            Peran::Petani => 'Pak Slamet',
            Peran::Admin => 'Admin',
        };

        return view('komponen.dashboard', [
            'pengguna' => (new User)->forceFill(['name' => $nama, 'peran' => $peran]),
        ]);
    }

    public function galat(int $kode): never
    {
        abort($kode);
    }

    private function contohPanen(string $nama, string $foto, int $harga, int $perkiraanKg, string $petani): Panen
    {
        return (new Panen)->forceFill([
            'nama' => $nama,
            'harga' => $harga,
            'perkiraan_kg' => $perkiraanKg,
            'tanggal_panen' => '2027-01-15',
            'foto' => ["contoh/$foto.webp"],
        ])->setRelation('petani', new User(['name' => $petani]));
    }
}
