<?php

namespace App\Http\Controllers\Pembeli;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NotaController extends Controller
{
    /** Nota yang belum diambil didahulukan, karena itu yang akan ditunjukkan ke petani. */
    public function index(Request $request): View
    {
        return $this->tampilkan($request, $request->user()->pesanan()
            ->whereIn('status', StatusPesanan::bernota())
            ->orderByRaw('status = ? desc', [StatusPesanan::Lunas])->latest('id')->first());
    }

    public function lihat(Request $request, Pesanan $pesanan): View
    {
        Gate::authorize('nota', $pesanan);

        return $this->tampilkan($request, $pesanan);
    }

    private function tampilkan(Request $request, ?Pesanan $pesanan): View
    {
        $pembayaran = $pesanan?->pembayaran()->where('status', '!=', StatusPembayaran::Kedaluwarsa)->oldest('id')->get();

        return view('pembeli.nota', [
            'pesanan' => $pesanan?->load(['panen.petani', 'pembeli']),
            'masuk' => $pembayaran?->where('status', StatusPembayaran::Diterima),
            'kembali' => (int) $pembayaran?->where('jenis', JenisPembayaran::Pengembalian)->sum('jumlah'),
            'daftar' => $request->user()->pesanan()->whereIn('status', StatusPesanan::bernota())->with('panen')->latest('id')->paginate(10),
        ]);
    }
}
