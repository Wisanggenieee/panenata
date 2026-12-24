<?php

namespace App\Http\Controllers\Petani;

use App\Enums\StatusPanen;
use App\Http\Controllers\Controller;
use App\Http\Requests\TimbangRequest;
use App\Models\Panen;
use App\Services\SimpanFoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TimbangController extends Controller
{
    /** Menyimpan hasil timbang dan fotonya, supaya admin bisa mencocokkan. */
    public function __invoke(TimbangRequest $request, Panen $panen, SimpanFoto $simpanFoto): RedirectResponse
    {
        $fotoBaru = $request->hasFile('foto_timbangan') ? $simpanFoto->utuh($request->file('foto_timbangan'), 'timbangan') : null;

        $fotoLama = DB::transaction(function () use ($request, $panen, $fotoBaru) {
            $panen = Panen::lockForUpdate()->findOrFail($panen->id);
            // Diperiksa ulang setelah terkunci, siapa tahu admin baru saja mengunci pembagiannya.
            Gate::authorize('timbang', $panen);

            $fotoLama = $panen->foto_timbangan;
            $panen->hasil_kg = $request->validated('hasil_kg');
            $panen->foto_timbangan = $fotoBaru ?? $fotoLama;
            $panen->status = StatusPanen::Ditimbang;
            $panen->save();

            return $fotoLama;
        });

        if ($fotoBaru) {
            $simpanFoto->hapus($fotoLama);
        }

        return redirect()->route('petani.ringkasan')->with('berhasil', 'Hasil timbang terkirim. Admin mencocokkan fotonya, lalu membagi kuota.');
    }
}
