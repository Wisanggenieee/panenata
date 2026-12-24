<?php

namespace App\Http\Controllers;

use App\Http\Requests\DaftarRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LupaPasswordController extends Controller
{
    public function kirim(Request $request): RedirectResponse
    {
        $isian = Validator::make($request->all(), ['email' => ['required', 'string', 'email']]);

        if ($isian->fails()) {
            return redirect()->route('password.lupa')->withErrors($isian, 'lupa')->withInput($request->only('email'));
        }

        Password::sendResetLink($isian->validated());

        // Hasilnya sengaja tidak dilihat. Pesannya sama, supaya email terdaftar tidak bisa ditebak.
        return redirect()->route('password.lupa')->with('terkirim', 'Kalau email itu terdaftar, tautannya sudah dikirim. Tautan berlaku 1 jam.');
    }

    public function baru(Request $request, string $token): View
    {
        return view('akun.password-baru', ['token' => $token, 'email' => $request->string('email')->toString()]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string'],
            'password' => DaftarRequest::aturanAkun()['password'],
        ]);

        $hasil = Password::reset($data, function (User $user, string $password) {
            $user->password = $password;
            $user->setRememberToken(Str::random(60));
            $user->save();

            // Siapa pun yang masih masuk dengan password lama dikeluarkan.
            DB::table(config('session.table'))->where('user_id', $user->id)->delete();
        });

        if ($hasil !== Password::PasswordReset) {
            // Satu pesan untuk semua sebab, supaya email terdaftar tidak bisa ditebak.
            return back()->withErrors(['token' => 'Tautan ini sudah tidak berlaku. Minta tautan baru.']);
        }

        return redirect()->route('masuk')->with('terkirim', 'Password baru tersimpan. Silakan masuk.');
    }
}
