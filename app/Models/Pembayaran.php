<?php

namespace App\Models;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;
use Database\Factories\PembayaranFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Tanpa Fillable: semua kolomnya diisi server, tidak ada yang boleh datang dari form.
class Pembayaran extends Model
{
    /** @use HasFactory<PembayaranFactory> */
    use HasFactory;

    protected $table = 'pembayaran';

    protected $attributes = [
        'status' => 'menunggu',
    ];

    public function panen(): BelongsTo
    {
        return $this->belongsTo(Panen::class);
    }

    /** Kosong untuk penyaluran ke petani. */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'jenis' => JenisPembayaran::class,
            'jumlah' => 'integer',
            'status' => StatusPembayaran::class,
            'dibayar_pada' => 'datetime',
        ];
    }
}
