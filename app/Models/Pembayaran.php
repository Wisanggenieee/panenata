<?php

namespace App\Models;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;
use Database\Factories\PembayaranFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

// Tanpa Fillable: semua kolomnya diisi server, tidak ada yang boleh datang dari form.
class Pembayaran extends Model
{
    /** @use HasFactory<PembayaranFactory> */
    use HasFactory;

    protected $table = 'pembayaran';

    protected $attributes = [
        'status' => 'menunggu',
    ];

    /** Membuat catatan baru yang masih menunggu. Kodenya selalu baru, supaya tiap percobaan bayar bisa dibedakan. */
    public static function catat(Pesanan $pesanan, JenisPembayaran $jenis, int $jumlah): self
    {
        $pembayaran = new self;
        $pembayaran->kode = $pesanan->kode.'-'.Str::upper($jenis->value.'-'.Str::random(5));
        $pembayaran->panen_id = $pesanan->panen_id;
        $pembayaran->pesanan_id = $pesanan->id;
        $pembayaran->jenis = $jenis;
        $pembayaran->jumlah = $jumlah;
        $pembayaran->save();

        return $pembayaran;
    }

    #[Scope]
    protected function uangMasuk(Builder $query): void
    {
        $query->whereIn('jenis', [JenisPembayaran::Dp, JenisPembayaran::Pelunasan]);
    }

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
