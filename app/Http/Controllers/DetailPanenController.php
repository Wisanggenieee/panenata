<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Panen;
use App\Services\PesanPanen;
use App\Support\Berat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DetailPanenController extends Controller
{
    public function __construct(private PesanPanen $pesanPanen) {}

    public function lihat(Request $request, int $panen): View
    {
        $panen = Panen::denganDipesan()->with('petani.profilPetani')->findOrFail($panen);
        Gate::authorize('view', $panen);

        $pengguna = $request->user();

        if (! $pengguna) {
            // Setelah masuk, pembeli kembali ke panen yang tadi dilihat.
            redirect()->setIntendedUrl($request->url());
        }

        $sisaBatas = Berat::keKg($this->pesanPanen->sisaBatas($panen, $pengguna));
        $jumlah = $request->old('jumlah_kg', min(10, $sisaBatas));

        return view('panen.detail', [
            'panen' => $panen,
            'jumlahPembeli' => $panen->pesanan()->berjalan()->distinct()->count('pembeli_id'),
            'dibuka' => Panen::bisaDipesan()->whereKey($panen->id)->exists(),
            'bolehPesan' => ! $pengguna || $pengguna->peran === Peran::Pembeli,
            'sisaBatas' => $sisaBatas,
            'jumlah' => $jumlah,
            'rincian' => $this->pesanPanen->rincian($panen, (float) $jumlah, $pengguna),
        ]);
    }

    /** Dipanggil halaman detail tiap kali jumlahnya diubah, supaya hitungannya selalu dari server. */
    public function hitung(Request $request, Panen $panen): JsonResponse
    {
        Gate::authorize('view', $panen);
        $jumlah = $request->query('jumlah_kg');

        return response()->json($this->pesanPanen->rincian($panen, is_numeric($jumlah) ? (float) $jumlah : 0, $request->user()));
    }
}
