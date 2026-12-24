<?php

namespace Database\Seeders;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPanen;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\ProfilPetani;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Data contoh supaya halaman tidak kosong saat dikerjakan dan didemokan.
 * Semua akunnya memakai password "password", jadi hanya boleh jalan di laptop.
 */
class DatabaseSeeder extends Seeder
{
    private User $slamet;

    private User $wati;

    private User $rina;

    private User $joko;

    private User $pengepul;

    private User $sari;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Data contoh hanya boleh dibuat di laptop (APP_ENV local atau testing).');
        }

        $this->salinFoto();

        // Kalau satu bagian gagal, semuanya dibatalkan supaya tidak ada data setengah jadi.
        DB::transaction(function () {
            $this->buatAkun();
            $this->buatPanenDibuka();
            $this->buatPanenSiapDitimbang();
            $this->buatPanenSiapDibagi();
            $this->buatPanenSiapDiambil();
            $this->buatPanenSelesai();
            $this->buatPanenBatal();
            $this->buatYangHampirLewatBatas();
        });
    }

    private function salinFoto(): void
    {
        foreach (['bawang', 'cabai', 'jagung', 'lahan', 'terong', 'timbangan', 'tomat'] as $nama) {
            Storage::disk('public')->put("contoh/$nama.webp", file_get_contents(public_path("aset/foto/$nama.webp")));
        }
    }

    private function buatAkun(): void
    {
        User::factory()->admin()->create(['name' => 'Admin', 'email' => 'admin@panenata.test']);

        $this->slamet = User::factory()->petani()->create(['name' => 'Pak Slamet', 'email' => 'slamet@panenata.test', 'no_hp' => '081200000104']);
        $this->wati = User::factory()->petani()->create(['name' => 'Bu Wati', 'email' => 'wati@panenata.test', 'no_hp' => '081200000105']);
        $lestari = User::factory()->petani()->create(['name' => 'Bu Lestari', 'email' => 'lestari@panenata.test', 'no_hp' => '081200000101']);

        ProfilPetani::factory()->disetujui()->for($this->slamet)->create();
        ProfilPetani::factory()->disetujui()->for($this->wati)->create(['desa' => 'Desa Trawas, Mojokerto', 'luas_lahan' => 0.6, 'tanaman_utama' => 'Tomat']);
        // Belum disetujui, untuk mencoba halaman persetujuan admin.
        ProfilPetani::factory()->for($lestari)->create(['luas_lahan' => 0.4, 'tanaman_utama' => 'Wortel, kubis']);

        $this->rina = User::factory()->create(['name' => 'Bu Rina', 'email' => 'rina@panenata.test', 'no_hp' => '081200000202']);
        $this->joko = User::factory()->create(['name' => 'Pak Joko', 'email' => 'joko@panenata.test', 'no_hp' => '081200000201']);
        $this->pengepul = User::factory()->create(['name' => 'Pengepul', 'email' => 'pengepul@panenata.test', 'no_hp' => '081200000203']);
        $this->sari = User::factory()->create(['name' => 'Warung Sari', 'email' => 'sari@panenata.test', 'no_hp' => '081200000204']);
    }

    private function buatPanenDibuka(): void
    {
        $tomat = $this->panen($this->wati, 'Tomat', 'tomat', 9000, 16, ['perkiraan_kg' => 120, 'batas_per_orang' => 40]);

        $this->bayarDp($this->pesan($tomat, $this->rina, 15, StatusPesanan::DpDiterima, ['batas_bayar' => null]));
        $this->bayarDp($this->pesan($tomat, $this->sari, 20, StatusPesanan::MenungguDp), StatusPembayaran::Menunggu);
        $this->bayarDp($this->pesan($tomat, $this->joko, 10, StatusPesanan::Batal, ['batas_bayar' => now()->subDay()]), StatusPembayaran::Kedaluwarsa);

        // Belum ada pemesan, untuk mencoba mengubah dan menghapus panen (AB-13).
        $this->panen($this->slamet, 'Jagung Manis', 'jagung', 7000, 24, ['perkiraan_kg' => 150, 'batas_per_orang' => 50]);
    }

    /** Panen hari ini, untuk memperagakan timbang dan bagi dari awal. Pesanannya sama dengan contoh di PRD. */
    private function buatPanenSiapDitimbang(): void
    {
        $this->pesananContohPrd($this->panen($this->slamet, 'Cabai Rawit', 'cabai', 20000, 0));
    }

    /** Contoh di PRD: hasil 70 kg, dipesan 10, 30, dan 80 kg. */
    private function buatPanenSiapDibagi(): void
    {
        $cabai = $this->panen($this->slamet, 'Cabai Merah Keriting', 'cabai', 20000, -1, [
            'status' => StatusPanen::Ditimbang,
            'hasil_kg' => 70,
            'foto_timbangan' => 'contoh/timbangan.webp',
        ]);

        $this->pesananContohPrd($cabai);
    }

    private function pesananContohPrd(Panen $panen): void
    {
        foreach ([[$this->rina, 10], [$this->joko, 30], [$this->pengepul, 80]] as [$pembeli, $kg]) {
            $this->bayarDp($this->pesan($panen, $pembeli, $kg, StatusPesanan::DpDiterima, ['batas_bayar' => null]));
        }
    }

    private function buatPanenSiapDiambil(): void
    {
        $bawang = $this->panen($this->wati, 'Bawang Merah', 'bawang', 28000, -2, [
            'status' => StatusPanen::Dibagi,
            'hasil_kg' => 40,
            'foto_timbangan' => 'contoh/timbangan.webp',
            'dikunci_pada' => now()->subHours(6),
        ]);

        $lunas = $this->pesan($bawang, $this->rina, 10, StatusPesanan::Lunas, ['jatah_kg' => 10, 'kode_ambil' => '2086', 'batas_bayar' => null]);
        $this->bayarDp($lunas);
        $this->lunasi($lunas);

        // AB-07: sisa bayar dilunasi dalam 2 hari setelah kuota dikunci.
        $this->bayarDp($this->pesan($bawang, $this->joko, 20, StatusPesanan::KuotaDibagi, ['jatah_kg' => 20, 'batas_bayar' => $bawang->dikunci_pada->addDays(2)]));
    }

    private function buatPanenSelesai(): void
    {
        $terong = $this->panen($this->slamet, 'Terong Ungu', 'terong', 8000, -6, ['status' => StatusPanen::MenungguTransfer] + $this->sudahDibagi(30, 5));
        Pembayaran::catatPenyaluran($terong, $this->pesananDiambil($terong, $this->sari, 30));

        $tomat = $this->panen($this->wati, 'Tomat', 'tomat', 9000, -30, ['status' => StatusPanen::Selesai] + $this->sudahDibagi(60, 29));
        $masuk = $this->pesananDiambil($tomat, $this->rina, 20) + $this->pesananDiambil($tomat, $this->pengepul, 30);

        // AB-07: tidak dilunasi dalam 2 hari, jadi DP-nya hangus dan ikut diteruskan ke petani.
        $hangus = $this->pesan($tomat, $this->joko, 10, StatusPesanan::Hangus, ['jatah_kg' => 10, 'batas_bayar' => null]);
        $this->bayarDp($hangus);
        $masuk += $this->hitungDp($hangus);

        // AB-12: semua uang yang masuk diteruskan ke petani.
        Pembayaran::factory()->create([
            'panen_id' => $tomat->id,
            'pesanan_id' => null,
            'jenis' => JenisPembayaran::Penyaluran,
            'jumlah' => $masuk,
            'status' => StatusPembayaran::Diterima,
            'dibayar_pada' => now()->subDays(26),
        ]);
    }

    private function buatPanenBatal(): void
    {
        $jagung = $this->panen($this->wati, 'Jagung Manis', 'jagung', 7000, 10, [
            'status' => StatusPanen::MintaBatal,
            'alasan_batal' => 'Lahan terendam banjir.',
        ]);
        $this->bayarDp($this->pesan($jagung, $this->joko, 20, StatusPesanan::DpDiterima, ['batas_bayar' => null]));

        $terong = $this->panen($this->slamet, 'Terong Ungu', 'terong', 8000, 5, [
            'status' => StatusPanen::Dibatalkan,
            'alasan_batal' => 'Gagal panen, tanaman terserang ulat.',
        ]);
        $pesanan = $this->pesan($terong, $this->sari, 15, StatusPesanan::Dikembalikan, [
            'batas_bayar' => null,
            'bank_kembali' => 'BCA',
            'rekening_kembali' => '000000007712',
        ]);
        $this->bayarDp($pesanan);

        // AB-09: panen dibatalkan, semua DP dikembalikan.
        $this->bayar($pesanan, JenisPembayaran::Pengembalian, $this->hitungDp($pesanan), StatusPembayaran::Dikembalikan);
    }

    /** Batasnya lewat 10 menit setelah data demo dibuat, supaya U-08 dan U-09 bisa dicoba tanpa menunggu berhari-hari. */
    private function buatYangHampirLewatBatas(): void
    {
        $batas = now()->addMinutes(10);

        // AB-02: DP tidak dibayar dalam 24 jam.
        $jagung = $this->panen($this->wati, 'Jagung Manis', 'jagung', 7000, 12, ['perkiraan_kg' => 100, 'batas_per_orang' => 30]);
        $this->pesan($jagung, $this->pengepul, 25, StatusPesanan::MenungguDp, ['batas_bayar' => $batas, 'created_at' => $batas->copy()->subDay()]);

        // AB-07: sisa bayar tidak dilunasi dalam 2 hari setelah kuota dikunci.
        $bawang = $this->panen($this->slamet, 'Bawang Merah', 'bawang', 28000, -3, [
            'status' => StatusPanen::Dibagi,
            'hasil_kg' => 25,
            'foto_timbangan' => 'contoh/timbangan.webp',
            'dikunci_pada' => $batas->copy()->subDays(2),
            'jadwal_ambil' => today()->addDay()->setTime(8, 0),
        ]);
        $this->bayarDp($this->pesan($bawang, $this->pengepul, 15, StatusPesanan::KuotaDibagi, ['jatah_kg' => 15, 'batas_bayar' => $batas]));
    }

    /** @param  array<string, mixed>  $isi */
    private function panen(User $petani, string $nama, string $foto, int $harga, int $hariLagi, array $isi = []): Panen
    {
        return Panen::factory()->for($petani, 'petani')->create([
            'nama' => $nama,
            'harga' => $harga,
            'foto' => ["contoh/$foto.webp"],
            'tanggal_panen' => today()->addDays($hariLagi),
            'jadwal_ambil' => today()->addDays($hariLagi + 3)->setTime(8, 0),
            ...$isi,
        ]);
    }

    /** @return array<string, mixed> */
    private function sudahDibagi(int $hasilKg, int $hariLalu): array
    {
        return [
            'hasil_kg' => $hasilKg,
            'foto_timbangan' => 'contoh/timbangan.webp',
            'dikunci_pada' => now()->subDays($hariLalu),
        ];
    }

    /** @param  array<string, mixed>  $isi */
    private function pesan(Panen $panen, User $pembeli, int $kg, StatusPesanan $status, array $isi = []): Pesanan
    {
        return Pesanan::factory()->for($panen)->for($pembeli, 'pembeli')->create(['jumlah_kg' => $kg, 'status' => $status, ...$isi]);
    }

    /** Membuat pesanan yang sudah lunas dan diambil, lalu mengembalikan jumlah uang yang masuk. */
    private function pesananDiambil(Panen $panen, User $pembeli, int $kg): int
    {
        $pesanan = $this->pesan($panen, $pembeli, $kg, StatusPesanan::Diambil, ['jatah_kg' => $kg, 'kode_ambil' => '4817', 'batas_bayar' => null]);
        $this->bayarDp($pesanan);
        $this->lunasi($pesanan);

        return $kg * $panen->harga;
    }

    private function bayarDp(Pesanan $pesanan, StatusPembayaran $status = StatusPembayaran::Diterima): void
    {
        $this->bayar($pesanan, JenisPembayaran::Dp, $this->hitungDp($pesanan), $status);
    }

    private function lunasi(Pesanan $pesanan): void
    {
        $sisa = (int) $pesanan->jatah_kg * $pesanan->harga - $this->hitungDp($pesanan);

        $this->bayar($pesanan, JenisPembayaran::Pelunasan, $sisa, StatusPembayaran::Diterima);
    }

    private function bayar(Pesanan $pesanan, JenisPembayaran $jenis, int $jumlah, StatusPembayaran $status): void
    {
        $sudahDibayar = in_array($status, [StatusPembayaran::Diterima, StatusPembayaran::Dikembalikan], true);

        Pembayaran::factory()->for($pesanan)->create([
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'status' => $status,
            'dibayar_pada' => $sudahDibayar ? now() : null,
        ]);
    }

    /** AB-02: DP 30%. Semua pesanan contoh memakai kg bulat, jadi hasilnya selalu pas. */
    private function hitungDp(Pesanan $pesanan): int
    {
        return intdiv((int) $pesanan->jumlah_kg * $pesanan->harga * 30, 100);
    }
}
