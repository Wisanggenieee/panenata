<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as AkunGoogle;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    /** Pembeli dikirim ke Google. Passwordnya hanya diketik di sana, tidak pernah lewat Panenata. */
    public function buka(): RedirectResponse
    {
        abort_unless((bool) config('services.google.client_id'), 404);

        return Socialite::driver('google')->redirect();
    }

    public function kembali(Request $request): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $masalah) {
            // Biasanya karena orangnya menekan batal di halaman Google.
            report_if(! $request->has('error'), $masalah);

            return $this->gagal('Masuk dengan Google tidak jadi. Coba lagi.');
        }

        $user = User::withTrashed()->firstWhere('google_id', $google->getId());

        if (! $user) {
            // Tanpa pemeriksaan ini, orang bisa memakai email orang lain untuk masuk ke akunnya.
            if (! $google->getEmail() || ($google->getRaw()['email_verified'] ?? false) !== true) {
                return $this->gagal('Email di akun Google ini belum terverifikasi.');
            }

            $user = User::withTrashed()->firstWhere('email', $google->getEmail()) ?? $this->akunBaru($google);

            if ($user->google_id) {
                return $this->gagal('Email ini sudah tersambung ke akun Google lain.');
            }
        }

        if ($user->trashed() || ! $user->aktif()) {
            return $this->gagal(User::PESAN_NONAKTIF);
        }

        $user->google_id = $google->getId();
        $user->email_verified_at ??= now();
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(Menu::dashboard($user->peran));
    }

    /** Akun dari Google selalu menjadi pembeli, sama seperti daftar tanpa centang petani. */
    private function akunBaru(AkunGoogle $google): User
    {
        $user = new User(['name' => $google->getName() ?: Str::before($google->getEmail(), '@'), 'email' => $google->getEmail()]);
        // Password acak yang tidak diketahui siapa pun. Bisa diganti lewat Lupa password.
        $user->password = Str::random(40);

        return $user;
    }

    private function gagal(string $pesan): RedirectResponse
    {
        return redirect()->route('masuk')->withErrors(['email' => $pesan], 'masuk');
    }
}
