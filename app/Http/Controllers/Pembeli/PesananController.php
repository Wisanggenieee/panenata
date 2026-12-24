<?php

namespace App\Http\Controllers\Pembeli;

use App\Enums\StatusPesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\PesanRequest;
use App\Http\Requests\RekeningRequest;
use App\Models\Panen;
use App\Models\Pesanan;
use App\Services\PesanPanen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PesananController extends Controller
{
    public function index(Request $request): View
    {
        return $this->tampilkan($request, $request->user()->pesanan()->perluDibayar()->oldest('batas_bayar')->first());
    }

    /** Halaman yang sama, dengan satu pesanan terpilih di kotak pembayaran. */
    public function lihat(Request $request, Pesanan $pesanan): View
    {
        Gate::authorize('view', $pesanan);

        return $this->tampilkan($request, $pesanan);
    }

    public function simpan(PesanRequest $request, Panen $panen, PesanPanen $pesanPanen): RedirectResponse
    {
        Gate::authorize('view', $panen);

        $pesanan = $pesanPanen->buat($panen, $request->user(), (string) $request->validated('jumlah_kg'));
        $request->user()->update(['no_hp' => $request->validated('no_hp')]);

        return redirect()->route('pembeli.pesanan.lihat', $pesanan)
            ->with('berhasil', 'Pesanan dibuat. Bayar DP dalam 24 jam supaya pesananmu tidak batal.');
    }

    /** AB-08 dan AB-09: rekening tujuan pengembalian DP. */
    public function rekening(RekeningRequest $request, Pesanan $pesanan): RedirectResponse
    {
        $pesanan->update($request->validated());

        return redirect()->route('pembeli.pesanan')->with('berhasil', 'Rekening terkirim. Admin akan mentransfer pengembaliannya.');
    }

    public function batal(Pesanan $pesanan): RedirectResponse
    {
        DB::transaction(function () use ($pesanan) {
            $pesanan = Pesanan::lockForUpdate()->findOrFail($pesanan->id);
            Gate::authorize('batal', $pesanan);
            $pesanan->status = StatusPesanan::Batal;
            $pesanan->batas_bayar = null;
            $pesanan->save();
        });

        return redirect()->route('pembeli.pesanan')->with('berhasil', 'Pesanan dibatalkan.');
    }

    private function tampilkan(Request $request, ?Pesanan $terpilih): View
    {
        $berjalan = StatusPesanan::berjalan();

        return view('pembeli.pesanan.index', [
            'terpilih' => $terpilih?->load('panen'),
            'perluDibayar' => $request->user()->pesanan()->perluDibayar()->count(),
            // Panen yang sudah dihapus tetap ikut, supaya riwayat pembeli tidak hilang.
            'daftar' => $request->user()->pesanan()
                ->with(['panen' => fn ($query) => $query->withTrashed()->with('petani'), 'pengembalian'])
                ->orderByRaw('status not in ('.implode(',', array_fill(0, count($berjalan), '?')).')', $berjalan)
                ->latest('id')
                ->paginate(10),
        ]);
    }
}
