<?php

namespace App\Http\Controllers;

use App\Enums\UrutanPanen;
use App\Models\Panen;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CariPanenController extends Controller
{
    public function __invoke(Request $request): View
    {
        $cari = $request->string('cari')->trim()->limit(100, '')->toString();
        $urut = $request->enum('urut', UrutanPanen::class) ?? UrutanPanen::Terdekat;
        $cukup = $request->boolean('cukup');

        return view('panen.cari', [
            'cari' => $cari,
            'urut' => $urut,
            'cukup' => $cukup,
            'daftar' => Panen::bisaDipesan()->denganDipesan()->with('petani.profilPetani')
                ->cari($cari)
                ->when($cukup, fn ($query) => $query->belumMelebihi())
                ->tap(fn ($query) => $urut->terapkan($query))
                ->paginate(12)->withQueryString(),
        ]);
    }
}
