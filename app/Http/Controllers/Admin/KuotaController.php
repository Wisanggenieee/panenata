<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPanen;
use App\Http\Controllers\Controller;
use App\Models\Panen;
use App\Models\Pesanan;
use App\Services\KunciKuota;
use App\Services\PembagianKuota;
use App\Support\Berat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KuotaController extends Controller
{
    public function __construct(private KunciKuota $kunciKuota) {}

    public function index(): View
    {
        return view('admin.kuota.index', [
            'menunggu' => Panen::where('status', StatusPanen::Ditimbang)->with('petani')->denganDipesan()->oldest('updated_at')->get(),
            'terkunci' => Panen::whereNotNull('dikunci_pada')->with('petani')->denganDipesan()->latest('dikunci_pada')->paginate(10),
        ]);
    }

    public function lihat(Request $request, Panen $panen): View
    {
        abort_if($panen->hasil_kg === null, 404);

        $bisaDikunci = $panen->status === StatusPanen::Ditimbang;
        $peserta = $this->kunciKuota->peserta($panen);
        $asli = Berat::keOns($panen->hasil_kg);

        // Simulasi: admin menggeser angka untuk melihat pembagiannya. Tidak ada yang disimpan.
        $coba = $request->query('coba');
        $hasil = $bisaDikunci && is_numeric($coba) ? max(0, min(9_999_990, Berat::keOns($coba))) : $asli;

        $baris = $bisaDikunci
            ? $this->kunciKuota->hitung($peserta, $hasil)
            : $peserta->map(fn (Pesanan $satu) => $this->kunciKuota->baris($satu, Berat::keOns($satu->jumlah_kg), Berat::keOns($satu->jatah_kg)));

        // Grafik dan langkahnya per orang, karena pembagiannya juga per orang.
        $orang = $baris->groupBy('pesanan.pembeli_id')->map(fn ($milik) => [
            'nama' => $milik[0]['pesanan']->pembeli->name,
            'dipesan' => $milik->sum('dipesan'),
            'jatah' => $milik->sum('jatah'),
        ]);

        return view('admin.kuota.lihat', [
            'panen' => $panen->load('petani'),
            'bisaDikunci' => $bisaDikunci,
            'simulasi' => $hasil !== $asli,
            'hasil' => $hasil,
            'baris' => $baris,
            'orang' => $orang,
            'dipesan' => $orang->sum('dipesan'),
            'langkah' => PembagianKuota::langkah($hasil, $orang->map(fn (array $satu) => $satu['dipesan'])->all()),
        ]);
    }

    public function kunci(Request $request, Panen $panen): RedirectResponse
    {
        $data = $request->validate([
            // AB-05: admin harus menyatakan angkanya cocok dengan foto.
            'cocok' => ['accepted'],
            'hasil_kg' => ['required', 'string'],
            'foto' => ['required', 'string'],
        ], ['cocok.accepted' => 'Cocokkan angka di foto dulu, lalu centang.']);

        $panen = $this->kunciKuota->kunci($panen, $data['hasil_kg'], $data['foto']);

        return redirect()->route('admin.kuota.lihat', $panen)->with('berhasil', $panen->status === StatusPanen::Dibatalkan
            ? 'Panen gagal. Semua DP dicatat untuk dikembalikan ke pembeli.'
            : 'Pembagian terkunci. Pembeli punya waktu 2 hari untuk melunasi.');
    }
}
