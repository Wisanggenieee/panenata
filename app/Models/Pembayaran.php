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

    /** AB-12: uang petani yang menunggu ditransfer admin. */
    public static function catatPenyaluran(Panen $panen, int $jumlah): self
    {
        $pembayaran = new self;
        $pembayaran->kode = "SALUR-$panen->id-".Str::upper(Str::random(5));
        $pembayaran->panen_id = $panen->id;
        $pembayaran->jenis = JenisPembayaran::Penyaluran;
        $pembayaran->jumlah = $jumlah;
        $pembayaran->save();

        return $pembayaran;
    }

    #[Scope]
    protected function uangMasuk(Builder $query): void
    {
        $query->whereIn('jenis', [JenisPembayaran::Dp, JenisPembayaran::Pelunasan]);
    }

    #[Scope]
    protected function uangKeluar(Builder $query): void
    {
        $query->whereIn('jenis', [JenisPembayaran::Pengembalian, JenisPembayaran::Penyaluran]);
    }

    /** Uang keluar yang rekening tujuannya sudah ada. */
    #[Scope]
    protected function siapDitransfer(Builder $query): void
    {
        $query->uangKeluar()->where('status', StatusPembayaran::Menunggu)
            ->where(fn (Builder $tujuan) => $tujuan->where('jenis', JenisPembayaran::Penyaluran)
                ->orWhereHas('pesanan', fn (Builder $pesanan) => $pesanan->whereNotNull('rekening_kembali')));
    }

    public function keluar(): bool
    {
        return in_array($this->jenis, [JenisPembayaran::Pengembalian, JenisPembayaran::Penyaluran], true);
    }

    public function uangMasukMenunggu(): bool
    {
        return ! $this->keluar() && $this->status === StatusPembayaran::Menunggu;
    }

    public function bisaDitransfer(): bool
    {
        return $this->keluar() && $this->status === StatusPembayaran::Menunggu && $this->rekening() !== null;
    }

    /** Nomor lengkap, karena admin harus menyalinnya saat mentransfer. */
    public function rekening(): ?string
    {
        [$bank, $nomor] = $this->jenis === JenisPembayaran::Penyaluran
            ? [$this->panen->petani->profilPetani?->bank, $this->panen->petani->profilPetani?->no_rekening]
            : [$this->pesanan->bank_kembali, $this->pesanan->rekening_kembali];

        return $nomor ? "$bank $nomor" : null;
    }

    /** Pembeli yang membayar atau menerima pengembalian, atau petani yang menerima uang panen. */
    public function orang(): User
    {
        return $this->jenis === JenisPembayaran::Penyaluran ? $this->panen->petani : $this->pesanan->pembeli;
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
