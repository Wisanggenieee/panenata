<?php

namespace App\Http\Controllers\Petani;

use App\Enums\StatusPersetujuan;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProfilPetaniRequest;
use App\Models\ProfilPetani;
use App\Models\User;
use App\Services\SimpanFoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function lihat(Request $request): View
    {
        return view('petani.profil', ['petani' => $request->user(), 'profil' => $request->user()->profilPetani]);
    }

    public function simpan(ProfilPetaniRequest $request, SimpanFoto $simpanFoto): RedirectResponse
    {
        $data = $request->safe()->except(['no_hp', 'foto_lahan']);

        if ($request->hasFile('foto_lahan')) {
            $data['foto_lahan'] = $simpanFoto->potong($request->file('foto_lahan'), 'lahan', (array) $request->input('geser'));
        }

        [$perluDiperiksa, $fotoLama] = DB::transaction(function () use ($request, $data) {
            // Dikunci bersama persetujuan admin, supaya yang disetujui pasti data yang dilihat admin.
            $petani = User::lockForUpdate()->findOrFail($request->user()->id);
            $petani->update(['no_hp' => $request->validated('no_hp')]);

            $profil = $petani->profilPetani()->lockForUpdate()->first() ?? new ProfilPetani;
            $fotoLama = $profil->foto_lahan;
            $profil->fill($data)->user()->associate($petani);

            // Rekening atau lahan yang berubah harus diperiksa admin lagi. Ganti nomor HP saja tidak perlu.
            if ($profil->isDirty() || $profil->status_persetujuan === StatusPersetujuan::Ditolak) {
                $profil->status_persetujuan = StatusPersetujuan::Menunggu;
                $profil->alasan_ditolak = null;
            }

            $profil->save();

            return [$profil->status_persetujuan === StatusPersetujuan::Menunggu, $fotoLama];
        });

        if (isset($data['foto_lahan'])) {
            $simpanFoto->hapus($fotoLama);
        }

        return redirect()->route('petani.profil')->with('berhasil', $perluDiperiksa
            ? 'Terkirim. Tunggu admin memeriksa datamu.'
            : 'Profil disimpan.');
    }
}
