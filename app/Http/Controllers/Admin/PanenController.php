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
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PanenController extends Controller
{
    public function __construct(private BatalkanPanen $batalkanPanen) {}

    public function index(Request $request): View
    {
        $dipilih = Panen::withTrashed()->with('petani')->denganDipesan()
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

    /** Panen yang disembunyikan tidak tampil di Beranda, tapi pesanan yang sudah masuk tetap jalan. */
    public function tampilkan(Request $request, Panen $panen): RedirectResponse
    {
        $panen->tampil = $request->boolean('tampil');
        $panen->save();

        return redirect()->route('admin.panen', ['pilih' => $panen->id])
            ->with('berhasil', $panen->nama.($panen->tampil ? ' tampil di Beranda.' : ' disembunyikan dari Beranda.'));
    }

    /** AB-13: yang sudah dipesan hanya bisa dibatalkan, bukan dihapus. */
    public function hapus(Panen $panen): RedirectResponse
    {
        $terhapus = DB::transaction(function () use ($panen) {
            $panen = Panen::lockForUpdate()->findOrFail($panen->id);

            return $panen->bisaDihapus() ? $panen->delete() : false;
        });

        return redirect()->route('admin.panen', ['pilih' => $panen->id])->with(...$terhapus
            ? ['berhasil', "$panen->nama dihapus. Masih bisa dikembalikan dalam ".Panen::hariSimpan().' hari.']
            : ['gagal', "$panen->nama sudah dipesan, jadi tidak bisa dihapus."]);
    }

    public function kembalikan(int $panen): RedirectResponse
    {
        $panen = Panen::terhapus()->findOrFail($panen);
        $panen->restore();

        return redirect()->route('admin.panen', ['pilih' => $panen->id])->with('berhasil', "$panen->nama dikembalikan.");
    }

    private function kembali(Panen $panen, bool $berhasil, string $pesan): RedirectResponse
    {
        return redirect()->route('admin.panen', ['pilih' => $panen->id])->with(...$berhasil
            ? ['berhasil', $pesan]
            : ['gagal', 'Permintaan ini sudah ditarik petani atau sudah diputuskan.']);
    }
}
