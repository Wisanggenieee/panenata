<?php

namespace App\Models;

use App\Enums\StatusPesanan;
use Database\Factories\PesananFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// harga, jatah_kg, dan status dihitung di server, jadi tidak ada di Fillable.
#[Fillable(['jumlah_kg', 'bank_kembali', 'rekening_kembali'])]
// AB-11: kode ambil hanya untuk pembeli, jangan ikut terkirim saat data diubah ke JSON.
#[Hidden(['kode_ambil'])]
class Pesanan extends Model
{
    /** @use HasFactory<PesananFactory> */
    use HasFactory;

    protected $table = 'pesanan';

    protected $attributes = [
        'status' => 'menunggu_dp',
    ];

    public function panen(): BelongsTo
    {
        return $this->belongsTo(Panen::class);
    }

    public function pembeli(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembeli_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'jumlah_kg' => 'decimal:1',
            'harga' => 'integer',
            'jatah_kg' => 'decimal:1',
            'status' => StatusPesanan::class,
            'batas_bayar' => 'datetime',
        ];
    }
}
