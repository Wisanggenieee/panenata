<?php

namespace Tests\Feature\Models;

use App\Enums\Peran;
use App\Enums\StatusAkun;
use App\Enums\StatusPanen;
use App\Enums\StatusPersetujuan;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\ProfilPetani;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kolom peran, status, dan uang tidak boleh bisa diisi lewat data dari form. */
class KolomTerlindungiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mengisi_peran_dan_status_lewat_create_tidak_mengubahnya(): void
    {
        $user = User::create([
            'name' => 'Bu Rina',
            'email' => 'rina@panenata.test',
            'password' => 'rahasia-sekali',
            'peran' => 'admin',
            'status' => 'nonaktif',
        ]);

        $this->assertSame(Peran::Pembeli, $user->peran);
        $this->assertSame(Peran::Pembeli, $user->fresh()->peran);
        $this->assertSame(StatusAkun::Aktif, $user->fresh()->status);
    }

    public function test_petani_tidak_bisa_menyetujui_dirinya_lewat_update(): void
    {
        $profil = ProfilPetani::factory()->create();

        $profil->update(['status_persetujuan' => 'disetujui']);

        $this->assertSame(StatusPersetujuan::Menunggu, $profil->fresh()->status_persetujuan);
    }

    public function test_harga_hasil_dan_status_panen_tidak_berubah_lewat_update(): void
    {
        $panen = Panen::factory()->create(['harga' => 20000]);

        $panen->update(['harga' => 1, 'hasil_kg' => 999, 'status' => 'selesai', 'petani_id' => User::factory()->create()->id]);

        $segar = $panen->fresh();
        $this->assertSame(20000, $segar->harga);
        $this->assertNull($segar->hasil_kg);
        $this->assertSame(StatusPanen::Dibuka, $segar->status);
        $this->assertSame($panen->getOriginal('petani_id'), $segar->petani_id);
    }

    public function test_harga_jatah_dan_status_pesanan_tidak_berubah_lewat_update(): void
    {
        $pesanan = Pesanan::factory()->create(['harga' => 20000]);

        $pesanan->update(['harga' => 1, 'jatah_kg' => 999, 'status' => 'lunas']);

        $segar = $pesanan->fresh();
        $this->assertSame(20000, $segar->harga);
        $this->assertNull($segar->jatah_kg);
        $this->assertSame(StatusPesanan::MenungguDp, $segar->status);
    }

    public function test_pembayaran_tidak_bisa_dibuat_dari_data_form(): void
    {
        $this->expectException(MassAssignmentException::class);

        Pembayaran::create(['jumlah' => 1, 'status' => 'diterima']);
    }

    public function test_kode_ambil_tidak_ikut_terkirim_sebagai_json(): void
    {
        $pesanan = Pesanan::factory()->create(['kode_ambil' => '4817']);

        $this->assertArrayNotHasKey('kode_ambil', $pesanan->toArray());
    }

    public function test_nomor_hp_yang_sama_ditolak_untuk_akun_kedua(): void
    {
        User::factory()->create(['no_hp' => '081200000201']);

        $this->expectException(UniqueConstraintViolationException::class);

        User::factory()->create(['no_hp' => '081200000201']);
    }

    public function test_banyak_akun_boleh_belum_mengisi_nomor_hp(): void
    {
        User::factory()->count(2)->create(['no_hp' => null]);

        $this->assertSame(2, User::whereNull('no_hp')->count());
    }
}
