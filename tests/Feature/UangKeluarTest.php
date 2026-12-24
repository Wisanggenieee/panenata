<?php

namespace Tests\Feature;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPanen;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\ProfilPetani;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class UangKeluarTest extends TestCase
{
    use RefreshDatabase;

    private Panen $panen;

    protected function setUp(): void
    {
        parent::setUp();
        $petani = ProfilPetani::factory()->disetujui()->create()->user;
        $this->panen = Panen::factory()->for($petani, 'petani')->create(['harga' => 20000, 'status' => StatusPanen::Dibagi, 'hasil_kg' => 70, 'dikunci_pada' => now()]);
    }

    public function test_u10_kode_salah_ditolak_dan_status_tetap_lunas(): void
    {
        $pesanan = $this->lunas('4817');

        $this->serahkan('1234')->assertSessionHasErrorsIn("serah{$this->panen->id}", ['kode' => 'Kode tidak cocok. Cek lagi di nota pembeli.']);

        $this->assertSame(StatusPesanan::Lunas, $pesanan->refresh()->status);
    }

    public function test_kode_yang_sudah_dipakai_ditolak(): void
    {
        $pesanan = $this->lunas('4817');
        $this->lunas('2086');
        $this->serahkan('4817')->assertSessionHas('berhasil');

        $this->serahkan('4817')->assertSessionHasErrorsIn("serah{$this->panen->id}", ['kode' => "Kode ini sudah dipakai {$pesanan->pembeli->name}."]);
        $this->assertSame(StatusPanen::Dibagi, $this->panen->refresh()->status);
    }

    public function test_tebakan_kode_dibatasi_walau_akhirnya_benar(): void
    {
        $pesanan = $this->lunas('4817');

        foreach (range(1, 5) as $tebakan) {
            $this->serahkan("000$tebakan");
        }

        $this->serahkan('4817')->assertSessionHasErrorsIn("serah{$this->panen->id}", ['kode' => 'Sudah 5 kali salah. Coba lagi dalam 60 menit.']);
        $this->assertSame(StatusPesanan::Lunas, $pesanan->refresh()->status);

        $this->travel(61)->minutes();
        $this->serahkan('4817')->assertSessionHas('berhasil');
    }

    public function test_petani_lain_ditolak_dan_kode_tidak_ditampilkan_ke_petani(): void
    {
        $this->lunas('4817');

        $this->actingAs(User::factory()->petani()->create())->post(route('petani.panen.serahkan', $this->panen), ['kode' => '4817'])->assertForbidden();
        $this->actingAs($this->panen->petani)->get(route('petani.panen'))->assertOk()->assertSee('Serahkan panen')->assertDontSee('4817');
    }

    public function test_uang_petani_adalah_uang_masuk_dikurangi_pengembalian_termasuk_dp_hangus(): void
    {
        $this->lunas('4817', kg: 10);
        $this->pesanan(StatusPesanan::Hangus, 30);
        // Pesan 80 kg, dapat 10 kg: DP Rp480.000, tagihan Rp200.000, kembali Rp280.000.
        $lebih = $this->pesanan(StatusPesanan::Lunas, 80, ['jatah_kg' => 10, 'kode_ambil' => '3350']);
        Pembayaran::catat($lebih, JenisPembayaran::Pengembalian, 280000);

        $this->serahkan('4817');
        $this->assertSame(0, Pembayaran::where('jenis', JenisPembayaran::Penyaluran)->count());
        $this->serahkan('3350');

        // Rp200.000 + DP hangus Rp180.000 + Rp200.000.
        $this->assertSame(580000, Pembayaran::where('jenis', JenisPembayaran::Penyaluran)->sole()->jumlah);
    }

    public function test_menandai_dua_kali_hanya_tercatat_sekali(): void
    {
        $this->lunas('4817');
        $this->serahkan('4817');
        $penyaluran = Pembayaran::where('jenis', JenisPembayaran::Penyaluran)->sole();
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.pembayaran.tandai', $penyaluran))->assertSessionHas('berhasil');
        $waktu = $penyaluran->refresh()->dibayar_pada;
        $this->travel(5)->minutes();
        $this->post(route('admin.pembayaran.tandai', $penyaluran))->assertSessionHas('gagal');

        $this->assertTrue($waktu->equalTo($penyaluran->refresh()->dibayar_pada));
        $this->assertSame(1, Pembayaran::where('jenis', JenisPembayaran::Penyaluran)->count());
    }

