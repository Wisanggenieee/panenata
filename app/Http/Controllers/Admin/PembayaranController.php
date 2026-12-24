<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPanen;
use App\Enums\StatusPembayaran;
use App\Http\Controllers\Controller;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Services\TerimaPembayaran;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $status = StatusPembayaran::tryFrom($request->string('status')->toString());
        // Data panen yang sudah dihapus tetap ditampilkan, supaya riwayat uang tidak bolong.
        $dengan = ['panen' => fn ($query) => $query->withTrashed()->with('petani.profilPetani'), 'pesanan.pembeli'];

        return view('admin.pembayaran', [
            'status' => $status,
            'perluTransfer' => Pembayaran::uangKeluar()->where('status', StatusPembayaran::Menunggu)->with($dengan)->oldest('id')->get(),
            'menungguBayar' => Pembayaran::uangMasuk()->where('status', StatusPembayaran::Menunggu)->count(),
            'daftar' => Pembayaran::with($dengan)->when($status, fn ($query) => $query->where('status', $status))->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    /** Hanya mencatat. Uangnya ditransfer admin lewat bank, bukan oleh sistem. */
    public function tandai(Pembayaran $pembayaran): RedirectResponse
    {
        $tercatat = DB::transaction(function () use ($pembayaran) {
            $pembayaran = Pembayaran::lockForUpdate()->findOrFail($pembayaran->id);

            // Klik kedua berhenti di sini, jadi tidak tercatat dua kali.
            if (! $pembayaran->bisaDitransfer()) {
                return false;
            }

            $pembayaran->status = $pembayaran->jenis === JenisPembayaran::Pengembalian ? StatusPembayaran::Dikembalikan : StatusPembayaran::Diterima;
            $pembayaran->dibayar_pada = now();
            $pembayaran->save();

            if ($pembayaran->jenis === JenisPembayaran::Penyaluran) {
                $panen = Panen::lockForUpdate()->findOrFail($pembayaran->panen_id);
                $panen->status = StatusPanen::Selesai;
                $panen->save();
            }

            return true;
        });

        return redirect()->route('admin.pembayaran')->with(...$tercatat
            ? ['berhasil', 'Transfer '.Format::rupiah($pembayaran->jumlah).' sudah dicatat.']
            : ['gagal', 'Transfer ini sudah dicatat, atau rekening tujuannya belum diisi.']);
    }

    /** Bertanya ke Midtrans, dipakai kalau pembeli sudah membayar tapi kabarnya belum masuk. */
    public function cek(Pembayaran $pembayaran, TerimaPembayaran $terimaPembayaran): RedirectResponse
    {
        abort_unless($pembayaran->uangMasukMenunggu(), 404);

        return redirect()->route('admin.pembayaran')->with('berhasil', "Status $pembayaran->kode: ".strtolower($terimaPembayaran->periksa($pembayaran)->label()).'.');
    }
}
