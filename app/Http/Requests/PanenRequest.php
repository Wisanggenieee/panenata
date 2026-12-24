<?php

namespace App\Http\Requests;

use App\Models\Panen;
use App\Rules\FotoLayak;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PanenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $panen = $this->route('panen');

        return $panen ? $this->user()->can('update', $panen) : $this->user()->can('create', Panen::class);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'foto' => ['required', 'array', 'list', 'min:1', 'max:4'],
            'foto.*' => ['array:berkas,lama,geser'],
            'foto.*.berkas' => ['required_without:foto.*.lama', new FotoLayak],
            // Foto lama harus benar-benar milik panen ini, supaya foto orang lain tidak bisa dipakai.
            'foto.*.lama' => ['nullable', 'string', 'distinct', Rule::in($this->route('panen')->foto ?? [])],
            'nama' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'integer', 'between:100,10000000'],
            'perkiraan_kg' => ['required', 'numeric', 'decimal:0,1', 'between:1,999999'],
            // AB-03: paling sedikit 1 kg.
            'batas_per_orang' => ['required', 'numeric', 'decimal:0,1', 'min:1', 'lte:perkiraan_kg'],
            'tanggal_panen' => ['required', 'date_format:Y-m-d', 'after:today'],
            'jadwal_ambil' => ['required', 'date_format:Y-m-d\TH:i', 'after_or_equal:tanggal_panen'],
            'lokasi_ambil' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'foto.required' => 'Pilih minimal 1 foto panen.',
            'foto.max' => 'Foto paling banyak 4.',
            'foto.*.berkas.required_without' => 'Pilih fotonya lagi.',
            'foto.*.lama.in' => 'Foto ini tidak bisa dipakai. Pilih foto lain.',
            'batas_per_orang.lte' => 'Batas per orang tidak boleh lebih dari perkiraan.',
            'tanggal_panen.after' => 'Tanggal panen paling cepat besok.',
            'jadwal_ambil.after_or_equal' => 'Jadwal ambil tidak boleh sebelum tanggal panen.',
        ];
    }
}
