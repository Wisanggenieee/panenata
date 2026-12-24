<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KelompokPanen;
use App\Enums\StatusPanen;
use App\Enums\StatusPembayaran;
use App\Http\Controllers\Controller;
use App\Models\Panen;
use App\Services\BatalkanPanen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanenController extends Controller
{
    public function __construct(private BatalkanPanen $batalkanPanen) {}

    public function index(Request $request): View
    {
        $dipilih = Panen::with('petani')->denganDipesan()
            ->withSum(['pembayaran as uang_masuk' => fn ($query) => $query->uangMasuk()->where('status', StatusPembayaran::Diterima)], 'jumlah')
            ->withCount(['pesanan as pemesan_dp' => fn ($query) => $query->sudahDp()])
            ->find($request->integer('pilih'));

        $kelompok = $request->enum('kelompok', KelompokPanen::class)
            ?? ($dipilih ? KelompokPanen::dari($dipilih) : KelompokPanen::Berjalan);

        return view('admin.panen', [
            'kelompok' => $kelompok,
            'dipilih' => $dipilih,
            'daftar' => Panen::query()->tap(fn ($query) => $kelompok->saring($query))
                ->with('petani')->denganDipesan()
                // Yang menunggu keputusan admin selalu di atas.
                ->orderByRaw('status = ? desc', [StatusPanen::MintaBatal])
                ->latest('tanggal_panen')->latest('id')
                ->paginate(15)->withQueryString(),
            'jumlah' => collect(KelompokPanen::cases())
                ->mapWithKeys(fn (KelompokPanen $k) => [$k->value => Panen::query()->tap(fn ($query) => $k->saring($query))->count()]),
            'mintaBatal' => Panen::where('status', StatusPanen::MintaBatal)->count(),
        ]);
    }

    public function setujuiBatal(Request $request, Panen $panen): RedirectResponse
    {
        $data = $request->validate(['alasan_batal' => ['required', 'string', 'max:500']]);

        return $this->kembali($panen, $this->batalkanPanen->setujui($panen, $data['alasan_batal']),
            "$panen->nama dibatalkan. Pengembalian DP masuk ke menu Pembayaran.");
    }

    public function tolakBatal(Panen $panen): RedirectResponse
    {
        return $this->kembali($panen, $this->batalkanPanen->tolak($panen), 'Permintaan batal ditolak. Panen tetap berjalan.');
    }

    private function kembali(Panen $panen, bool $berhasil, string $pesan): RedirectResponse
    {
        return redirect()->route('admin.panen', ['pilih' => $panen->id])->with(...$berhasil
            ? ['berhasil', $pesan]
            : ['gagal', 'Permintaan ini sudah ditarik petani atau sudah diputuskan.']);
    }
}
