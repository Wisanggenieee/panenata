<?php

namespace Database\Factories;

use App\Models\Panen;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Panen>
 */
class PanenFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'petani_id' => User::factory()->petani(),
            'nama' => fake()->randomElement(['Cabai Merah Keriting', 'Tomat', 'Jagung Manis', 'Terong Ungu', 'Bawang Merah']),
            'harga' => 20000,
            'perkiraan_kg' => 100,
            'batas_per_orang' => 80,
            'tanggal_panen' => today()->addDays(14),
            'jadwal_ambil' => today()->addDays(16)->setTime(8, 0),
            'lokasi_ambil' => 'Balai Desa Pacet, Mojokerto',
            'foto' => ['contoh/cabai.webp'],
        ];
    }
}
