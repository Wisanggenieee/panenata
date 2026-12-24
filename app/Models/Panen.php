<?php

namespace App\Models;

use App\Enums\StatusAkun;
use App\Enums\StatusPanen;
use App\Enums\StatusPesanan;
use Database\Factories\PanenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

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

    /** Yang boleh dipesan pembeli: masih dibuka, belum hari panen, tidak disembunyikan, dan petaninya aktif. */
    #[Scope]
    protected function bisaDipesan(Builder $query): void
    {
        $query->where('status', StatusPanen::Dibuka)
            ->where('tampil', true)
            ->whereDate('tanggal_panen', '>', today())
            ->whereRelation('petani', 'status', StatusAkun::Aktif);
    }

    /** Menambah kolom "dipesan" (kg) dalam satu query, supaya tidak menghitung ulang untuk tiap kartu. */
    #[Scope]
    protected function denganDipesan(Builder $query): void
    {
        $query->withSum(['pesanan as dipesan' => fn (Builder $pesanan) => $pesanan->whereIn('status', StatusPesanan::terhitung())], 'jumlah_kg');
    }

    /** AB-13: pesanan yang batal karena DP tidak dibayar tidak dihitung. */
    public function sudahDipesan(): bool
    {
        return $this->pesanan()->where('status', '!=', StatusPesanan::Batal)->exists();
    }

    public function siapDitimbang(): bool
    {
        return $this->status === StatusPanen::Dibuka && $this->tanggal_panen->lte(today());
    }

    /** Yang menunggu petani menimbang: hari panennya sudah tiba dan ada yang sudah membayar DP. */
    #[Scope]
    protected function perluDitimbang(Builder $query): void
    {
        $query->where('status', StatusPanen::Dibuka)
            ->whereDate('tanggal_panen', '<=', today())
            ->whereRelation('pesanan', 'status', StatusPesanan::DpDiterima);
    }

    /** @return list<string> Alamat web semua foto. Yang pertama menjadi sampul. */
    public function urlFoto(): array
    {
        return array_map(fn (string $lokasi) => Storage::disk('public')->url($lokasi), $this->foto ?? []);
    }

    public function urlFotoTimbangan(): ?string
    {
        return $this->foto_timbangan ? Storage::disk('public')->url($this->foto_timbangan) : null;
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
