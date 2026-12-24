<?php

namespace App\Rules;

use App\Services\SimpanFoto;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class FotoLayak implements ValidationRule
{
    public function __construct(private bool $timbangan = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Foto gagal diunggah. Pilih foto JPG, PNG, atau WebP paling besar 5 MB.');

            return;
        }

        if ($alasan = app(SimpanFoto::class)->alasanDitolak($value->getRealPath(), $this->timbangan)) {
            $fail($alasan);
        }
    }
}