    public function test_pengembalian_menunggu_rekening_pembeli_dulu(): void
    {
        $pesanan = $this->pesanan(StatusPesanan::Dikembalikan, 10, ['jatah_kg' => 0]);
        $kembali = Pembayaran::catat($pesanan, JenisPembayaran::Pengembalian, 60000);
        $admin = User::factory()->admin()->create();
        $alamat = route('pembeli.pesanan.rekening', $pesanan);

        $this->actingAs($admin)->get(route('admin.pembayaran'))->assertOk()->assertSee('Menunggu nomor rekening');
        $this->post(route('admin.pembayaran.tandai', $kembali))->assertSessionHas('gagal');

        $this->actingAs(User::factory()->create())->post($alamat, ['bank_kembali' => 'BRI', 'rekening_kembali' => '12345678'])->assertForbidden();
        $this->actingAs($pesanan->pembeli)->post($alamat, ['bank_kembali' => 'BRI', 'rekening_kembali' => '1234'])->assertSessionHasErrorsIn("rekening$pesanan->id", 'rekening_kembali');
        $this->post($alamat, ['bank_kembali' => 'BRI', 'rekening_kembali' => '0021 0100 5521'])->assertSessionHasNoErrors();
        $this->get(route('pembeli.pesanan'))->assertOk()->assertSee('BRI akhiran 5521');

        $this->actingAs($admin)->get(route('admin.pembayaran'))->assertSee('BRI 002101005521');
        $this->post(route('admin.pembayaran.tandai', $kembali))->assertSessionHas('berhasil');
        $this->assertSame(StatusPembayaran::Dikembalikan, $kembali->refresh()->status);
        $this->actingAs($pesanan->pembeli)->post($alamat, ['bank_kembali' => 'BCA', 'rekening_kembali' => '99999999'])->assertForbidden();
    }

    public function test_uang_masuk_tidak_bisa_ditandai_dan_hanya_admin_yang_menandai(): void
    {
        $dp = Pembayaran::factory()->create();

        $this->actingAs($this->panen->petani)->get(route('admin.pembayaran'))->assertForbidden();
        $this->post(route('admin.pembayaran.tandai', $dp))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.pembayaran.tandai', $dp))->assertSessionHas('gagal');
        $this->assertSame(StatusPembayaran::Menunggu, $dp->refresh()->status);
    }

    public function test_nota_dan_kode_ambil_hanya_untuk_pembelinya_setelah_lunas(): void
    {
        $pesanan = $this->lunas('4817', kg: 30);
        $belum = $this->pesanan(StatusPesanan::KuotaDibagi, 10, ['jatah_kg' => 10]);

        $this->actingAs($pesanan->pembeli)->get(route('pembeli.nota'))->assertOk()->assertSee('4817')->assertSee('Rp600.000');
        $this->actingAs($belum->pembeli)->get(route('pembeli.nota.lihat', $pesanan))->assertForbidden();
        $this->get(route('pembeli.nota.lihat', $belum))->assertForbidden();
        $this->get(route('pembeli.nota'))->assertOk()->assertSee('Belum ada nota');
    }

    private function lunas(string $kode, int $kg = 10): Pesanan
    {
        $pesanan = $this->pesanan(StatusPesanan::Lunas, $kg, ['jatah_kg' => $kg, 'kode_ambil' => $kode]);
        Pembayaran::factory()->for($pesanan)->create(['jenis' => JenisPembayaran::Pelunasan, 'jumlah' => $pesanan->sisaBayar(), 'status' => StatusPembayaran::Diterima, 'dibayar_pada' => now()]);

        return $pesanan;
    }

    /** @param array<string, mixed> $isi */
    private function pesanan(StatusPesanan $status, int $kg, array $isi = []): Pesanan
    {
        $pesanan = Pesanan::factory()->for($this->panen)->create(['jumlah_kg' => $kg, 'jatah_kg' => $kg, 'status' => $status, 'batas_bayar' => null, ...$isi]);
        Pembayaran::factory()->for($pesanan)->create(['jumlah' => $pesanan->dp(), 'status' => StatusPembayaran::Diterima, 'dibayar_pada' => now()]);

        return $pesanan;
    }

    private function serahkan(string $kode): TestResponse
    {
        return $this->actingAs($this->panen->petani)->post(route('petani.panen.serahkan', $this->panen), ['kode' => $kode]);
    }
}
