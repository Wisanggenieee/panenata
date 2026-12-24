<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KelompokPembeli;
use App\Enums\Peran;
use App\Enums\StatusPembayaran;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PembeliController extends Controller
{
    public function __invoke(Request $request): View
    {
        $dipilih = $this->denganBelanja(User::withTrashed()->where('peran', Peran::Pembeli))->find($request->integer('pilih'));

        $kelompok = $request->enum('kelompok', KelompokPembeli::class)
            ?? ($dipilih ? KelompokPembeli::dari($dipilih) : KelompokPembeli::Aktif);
        $cari = $request->string('cari')->trim()->limit(100, '')->toString();

        return view('admin.pembeli', [
            'kelompok' => $kelompok,
            'cari' => $cari,
            'dipilih' => $dipilih,
            'daftar' => $this->denganBelanja(User::query())
                ->tap(fn ($query) => $kelompok->saring($query))
                ->cariPembeli($cari)
                ->orderBy('name')->orderBy('id')
                ->paginate(20)->withQueryString(),
            'jumlah' => collect(KelompokPembeli::cases())
                ->mapWithKeys(fn (KelompokPembeli $k) => [$k->value => User::query()->tap(fn ($query) => $k->saring($query))->count()]),
        ]);
    }

    /** @param Builder<User> $query */
    private function denganBelanja(Builder $query): Builder
    {
        return $query->withCount('pesanan')
            ->withSum(['pembayaran as belanja' => fn ($query) => $query->uangMasuk()->where('pembayaran.status', StatusPembayaran::Diterima)], 'jumlah');
    }
}
