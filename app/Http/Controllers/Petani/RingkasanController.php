<?php

namespace App\Http\Controllers\Petani;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPanen;
use App\Enums\StatusPesanan;
use App\Http\Controllers\Controller;
use App\Models\Panen;
use App\Services\UangPanen;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RingkasanController extends Controller
{
    public function __invoke(Request $request): View
    {
        $petani = $request->user();
        $timbang = $this->yangDitimbang($request);
        // Kalau tidak ada yang ditimbang, kotak uang menampilkan panen yang sedang diambil atau menunggu transfer.
        $uang = $timbang ?? $petani->panen()->whereIn('status', [StatusPanen::Dibagi, StatusPanen::MenungguTransfer])->oldest('jadwal_ambil')->first();

        return view('petani.ringkasan', [
            'petani' => $petani,
            'timbang' => $timbang,
            'dipesan' => $timbang ? (float) $timbang->pesanan()->where('status', StatusPesanan::DpDiterima)->sum('jumlah_kg') : 0,
            'pemesan' => $timbang ? $timbang->pesanan()->where('status', StatusPesanan::DpDiterima)->distinct()->count('pembeli_id') : 0,
            'antre' => $petani->panen()->perluDitimbang()->whereKeyNot($timbang?->id)->oldest('tanggal_panen')->get(),
            'uang' => $uang,
            'dipegang' => $uang ? UangPanen::hakPetani($uang) : 0,
            'terkirim' => $petani->panen()->where('panen.status', StatusPanen::Selesai)
                ->withSum(['pembayaran as ditransfer' => fn ($query) => $query->where('jenis', JenisPembayaran::Penyaluran)], 'jumlah')
                ->latest('tanggal_panen')->first(),
            'daftar' => $petani->panen()->denganDipesan()->latest('tanggal_panen')->limit(5)->get(),
        ]);
    }

    /** Panen yang dipilih dari Panen Saya, atau yang paling lama menunggu. */
    private function yangDitimbang(Request $request): ?Panen
    {
        if ($request->filled('panen')) {
            $panen = $request->user()->panen()->findOrFail($request->integer('panen'));

            return $request->user()->can('timbang', $panen) ? $panen : null;
        }

        return $request->user()->panen()->perluDitimbang()->oldest('tanggal_panen')->first()
            ?? $request->user()->panen()->where('status', StatusPanen::Ditimbang)->latest('updated_at')->first();
    }
}
