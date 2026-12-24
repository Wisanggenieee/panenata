<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LaporanRequest extends FormRequest
{
    /** Kalau tanggalnya salah, kembali ke laporan tanpa saringan. */
    protected $redirectRoute = 'admin.laporan';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', ...($this->filled('dari') ? ['after_or_equal:dari'] : [])],
            'panen' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['sampai.after_or_equal' => 'Tanggal sampai tidak boleh sebelum tanggal dari.'];
    }
}
