<?php

namespace Database\Factories;

use App\Models\Panen;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pesanan>
 */
class PesananFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kode' => 'PSN-'.Str::ulid(),
            'panen_id' => Panen::factory(),
            'pembeli_id' => User::factory(),
            'jumlah_kg' => 10,
            // Harga disalin dari panennya, sama seperti saat memesan sungguhan.
            'harga' => fn (array $isi) => Panen::findOrFail($isi['panen_id'])->harga,
            'batas_bayar' => now()->addDay(),
        ];
    }
}
