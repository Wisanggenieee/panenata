<?php

namespace App\Models;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPesanan;
use App\Services\HitungTagihan;
use App\Support\Berat;
use Database\Factories\PesananFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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

    /** Uang yang harus kembali ke pembeli, sudah ditransfer atau belum. */
    public function pengembalian(): HasMany
    {
        return $this->pembayaran()->where('jenis', JenisPembayaran::Pengembalian);
    }

    /** Yang menunggu dibayar pembelinya dan batas waktunya belum lewat. */
    #[Scope]
    protected function perluDibayar(Builder $query): void
    {
        $query->whereIn('status', [StatusPesanan::MenungguDp, StatusPesanan::KuotaDibagi])->where('batas_bayar', '>', now());
    }

    /** Yang batas waktunya habis dan harus diakhiri sistem. */
    #[Scope]
    protected function lewatBatas(Builder $query): void
    {
        $query->whereIn('status', [StatusPesanan::MenungguDp, StatusPesanan::KuotaDibagi])->where('batas_bayar', '<=', now());
    }

    #[Scope]
    protected function sudahDp(Builder $query): void
    {
        $query->where('status', StatusPesanan::DpDiterima);
    }

    #[Scope]
    protected function berjalan(Builder $query): void
    {
        $query->whereIn('status', StatusPesanan::berjalan());
    }

    public function bisaDibayar(): bool
    {
        return in_array($this->status, [StatusPesanan::MenungguDp, StatusPesanan::KuotaDibagi], true)
            && $this->batas_bayar?->isFuture() === true;
    }

    /** Pesanan yang lunas mendapat kode ambil 4 angka untuk ditunjukkan ke petani. */
    public function lunaskan(): void
    {
        do {
            $kode = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (self::where('panen_id', $this->panen_id)->where('kode_ambil', $kode)->exists());

        $this->status = StatusPesanan::Lunas;
        $this->kode_ambil = $kode;
        $this->batas_bayar = null;
        $this->save();
    }

    /** Dihitung dari jatah kalau kuotanya sudah dibagi, dari jumlah pesanan kalau belum. */
    public function total(): int
    {
        return HitungTagihan::total(Berat::keOns($this->jatah_kg ?? $this->jumlah_kg), $this->harga);
    }

    public function dp(): int
    {
        return HitungTagihan::dp(Berat::keOns($this->jumlah_kg), $this->harga);
    }

    public function sisaBayar(): int
    {
        return HitungTagihan::sisaBayar(Berat::keOns($this->jumlah_kg), Berat::keOns($this->jatah_kg ?? $this->jumlah_kg), $this->harga);
    }

    /** Yang harus dibayar sekarang: DP dulu, sisanya setelah kuota dibagi. */
    public function tagihan(): int
    {
        return $this->status === StatusPesanan::MenungguDp ? $this->dp() : $this->sisaBayar();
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
