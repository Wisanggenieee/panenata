<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\NomorHp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PesanRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'no_hp' => NomorHp::rapikan($this->input('no_hp')),
            'jumlah_kg' => is_string($this->input('jumlah_kg')) ? str_replace(',', '.', $this->input('jumlah_kg')) : $this->input('jumlah_kg'),
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'jumlah_kg' => ['required', 'numeric', 'decimal:0,1', 'between:1,999999'],
            // AB-04: satu nomor HP hanya untuk satu akun.
            'no_hp' => ['required', 'regex:'.NomorHp::POLA, Rule::unique(User::class)->ignore($this->user())],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'jumlah_kg.between' => 'Pesanan paling sedikit 1 kg.',
            'no_hp.regex' => 'Tulis nomor HP yang benar, contoh 081234567890.',
            'no_hp.unique' => 'Nomor HP ini sudah dipakai akun lain.',
        ];
    }
}
