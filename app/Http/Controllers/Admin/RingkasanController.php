<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KelompokPetani;
use App\Enums\StatusPanen;
use App\Enums\StatusPembayaran;
use App\Http\Controllers\Controller;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\User;
use Illuminate\View\View;

class RingkasanController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.ringkasan', [
            'perluDibagi' => Panen::where('status', StatusPanen::Ditimbang)->denganDipesan()->oldest('tanggal_panen')->get(),
            'petaniMenunggu' => User::query()->tap(fn ($query) => KelompokPetani::Menunggu->saring($query))->oldest('id')->pluck('name'),
            'mintaBatal' => Panen::where('status', StatusPanen::MintaBatal)->with('petani')
                ->withCount(['pesanan as pemesan_dp' => fn ($query) => $query->sudahDp()])
                ->withSum(['pembayaran as uang_masuk' => fn ($query) => $query->uangMasuk()->where('status', StatusPembayaran::Diterima)], 'jumlah')
                ->oldest('updated_at')->get(),
            'siapTransfer' => Pembayaran::siapDitransfer()->toBase()->selectRaw('count(*) as banyak, coalesce(sum(jumlah), 0) as jumlah')->first(),
            'terbaru' => Pembayaran::uangMasuk()->with(['pesanan.pembeli', 'panen' => fn ($query) => $query->withTrashed()])->latest('id')->limit(5)->get(),
            'dibuka' => Panen::where('status', StatusPanen::Dibuka)->denganDipesan()->oldest('tanggal_panen')->limit(6)->get(),
        ]);
    }
}
