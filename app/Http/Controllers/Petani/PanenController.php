<?php

namespace App\Http\Controllers\Petani;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPanen;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\PanenRequest;
use App\Models\Panen;
use App\Services\SimpanFoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PanenController extends Controller
{
    public function __construct(private SimpanFoto $simpanFoto) {}

    public function index(Request $request): View
    {
        $berakhir = [StatusPanen::Selesai, StatusPanen::Dibatalkan];
        $punyaSaya = fn () => Panen::whereBelongsTo($request->user(), 'petani');

        return view('petani.panen.index', [
            'daftar' => $punyaSaya()
                ->denganDipesan()
                ->with(['pesanan' => fn ($query) => $query->whereIn('status', StatusPesanan::terhitung())->with('pembeli')->oldest()])
                ->withSum(['pembayaran as ditransfer' => fn ($query) => $query->where('jenis', JenisPembayaran::Penyaluran)->where('status', StatusPembayaran::Diterima)], 'jumlah')
                ->orderByRaw('status in (?, ?)', $berakhir)
                ->latest('tanggal_panen')->latest('id')
                ->paginate(10),
            'berjalan' => $punyaSaya()->whereNotIn('status', $berakhir)->count(),
            'selesai' => $punyaSaya()->whereIn('status', $berakhir)->count(),
        ]);
    }

    public function buka(): View
    {
        Gate::authorize('create', Panen::class);

        return view('petani.panen.form', ['panen' => new Panen]);
    }

    public function simpan(PanenRequest $request): RedirectResponse
    {
        $panen = new Panen($request->safe()->except(['foto', 'harga']));
        $panen->petani()->associate($request->user());
        $panen->harga = $request->integer('harga');
        $panen->foto = $this->susunFoto($request);
        $panen->save();

        return redirect()->route('petani.panen')->with('berhasil', "$panen->nama sudah dibuka. Pembeli bisa memesan sekarang.");
    }

    public function ubah(Panen $panen): View
    {
        Gate::authorize('update', $panen);

        return view('petani.panen.form', ['panen' => $panen]);
    }

    public function perbarui(PanenRequest $request, Panen $panen): RedirectResponse
    {
        $fotoBaru = $this->susunFoto($request);

        $fotoLama = DB::transaction(function () use ($request, $panen, $fotoBaru) {
            // Pesanan baru juga mengunci baris ini, jadi harga tidak bisa berubah saat orang sedang memesan.
            $panen = Panen::lockForUpdate()->findOrFail($panen->id);
            Gate::authorize('update', $panen);

            $fotoLama = $panen->foto;
            $panen->fill($request->safe()->except(['foto', 'harga']));
            $panen->harga = $request->integer('harga');
            $panen->foto = $fotoBaru;
            $panen->save();

            return $fotoLama;
        });

        foreach (array_diff($fotoLama, $fotoBaru) as $lokasi) {
            $this->simpanFoto->hapus($lokasi);
        }

        return redirect()->route('petani.panen')->with('berhasil', 'Perubahan disimpan.');
    }

    public function hapus(Panen $panen): RedirectResponse
    {
        DB::transaction(function () use ($panen) {
            $panen = Panen::lockForUpdate()->findOrFail($panen->id);
            Gate::authorize('delete', $panen);
            // AB-14: hanya ditandai terhapus, supaya masih bisa dikembalikan.
            $panen->delete();
        });

        return redirect()->route('petani.panen')->with('berhasil', "$panen->nama dihapus.");
    }

    public function ajukanBatal(Request $request, Panen $panen): RedirectResponse
    {
        Gate::authorize('ajukanBatal', $panen);
        $data = $request->validateWithBag("batal$panen->id", ['alasan_batal' => ['required', 'string', 'max:500']]);

        DB::transaction(function () use ($panen, $data) {
            $panen = Panen::lockForUpdate()->findOrFail($panen->id);
            Gate::authorize('ajukanBatal', $panen);
            $panen->status = StatusPanen::MintaBatal;
            $panen->alasan_batal = $data['alasan_batal'];
            $panen->save();
        });

        return redirect()->route('petani.panen')->with('berhasil', 'Pengajuan terkirim ke admin.');
    }

    public function tarikBatal(Panen $panen): RedirectResponse
    {
        DB::transaction(function () use ($panen) {
            $panen = Panen::lockForUpdate()->findOrFail($panen->id);
            Gate::authorize('tarikBatal', $panen);
            $panen->status = StatusPanen::Dibuka;
            $panen->alasan_batal = null;
            $panen->save();
        });

        return redirect()->route('petani.panen')->with('berhasil', 'Pengajuan ditarik.');
    }

    /** @return list<string> Alamat foto sesuai urutan di form. Yang pertama menjadi sampul. */
    private function susunFoto(PanenRequest $request): array
    {
        return collect($request->validated('foto'))
            ->map(fn (array $foto) => isset($foto['berkas'])
                ? $this->simpanFoto->potong($foto['berkas'], 'panen', (array) ($foto['geser'] ?? []))
                : $foto['lama'])
            ->all();
    }
}
