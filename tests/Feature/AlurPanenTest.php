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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlurPanenTest extends TestCase
{
    use RefreshDatabase;

    /** Transaksi utama untuk demo: dari pesan sampai uang petani ditandai terkirim. */
    public function test_satu_panen_berjalan_dari_dibuka_sampai_selesai(): void
    {
        Storage::fake('public');
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 't', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/t'], 201),
            'api.sandbox.midtrans.com/*' => function ($permintaan) {
                $kode = explode('/', $permintaan->url())[4];

                return Http::response(['order_id' => $kode, 'status_code' => '200', 'transaction_status' => 'settlement', 'fraud_status' => 'accept',
                    'transaction_id' => "id-$kode", 'gross_amount' => Pembayaran::where('kode', $kode)->sole()->jumlah.'.00']);
            },
        ]);
        $petani = ProfilPetani::factory()->disetujui()->create()->user;
        $admin = User::factory()->admin()->create();
        $panen = Panen::factory()->for($petani, 'petani')->create(['harga' => 20000]);

        $pesanan = [];

        foreach ([10, 30, 80] as $nomor => $kg) {
            $pembeli = User::factory()->create();
            $this->actingAs($pembeli)->post(route('panen.pesan', $panen), ['jumlah_kg' => $kg, 'no_hp' => "08121111000$nomor"])->assertSessionHasNoErrors();
            $pesanan[] = $satu = $pembeli->pesanan()->sole();
            $this->bayar($satu);
        }

        $this->travelTo($panen->tanggal_panen->addHours(9));
        $this->actingAs($petani)->post(route('petani.panen.timbang', $panen), ['hasil_kg' => '70', 'foto_timbangan' => UploadedFile::fake()->image('t.jpg', 800, 800)])->assertSessionHasNoErrors();
        $panen->refresh();
        $this->actingAs($admin)->post(route('admin.kuota.kunci', $panen), ['cocok' => 1, 'hasil_kg' => $panen->hasil_kg, 'foto' => $panen->foto_timbangan])->assertSessionHasNoErrors();

        foreach ($pesanan as $satu) {
            $this->bayar($satu);
            $this->actingAs($petani)->post(route('petani.panen.serahkan', $panen), ['kode' => $satu->refresh()->kode_ambil])->assertSessionHasNoErrors();
        }

        $this->assertSame(StatusPanen::MenungguTransfer, $panen->refresh()->status);
        $penyaluran = Pembayaran::where('jenis', JenisPembayaran::Penyaluran)->sole();
        $this->assertSame(1400000, $penyaluran->jumlah);

        $this->actingAs($admin)->post(route('admin.pembayaran.tandai', $penyaluran))->assertSessionHas('berhasil');

        $this->assertSame(StatusPanen::Selesai, $panen->refresh()->status);
        $this->assertSame(StatusPembayaran::Diterima, $penyaluran->refresh()->status);
        $this->assertSame([StatusPesanan::Diambil], Pesanan::pluck('status')->unique()->values()->all());
    }

    private function bayar(Pesanan $pesanan): void
    {
        $this->actingAs($pesanan->pembeli)->post(route('pembeli.pesanan.bayar', $pesanan))->assertRedirectContains('sandbox.midtrans.com');
        $this->post(route('pembeli.pesanan.cek', $pesanan))->assertSessionHas('berhasil');
    }
}
