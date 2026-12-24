<?php

namespace App\Http\Controllers\Petani;

use App\Http\Controllers\Controller;
use App\Models\Panen;
use App\Services\SelesaikanPanen;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class SerahTerimaController extends Controller
{
    /** Kode 4 angka hanya punya 10.000 kemungkinan, jadi percobaannya dibatasi. */
    private const MAKS_SALAH = 5;

    public function __invoke(Request $request, Panen $panen, SelesaikanPanen $selesaikanPanen): RedirectResponse
    {
        Gate::authorize('serahkan', $panen);
        $kantong = "serah$panen->id";
        $data = $request->validateWithBag($kantong, ['kode' => ['required', 'digits:4']], [
            'kode.*' => 'Isi 4 angka kode ambil dari nota pembeli.',
        ]);

        $batas = "kode-ambil-$panen->id";

        // Dihitung dulu baru diperiksa, supaya banyak tebakan bersamaan tidak lolos.
        if (RateLimiter::hit($batas, 3600) > self::MAKS_SALAH) {
            $menit = (int) ceil(RateLimiter::availableIn($batas) / 60);

            throw ValidationException::withMessages(['kode' => "Sudah 5 kali salah. Coba lagi dalam $menit menit."])->errorBag($kantong);
        }

        $pesanan = $selesaikanPanen->serahkan($panen, $data['kode']);
        RateLimiter::clear($batas);

        return redirect()->route('petani.panen')->with('berhasil', $pesanan->pembeli->name.' mengambil '.Format::kg($pesanan->jatah_kg).'.');
    }
}
