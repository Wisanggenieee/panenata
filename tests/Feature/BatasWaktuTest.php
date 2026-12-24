<?php

namespace Tests\Feature;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPanen;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BatasWaktuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
    }

    public function test_u08_dp_lewat_24_jam_menjadi_batal(): void
    {
        $pesanan = Pesanan::factory()->create(['batas_bayar' => now()->addDay()]);

        $this->travelTo(now()->addDay()->subMinute());
        $this->jalankan();
        $this->assertSame(StatusPesanan::MenungguDp, $pesanan->refresh()->status);

        $this->travelTo(now()->addMinute());
        $this->jalankan();
        $this->assertSame(StatusPesanan::Batal, $pesanan->refresh()->status);
    }

    public function test_yang_baru_saja_membayar_tidak_ikut_batal(): void
    {
        $pesanan = Pesanan::factory()->create(['batas_bayar' => now()]);
        $dp = Pembayaran::factory()->for($pesanan)->create(['jumlah' => $pesanan->dp()]);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['order_id' => $dp->kode, 'transaction_status' => 'settlement', 'fraud_status' => 'accept', 'transaction_id' => 'x', 'gross_amount' => "$dp->jumlah.00"])]);

        $this->jalankan();

        $this->assertSame(StatusPesanan::DpDiterima, $pesanan->refresh()->status);
    }

    public function test_kalau_midtrans_tidak_bisa_ditanya_pembatalan_ditunda(): void
    {
        $pesanan = Pesanan::factory()->create(['batas_bayar' => now()]);
        Pembayaran::factory()->for($pesanan)->create();
        Http::fake(['*' => Http::sequence()->push(null, 500)->push(null, 500)->push(null, 500)->whenEmpty(Http::response(['status_code' => '404'], 404))]);

        $this->artisan('panenata:batas-waktu')->expectsOutputToContain('ditunda 1')->assertSuccessful();
        $this->assertSame(StatusPesanan::MenungguDp, $pesanan->refresh()->status);
    }

    public function test_u09_pelunasan_lewat_2_hari_hangus_dan_uangnya_ke_petani(): void
    {
        $panen = $this->panenDibagi();
        $pesanan = Pesanan::factory()->for($panen)->create(['jumlah_kg' => 30, 'jatah_kg' => 30, 'status' => StatusPesanan::KuotaDibagi, 'batas_bayar' => now()->addDays(2)]);
        Pembayaran::factory()->for($pesanan)->create(['jumlah' => 180000, 'status' => StatusPembayaran::Diterima]);

        $this->travelTo(now()->addDays(2)->subMinute());
        $this->jalankan();
        $this->assertSame(StatusPesanan::KuotaDibagi, $pesanan->refresh()->status);

        $this->travelTo(now()->addMinute());
        $this->jalankan();

        $this->assertSame(StatusPesanan::Hangus, $pesanan->refresh()->status);
        $this->assertNull($pesanan->kode_ambil);
        $this->assertSame(StatusPanen::MenungguTransfer, $panen->refresh()->status);
        $this->assertSame(180000, $panen->pembayaran()->where('jenis', JenisPembayaran::Penyaluran)->sole()->jumlah);
        $this->actingAs($pesanan->pembeli)->get(route('pembeli.pesanan'))->assertOk()->assertSee('DP hangus');
    }

    public function test_lewat_2_hari_dari_jadwal_ambil_panen_selesai_dan_aman_diulang(): void
    {
        $panen = $this->panenDibagi(['jadwal_ambil' => now()]);
        $pesanan = Pesanan::factory()->for($panen)->create(['jatah_kg' => 10, 'status' => StatusPesanan::Lunas, 'batas_bayar' => null, 'kode_ambil' => '4817']);
        Pembayaran::factory()->for($pesanan)->create(['jumlah' => 200000, 'status' => StatusPembayaran::Diterima]);

        $this->travelTo(now()->addDays(2)->subMinute());
        $this->jalankan();
        $this->assertSame(StatusPesanan::Lunas, $pesanan->refresh()->status);

        $this->travelTo(now()->addMinute());
        $this->jalankan();
        $this->artisan('panenata:batas-waktu')->expectsOutputToContain('Batal 0, hangus 0, selesai 0, ditunda 0.')->assertSuccessful();

        $this->assertSame(StatusPesanan::Diambil, $pesanan->refresh()->status);
        $this->assertSame(200000, Pembayaran::where('jenis', JenisPembayaran::Penyaluran)->sole()->jumlah);
    }

    public function test_admin_menyetujui_batal_dan_semua_dp_kembali(): void
    {
        $panen = $this->mintaBatal();
        $sudahDp = Pesanan::factory()->for($panen)->create(['jumlah_kg' => 30, 'status' => StatusPesanan::DpDiterima, 'batas_bayar' => null]);
        $belumDp = Pesanan::factory()->for($panen)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.panen', ['pilih' => $panen]))->assertOk()->assertSee('Setujui pembatalan')->assertSee('Banjir');
        $this->post(route('admin.panen.setujui-batal', $panen), ['alasan_batal' => 'Lahan terendam'])->assertSessionHas('berhasil');
        $this->post(route('admin.panen.setujui-batal', $panen), ['alasan_batal' => 'Lagi'])->assertSessionHas('gagal');

        $this->assertSame([StatusPanen::Dibatalkan, 'Lahan terendam'], [$panen->refresh()->status, $panen->alasan_batal]);
        $this->assertSame([StatusPesanan::Dikembalikan, StatusPesanan::Batal], [$sudahDp->refresh()->status, $belumDp->refresh()->status]);
        $kembali = Pembayaran::where('jenis', JenisPembayaran::Pengembalian)->sole();
        $this->assertSame([$sudahDp->id, 180000], [$kembali->pesanan_id, $kembali->jumlah]);
    }

    public function test_admin_menolak_batal_dan_panen_tetap_berjalan(): void
    {
        $panen = $this->mintaBatal();

        $this->actingAs($panen->petani)->post(route('admin.panen.tolak-batal', $panen))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.panen.tolak-batal', $panen))->assertSessionHas('berhasil');

        $this->assertSame([StatusPanen::Dibuka, null], [$panen->refresh()->status, $panen->alasan_batal]);
    }

    private function jalankan(): void
    {
        $this->artisan('panenata:batas-waktu')->assertSuccessful();
    }

    /** @param array<string, mixed> $isi */
    private function panenDibagi(array $isi = []): Panen
    {
        return Panen::factory()->create(['harga' => 20000, 'status' => StatusPanen::Dibagi, 'hasil_kg' => 70, 'dikunci_pada' => now(), ...$isi]);
    }

    private function mintaBatal(): Panen
    {
        return Panen::factory()->create(['harga' => 20000, 'status' => StatusPanen::MintaBatal, 'alasan_batal' => 'Banjir']);
    }
}
