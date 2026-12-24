<?php

namespace App\Http\Requests;

use App\Rules\FotoLayak;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TimbangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('timbang', $this->route('panen'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['hasil_kg' => is_string($this->input('hasil_kg')) ? str_replace(',', '.', $this->input('hasil_kg')) : $this->input('hasil_kg')]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            // 0 kg boleh, artinya gagal panen (AB-09).
            'hasil_kg' => ['required', 'numeric', 'decimal:0,1', 'between:0,999999'],
            // AB-05: hasil timbang wajib disertai foto. Saat memperbaiki angka, foto lama boleh dipakai.
            'foto_timbangan' => ['nullable', Rule::requiredIf($this->route('panen')->foto_timbangan === null), new FotoLayak(timbangan: true)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['foto_timbangan.required' => 'Tambahkan foto timbangan dulu.'];
    }
}
