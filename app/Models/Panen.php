<?php

namespace App\Models;

use App\Enums\StatusPanen;
use Database\Factories\PanenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

// harga, hasil_kg, dan status menentukan uang, jadi diisi lewat kode dan bukan langsung dari form.
#[Fillable(['nama', 'perkiraan_kg', 'batas_per_orang', 'tanggal_panen', 'jadwal_ambil', 'lokasi_ambil', 'foto'])]
class Panen extends Model
{
    /** @use HasFactory<PanenFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'panen';

    protected $attributes = [
        'status' => 'dibuka',
        'tampil' => true,
    ];

    public function petani(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petani_id');
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class);
    }

    /** Semua uang yang terkait panen ini, termasuk penyaluran ke petani. */
    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'perkiraan_kg' => 'decimal:1',
            'batas_per_orang' => 'decimal:1',
            'tanggal_panen' => 'date',
            'jadwal_ambil' => 'datetime',
            'foto' => 'array',
            'hasil_kg' => 'decimal:1',
            'status' => StatusPanen::class,
            'dikunci_pada' => 'datetime',
            'tampil' => 'boolean',
        ];
    }
}
