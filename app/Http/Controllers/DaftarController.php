<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Http\Requests\DaftarRequest;
use App\Models\User;
use App\Support\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DaftarController extends Controller
{
    /** Alamat /daftar menampilkan Beranda dengan popup daftar terbuka. */
    public function form(): View
    {
        return view('beranda', ['popup' => 'daftar']);
    }

    public function simpan(DaftarRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password']));
        $user->peran = $request->enum('peran', Peran::class) ?? Peran::Pembeli;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        $pesan = $user->peran === Peran::Petani
            ? 'Akun jadi. Lengkapi data lahan di Profil, lalu tunggu persetujuan admin.'
            : 'Akun jadi. Kamu sudah bisa memesan panen.';

        return redirect()->intended(Menu::dashboard($user->peran))->with('berhasil', $pesan);
    }
}
