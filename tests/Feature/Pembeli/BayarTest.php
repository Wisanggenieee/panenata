<?php

namespace Tests\Feature\Pembeli;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BayarTest extends TestCase
{
    use RefreshDatabase;

    private const HALAMAN = 'https://app.sandbox.midtrans.com/snap/v3/redirection/abc';

    private Pesanan $pesanan;

    /** @var array<string, mixed>|null Jawaban status dari Midtrans pura-pura. Null berarti belum dikenal. */
    private ?array $jawaban = null;

    protected function setUp(): void
    {
        parent::setUp();
        $panen = Panen::factory()->create(['harga' => 20000]);
        $this->pesanan = Pesanan::factory()->for($panen)->create(['jumlah_kg' => 10]);

        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 'abc', 'redirect_url' => self::HALAMAN], 201),
            'api.sandbox.midtrans.com/*' => fn (Request $request) => $this->jawaban === null
                ? Http::response(['status_code' => '404'], 404)
                : Http::response(['order_id' => explode('/', $request->url())[4], 'status_code' => '200', ...$this->jawaban]),
        ]);
    }

    public function test_tombol_bayar_membuka_halaman_midtrans_dengan_jumlah_dari_server(): void
    {
        $this->bayar(['jumlah' => 1])->assertRedirect(self::HALAMAN);

        $pembayaran = $this->pesanan->pembayaran()->sole();
        $this->assertSame([JenisPembayaran::Dp, 60000, StatusPembayaran::Menunggu], [$pembayaran->jenis, $pembayaran->jumlah, $pembayaran->status]);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request['transaction_details'] === ['order_id' => $pembayaran->kode, 'gross_amount' => 60000]
            && $request['expiry']['duration'] === 15);
    }

    public function test_klik_kedua_memakai_halaman_yang_sama_dan_percobaan_baru_memakai_kode_baru(): void
    {
        $this->bayar();
        $this->bayar()->assertRedirect(self::HALAMAN);
        $this->assertSame(1, Pembayaran::count());

        $this->jawaban = ['transaction_status' => 'expire', 'gross_amount' => '60000.00'];
        $this->bayar()->assertRedirect(self::HALAMAN);
        $this->assertSame(2, Pembayaran::distinct()->count('kode'));
        $this->assertSame(1, Pembayaran::where('status', StatusPembayaran::Kedaluwarsa)->count());
    }

    public function test_halaman_bayar_tidak_berlaku_melewati_batas_bayar(): void
    {
        $this->freezeSecond();
        $this->pesanan->forceFill(['batas_bayar' => now()->addMinutes(5)])->save();

        $this->bayar();

        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request['expiry']['duration'] === 5);
    }

    public function test_cek_status_mengubah_pesanan_menjadi_dp_diterima(): void
    {
        $this->bayar();
        $this->jawaban = $this->lunas('60000.00');

        $this->cek()->assertSessionHas('berhasil');

        $this->assertSame(StatusPesanan::DpDiterima, $this->pesanan->refresh()->status);
        $this->assertNull($this->pesanan->batas_bayar);
        $pembayaran = Pembayaran::sole();
        $this->assertSame([StatusPembayaran::Diterima, 'trx-1'], [$pembayaran->status, $pembayaran->id_midtrans]);
    }

    public function test_status_pending_tidak_mengubah_pesanan(): void
    {
        $this->bayar();
        $this->jawaban = ['transaction_status' => 'pending', 'gross_amount' => '60000.00'];

        $this->cek()->assertSessionHas('gagal');

        $this->assertSame(StatusPesanan::MenungguDp, $this->pesanan->refresh()->status);
        $this->assertSame(StatusPembayaran::Menunggu, Pembayaran::sole()->status);
    }

    public function test_jumlah_atau_pemeriksaan_yang_tidak_cocok_ditolak(): void
    {
        $this->bayar();

        foreach ([$this->lunas('1.00'), $this->lunas('60000.00', ['order_id' => 'LAIN']), $this->lunas('60000.00', ['fraud_status' => 'deny'])] as $jawaban) {
            $this->jawaban = $jawaban;
            $this->cek()->assertSessionHas('gagal');
        }

        $this->assertSame(StatusPesanan::MenungguDp, $this->pesanan->refresh()->status);
        $this->assertSame(StatusPembayaran::Menunggu, Pembayaran::sole()->status);
    }

    public function test_notifikasi_ganda_hanya_tercatat_sekali(): void
    {
        $this->bayar();
        $this->jawaban = $this->lunas('60000.00');

        $this->notifikasi()->assertOk();
        $this->notifikasi()->assertOk();

        $this->assertSame(StatusPesanan::DpDiterima, $this->pesanan->refresh()->status);
        $this->assertSame(1, Pembayaran::count());
    }

    public function test_notifikasi_dengan_tanda_tangan_salah_ditolak(): void
    {
        $this->bayar();
        $this->jawaban = $this->lunas('60000.00');

        $this->notifikasi(['signature_key' => 'palsu'])->assertForbidden();
        $this->notifikasi(['gross_amount' => '1.00'])->assertForbidden();
        $this->notifikasi(['signature_key' => null])->assertForbidden();

        $this->assertSame(StatusPesanan::MenungguDp, $this->pesanan->refresh()->status);
    }

    public function test_notifikasi_bertanda_tangan_benar_tetap_ditanyakan_lagi(): void
    {
        $this->bayar();
        $this->jawaban = ['transaction_status' => 'pending', 'gross_amount' => '60000.00'];

        $this->notifikasi(['transaction_status' => 'settlement'])->assertOk();

        $this->assertSame(StatusPesanan::MenungguDp, $this->pesanan->refresh()->status);
    }

    public function test_dp_yang_masuk_setelah_batal_dicatat_untuk_dikembalikan(): void
    {
        $this->bayar();
        $this->pesanan->forceFill(['status' => StatusPesanan::Batal])->save();
        $this->jawaban = $this->lunas('60000.00');

        $this->cek();
        $this->cek();

        $this->assertSame(StatusPesanan::Batal, $this->pesanan->refresh()->status);
        $kembali = Pembayaran::where('jenis', JenisPembayaran::Pengembalian)->sole();
        $this->assertSame([60000, StatusPembayaran::Menunggu], [$kembali->jumlah, $kembali->status]);
    }

    public function test_pelunasan_membuat_pesanan_lunas_dan_berkode_ambil(): void
    {
        $this->pesanan->forceFill(['status' => StatusPesanan::KuotaDibagi, 'jatah_kg' => 7.5, 'batas_bayar' => now()->addDays(2)])->save();

        $this->bayar();
        // 7,5 kg x Rp20.000 = Rp150.000, dikurangi DP Rp60.000.
        $this->assertSame(90000, Pembayaran::sole()->jumlah);

        $this->jawaban = $this->lunas('90000.00');
        $this->cek()->assertSessionHas('berhasil');

        $this->assertSame(StatusPesanan::Lunas, $this->pesanan->refresh()->status);
        $this->assertMatchesRegularExpression('/^\d{4}$/', $this->pesanan->kode_ambil);
    }

    public function test_pesanan_yang_lewat_batas_atau_sudah_dibayar_tidak_bisa_dibayar(): void
    {
        $this->pesanan->forceFill(['batas_bayar' => now()->subMinute()])->save();
        $this->bayar()->assertSessionHas('gagal');

        $this->pesanan->forceFill(['status' => StatusPesanan::DpDiterima, 'batas_bayar' => null])->save();
        $this->bayar();

        $this->assertSame(0, Pembayaran::count());
    }

    public function test_pesanan_orang_lain_tidak_bisa_dibayar_atau_dicek(): void
    {
        $lain = Pesanan::factory()->create();

        $this->actingAs($this->pesanan->pembeli)->post(route('pembeli.pesanan.bayar', $lain))->assertForbidden();
        $this->post(route('pembeli.pesanan.cek', $lain))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_kunci_kosong_memberi_pesan_yang_jelas(): void
    {
        config(['services.midtrans.server_key' => '']);
        $this->bayar()->assertSessionHas('gagal', 'Server Key Midtrans belum diisi di berkas .env.');
        $this->assertSame(0, Pembayaran::count());
    }

    /** @param array<string, mixed> $isi */
    private function bayar(array $isi = []): TestResponse
    {
        return $this->actingAs($this->pesanan->pembeli)->post(route('pembeli.pesanan.bayar', $this->pesanan), $isi);
    }

    private function cek(): TestResponse
    {
        return $this->actingAs($this->pesanan->pembeli)->post(route('pembeli.pesanan.cek', $this->pesanan));
    }

    /** @param array<string, mixed> $ganti */
    private function notifikasi(array $ganti = []): TestResponse
    {
        $kode = Pembayaran::uangMasuk()->sole()->kode;

        return $this->postJson(route('midtrans.notifikasi'), [
            'order_id' => $kode,
            'status_code' => '200',
            'gross_amount' => '60000.00',
            'transaction_status' => 'settlement',
            'signature_key' => hash('sha512', $kode.'200'.'60000.00'.'kunci-tes'),
            ...$ganti,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function lunas(string $jumlah, array $ganti = []): array
    {
        return ['transaction_status' => 'settlement', 'fraud_status' => 'accept', 'transaction_id' => 'trx-1', 'gross_amount' => $jumlah, ...$ganti];
    }
}
