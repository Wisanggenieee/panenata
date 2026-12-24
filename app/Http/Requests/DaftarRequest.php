<?php

namespace App\Http\Requests;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class DaftarRequest extends FormRequest
{
    /** Pesan salahnya dipisah, supaya tidak ikut muncul di popup masuk. */
    protected $errorBag = 'daftar';

    protected $redirectRoute = 'daftar';

    /** @return array<string, array<int, ValidationRule|string>> */
    public function rules(): array
    {
        return [
            ...self::aturanAkun(),
            // Akun admin hanya dibuat lewat "php artisan admin:buat".
            'peran' => ['nullable', Rule::enum(Peran::class)->only([Peran::Pembeli, Peran::Petani])],
        ];
    }

    /**
     * Dipakai juga oleh perintah admin:buat.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public static function aturanAkun(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            // Bcrypt hanya membaca 72 huruf pertama, jadi password lebih panjang ditolak.
            'password' => ['required', 'string', Password::min(8), 'max:72'],
        ];
    }
}
