<?php

namespace Tests\Feature\Admin;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPanen;
use App\Enums\StatusPembayaran;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_total_laporan_cocok_dengan_isi_tabel_pembayaran(): void
    {
        $this->seed(DatabaseSeeder::class);

        $total = $this->laporanDi([])->viewData('total');

        // Dihitung ulang dengan cara lain, langsung dari tabelnya.
        $jumlah = fn (array $jenis, string $status) => (int) DB::table('pembayaran')->whereIn('jenis', $jenis)->where('status', $status)->sum('jumlah');
        $this->assertGreaterThan(0, $total['masuk']);
        $this->assertSame($jumlah(['dp', 'pelunasan'], 'diterima'), $total['masuk']);
        $this->assertSame($jumlah(['penyaluran'], 'diterima'), $total['diteruskan']);
        $this->assertSame($jumlah(['pengembalian'], 'dikembalikan'), $total['dikembalikan']);
        $this->assertSame($total['masuk'] - $total['diteruskan'] - $total['dikembalikan'], $total['ditahan']);
    }

    public function test_hanya_uang_yang_sudah_berpindah_yang_dihitung(): void
    {
        $this->transaksi(100000, '2027-01-05 10:00');
        $this->transaksi(30000, '2027-01-06 10:00', JenisPembayaran::Penyaluran);
        $this->transaksi(20000, '2027-01-07 10:00', JenisPembayaran::Pengembalian, StatusPembayaran::Dikembalikan);
        $this->transaksi(7000, null, JenisPembayaran::Dp, StatusPembayaran::Menunggu);
        $this->transaksi(9000, null, JenisPembayaran::Dp, StatusPembayaran::Kedaluwarsa);

        $this->assertSame(['masuk' => 100000, 'diteruskan' => 30000, 'dikembalikan' => 20000, 'ditahan' => 50000], $this->laporanDi([])->viewData('total'));
    }

    public function test_saringan_tanggal_mengikutkan_hari_pertama_dan_terakhir(): void
    {
        $this->transaksi(1, '2027-01-04 23:59:59');
        $this->transaksi(10, '2027-01-05 00:00:00');
        $this->transaksi(100, '2027-01-07 23:59:59');
        $this->transaksi(1000, '2027-01-08 00:00:00');

        $this->assertSame(110, $this->laporanDi(['dari' => '2027-01-05', 'sampai' => '2027-01-07'])->viewData('total')['masuk']);
        $this->get(route('admin.laporan', ['dari' => '2027-01-07', 'sampai' => '2027-01-05']))->assertRedirect(route('admin.laporan'))->assertSessionHasErrors('sampai');
    }

    public function test_saringan_hasil_panen(): void
    {
        $this->transaksi(100, '2027-01-05 10:00', panen: Panen::factory()->create(['nama' => 'Tomat']));
        $this->transaksi(900, '2027-01-05 10:00', panen: Panen::factory()->create(['nama' => 'Cabai']));

        $this->assertSame(100, $this->laporanDi(['panen' => 'Tomat'])->viewData('total')['masuk']);
        $this->laporanDi(['panen' => 'Semangka'])->assertSee('Tidak ada transaksi');
    }

    public function test_selain_admin_tidak_bisa_membuka_laporan(): void
    {
        $this->get(route('admin.laporan'))->assertRedirect(route('masuk'));
        $this->actingAs(User::factory()->create())->get(route('admin.laporan'))->assertForbidden();
        $this->actingAs(User::factory()->petani()->create())->get(route('admin.laporan'))->assertForbidden();
    }

    public function test_ringkasan_menampilkan_yang_perlu_diurus(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.ringkasan'))->assertOk()->assertSee('semua sudah beres');

        $timbang = Panen::factory()->create(['nama' => 'Cabai', 'status' => StatusPanen::Ditimbang, 'hasil_kg' => 70]);
        $batal = Panen::factory()->create(['nama' => 'Jagung', 'status' => StatusPanen::MintaBatal, 'alasan_batal' => 'Banjir']);

        $this->get(route('admin.ringkasan'))->assertOk()->assertSee('Hari ini ada 2')
            ->assertSee(route('admin.kuota.lihat', $timbang))->assertSee(route('admin.panen', ['pilih' => $batal]));
    }

    /** @param array<string, string> $saringan */
    private function laporanDi(array $saringan): TestResponse
    {
        return $this->actingAs(User::factory()->admin()->create())->get(route('admin.laporan', $saringan))->assertOk();
    }

    private function transaksi(int $jumlah, ?string $waktu, JenisPembayaran $jenis = JenisPembayaran::Dp, StatusPembayaran $status = StatusPembayaran::Diterima, ?Panen $panen = null): void
    {
        $pesanan = Pesanan::factory()->for($panen ?? Panen::factory())->create();
        Pembayaran::factory()->for($pesanan)->create(['panen_id' => $pesanan->panen_id, 'jumlah' => $jumlah, 'jenis' => $jenis, 'status' => $status, 'dibayar_pada' => $waktu]);
    }
}
