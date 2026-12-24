<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\FotoLayak;
use App\Support\NomorHp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfilPetaniRequest extends FormRequest
{
    protected $redirectRoute = 'petani.profil';

    protected function prepareForValidation(): void
    {
        $this->merge([
            'no_hp' => NomorHp::rapikan($this->input('no_hp')),
            'luas_lahan' => is_string($this->input('luas_lahan')) ? str_replace(',', '.', $this->input('luas_lahan')) : null,
            'no_rekening' => is_string($this->input('no_rekening')) ? preg_replace('/[\s-]/', '', $this->input('no_rekening')) : null,
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'no_hp' => ['required', 'regex:'.NomorHp::POLA, Rule::unique(User::class)->ignore($this->user())],
            'desa' => ['required', 'string', 'max:255'],
            'luas_lahan' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999'],
            'tanaman_utama' => ['required', 'string', 'max:255'],
            // Foto lama tetap dipakai kalau petani tidak menggantinya.
            'foto_lahan' => [Rule::requiredIf($this->user()->profilPetani === null), new FotoLayak],
            'bank' => ['required', 'string', 'max:50'],
            'no_rekening' => ['required', 'digits_between:5,30'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'no_hp.regex' => 'Tulis nomor HP yang benar, contoh 081234567890.',
            'no_hp.unique' => 'Nomor HP ini sudah dipakai akun lain.',
            'foto_lahan.required' => 'Pilih foto lahanmu dulu.',
        ];
    }
}
