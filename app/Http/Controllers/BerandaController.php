<?php

namespace App\Http\Controllers;

use App\Models\Panen;
use Illuminate\View\View;

class BerandaController extends Controller
{
    /** Alamat /masuk dan /daftar juga menampilkan Beranda, dengan popupnya langsung terbuka. */
    public function __invoke(?string $popup = null): View
    {
        // Panen yang tadi dilihat tidak diingat lagi, supaya masuk dari Beranda menuju dashboard.
        if ($popup === null) {
            session()->forget('url.intended');
        }

        return view('beranda', [
            'popup' => $popup,
            // Petani dan jumlah pesanan diambil sekaligus, jadi jumlah query tetap walau panennya banyak.
            'daftar' => Panen::bisaDipesan()->denganDipesan()->with('petani')
                ->orderBy('tanggal_panen')->orderBy('id')
                ->limit(8)->get(),
        ]);
    }
}
