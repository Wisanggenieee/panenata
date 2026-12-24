<?php

namespace Database\Factories;

use App\Enums\JenisPembayaran;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pembayaran>
 */
class PembayaranFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kode' => 'BYR-'.Str::ulid(),
            'pesanan_id' => Pesanan::factory(),
            'panen_id' => fn (array $isi) => Pesanan::findOrFail($isi['pesanan_id'])->panen_id,
            'jenis' => JenisPembayaran::Dp,
            'jumlah' => 60000,
        ];
    }
}
