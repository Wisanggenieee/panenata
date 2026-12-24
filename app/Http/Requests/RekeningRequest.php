<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Rekening pembeli untuk pengembalian DP. */
class RekeningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('isiRekening', $this->route('pesanan'));
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = 'rekening'.$this->route('pesanan')->id;
        $this->merge([
            'rekening_kembali' => is_string($this->input('rekening_kembali')) ? preg_replace('/[\s-]/', '', $this->input('rekening_kembali')) : null,
        ]);
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'bank_kembali' => ['required', 'string', 'max:50'],
            'rekening_kembali' => ['required', 'digits_between:8,30'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'bank_kembali.required' => 'Isi nama banknya.',
            'rekening_kembali.*' => 'Nomor rekening minimal 8 angka.',
        ];
    }
}
