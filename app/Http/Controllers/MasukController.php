<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasukRequest;
use App\Models\User;
use App\Support\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasukController extends Controller
{
    /** Alamat /masuk menampilkan Beranda dengan popup masuk terbuka. */
    public function form(): View
    {
        return view('beranda', ['popup' => 'masuk']);
    }

    public function masuk(MasukRequest $request): RedirectResponse
    {
        // Pemeriksaan aktif baru jalan setelah password terbukti benar.
        $berhasil = Auth::attemptWhen($request->validated(), fn (User $user) => $user->aktif() ?: $this->tolak(User::PESAN_NONAKTIF));

        if (! $berhasil) {
            // Sengaja tidak menyebut mana yang salah, supaya email terdaftar tidak bisa ditebak.
            $this->tolak('Email atau password salah.');
        }

        // Nomor sesi diganti, supaya nomor lama yang mungkin dicuri tidak berlaku.
        $request->session()->regenerate();

        return redirect()->intended(Menu::dashboard($request->user()->peran));
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }

    private function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['email' => $pesan])->errorBag('masuk')->redirectTo(route('masuk'));
    }
}
