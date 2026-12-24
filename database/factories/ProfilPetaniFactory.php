<?php

namespace Database\Factories;

use App\Enums\StatusPersetujuan;
use App\Models\ProfilPetani;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProfilPetani>
 */
class ProfilPetaniFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->petani(),
            'desa' => 'Desa Pacet, Mojokerto',
            'luas_lahan' => 0.5,
            'tanaman_utama' => 'Cabai merah',
            'foto_lahan' => 'contoh/lahan.webp',
            'bank' => 'BRI',
            'no_rekening' => fake()->numerify('############'),
        ];
    }

    public function disetujui(): static
    {
        return $this->state(['status_persetujuan' => StatusPersetujuan::Disetujui]);
    }
}
