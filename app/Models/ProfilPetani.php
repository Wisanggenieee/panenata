<?php

namespace App\Models;

use App\Enums\StatusPersetujuan;
use Database\Factories\ProfilPetaniFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Status persetujuan hanya diubah admin, jadi tidak ada di Fillable.
#[Fillable(['desa', 'luas_lahan', 'tanaman_utama', 'foto_lahan', 'bank', 'no_rekening'])]
class ProfilPetani extends Model
{
    /** @use HasFactory<ProfilPetaniFactory> */
    use HasFactory;

    protected $table = 'profil_petani';

    protected $attributes = [
        'status_persetujuan' => 'menunggu',
    ];

    /** Sidik isi profil. Berubah kalau datanya berubah. */
    public function versi(): string
    {
        return hash('sha256', json_encode($this->only($this->getFillable())));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'luas_lahan' => 'decimal:2',
            'status_persetujuan' => StatusPersetujuan::class,
        ];
    }
}
