<?php

namespace Tests\Feature\Pembeli;

use App\Enums\StatusAkun;
use App\Enums\StatusPanen;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PesanPanenTest extends TestCase
{
    use RefreshDatabase;

    private Panen $panen;

    private User $pembeli;

    protected function setUp(): void
    {
        parent::setUp();
        $this->panen = Panen::factory()->create(['harga' => 20000, 'perkiraan_kg' => 100, 'batas_per_orang' => 80]);
        $this->pembeli = User::factory()->create(['no_hp' => null]);
    }

    public function test_pembeli_memesan_dan_pesanannya_tampil(): void
    {
        $this->freezeSecond();

        $jawaban = $this->pesan(30, ['no_hp' => '+62 812-3456-7890']);
        $pesanan = $this->pembeli->pesanan()->sole();

        $jawaban->assertRedirect(route('pembeli.pesanan.lihat', $pesanan));
        $this->assertSame(StatusPesanan::MenungguDp, $pesanan->status);
        $this->assertTrue($pesanan->batas_bayar->equalTo(now()->addDay()));
        $this->assertSame('081234567890', $this->pembeli->refresh()->no_hp);
        $this->get(route('pembeli.pesanan'))->assertOk()->assertSee($this->panen->nama)->assertSee('Bayar DP Rp180.000');
    }

    /** @return array<string, array{mixed, string}> */
    public static function jumlahSalah(): array
    {
        return [
            '0 kg' => [0, 'Pesanan paling sedikit 1 kg.'],
            'minus' => [-5, 'Pesanan paling sedikit 1 kg.'],
            'lebih dari batas' => [80.1, "Maksimal 80\u{00A0}kg per orang"],
        ];
    }

    #[DataProvider('jumlahSalah')]
    public function test_u07_jumlah_di_luar_batas_ditolak_dengan_penjelasan(mixed $jumlah, string $pesan): void
    {
        $this->pesan($jumlah)->assertSessionHasErrors(['jumlah_kg' => $pesan]);
        $this->assertSame(0, Pesanan::count());
    }

    public function test_dua_pesanan_yang_totalnya_melewati_batas_ditolak(): void
    {
        $this->pesan(50)->assertSessionHasNoErrors();
        $this->pesan(31)->assertSessionHasErrors('jumlah_kg');
        $this->pesan(30)->assertSessionHasNoErrors();

        $this->assertSame(2, $this->pembeli->pesanan()->count());
    }

    public function test_pesanan_yang_batal_tidak_memakan_batas(): void
    {
        Pesanan::factory()->for($this->panen)->for($this->pembeli, 'pembeli')->create(['jumlah_kg' => 80, 'status' => StatusPesanan::Batal]);

        $this->pesan(80)->assertSessionHasNoErrors();
    }

    public function test_harga_palsu_dari_form_tidak_berpengaruh_dan_harga_pesanan_tetap(): void
    {
        $this->pesan(10, ['harga' => 1, 'dp' => 1, 'status' => 'lunas', 'jatah_kg' => 10]);
        $this->panen->forceFill(['harga' => 50000])->save();

        $pesanan = $this->pembeli->pesanan()->sole();
        $this->assertSame(20000, $pesanan->harga);
        $this->assertSame(60000, $pesanan->dp());
        $this->assertSame(StatusPesanan::MenungguDp, $pesanan->status);
        $this->assertNull($pesanan->jatah_kg);
    }

    public function test_nomor_hp_akun_lain_ditolak_walau_ditulis_berbeda(): void
    {
        User::factory()->create(['no_hp' => '081234567890']);

        foreach (['081234567890', '+6281234567890', '62 812 3456 7890'] as $nomor) {
            $this->pesan(10, ['no_hp' => $nomor])->assertSessionHasErrors('no_hp');
        }

        $this->assertSame(0, Pesanan::count());
    }

    public function test_panen_yang_tutup_tidak_bisa_dipesan(): void
    {
        foreach ([
            ['status' => StatusPanen::Ditimbang],
            ['status' => StatusPanen::MintaBatal],
            ['status' => StatusPanen::Dibatalkan],
            ['tanggal_panen' => today()],
        ] as $isi) {
            $tutup = Panen::factory()->create();
            $tutup->forceFill($isi)->save();

            $this->actingAs($this->pembeli)->post(route('panen.pesan', $tutup), $this->isi(10))->assertSessionHasErrors('jumlah_kg');
            $this->get(route('panen.detail', $tutup))->assertOk()->assertSee('Pesanan sudah ditutup');
        }

        $this->assertSame(0, Pesanan::count());
    }

    public function test_panen_tersembunyi_atau_milik_petani_nonaktif_tidak_ada(): void
    {
        $sembunyi = Panen::factory()->create();
        $sembunyi->forceFill(['tampil' => false])->save();
        $this->panen->petani->forceFill(['status' => StatusAkun::Nonaktif])->save();

        foreach ([$sembunyi, $this->panen] as $panen) {
            $this->actingAs($this->pembeli)->get(route('panen.detail', $panen))->assertNotFound();
            $this->getJson(route('panen.hitung', $panen).'?jumlah_kg=5')->assertNotFound();
            $this->post(route('panen.pesan', $panen), $this->isi(10))->assertNotFound();
        }
    }

    public function test_petani_admin_dan_tamu_tidak_bisa_memesan(): void
    {
        $this->post(route('panen.pesan', $this->panen), $this->isi(10))->assertRedirect(route('masuk'));

        foreach ([User::factory()->petani()->create(), User::factory()->admin()->create()] as $orang) {
            $this->actingAs($orang)->post(route('panen.pesan', $this->panen), $this->isi(10))->assertForbidden();
            $this->get(route('panen.detail', $this->panen))->assertOk()->assertSee('Hanya akun pembeli');
        }

        $this->assertSame(0, Pesanan::count());
    }

    public function test_pembeli_tidak_bisa_membuka_atau_membatalkan_pesanan_orang_lain(): void
    {
        $milikLain = Pesanan::factory()->for($this->panen)->create();

        $this->actingAs($this->pembeli)->get(route('pembeli.pesanan.lihat', $milikLain))->assertForbidden();
        $this->delete(route('pembeli.pesanan.batal', $milikLain))->assertForbidden();
        $this->get(route('pembeli.pesanan'))->assertDontSee($milikLain->kode);
        $this->assertSame(StatusPesanan::MenungguDp, $milikLain->refresh()->status);
    }

    public function test_pesanan_hanya_bisa_dibatalkan_sebelum_dp_masuk(): void
    {
        $pesanan = Pesanan::factory()->for($this->panen)->for($this->pembeli, 'pembeli')->create();
        $this->actingAs($this->pembeli)->delete(route('pembeli.pesanan.batal', $pesanan))->assertRedirect(route('pembeli.pesanan'));
        $this->assertSame(StatusPesanan::Batal, $pesanan->refresh()->status);

        $pesanan->forceFill(['status' => StatusPesanan::DpDiterima])->save();
        $this->delete(route('pembeli.pesanan.batal', $pesanan))->assertForbidden();
    }

    public function test_rincian_dihitung_server_termasuk_perkiraan_jatah(): void
    {
        foreach ([10, 30] as $kg) {
            Pesanan::factory()->for($this->panen)->create(['jumlah_kg' => $kg]);
        }

        $this->getJson(route('panen.hitung', $this->panen).'?jumlah_kg=80')->assertExactJson([
            'jumlah' => "80\u{00A0}kg",
            'total' => 'Rp1.600.000',
            'dp' => 'Rp480.000',
            'sisa' => 'Rp1.120.000',
            'judul' => "Perkiraan jatahmu 60\u{00A0}kg dari 80\u{00A0}kg",
            'isi' => 'Pesanan sudah melebihi perkiraan, jadi yang besar dibagi rata.',
            'penuh' => false,
        ]);
        $this->getJson(route('panen.hitung', $this->panen).'?jumlah_kg=abc')->assertJsonPath('judul', 'Isi jumlahnya dulu');
    }

    public function test_tamu_kembali_ke_panen_setelah_masuk(): void
    {
        $this->get(route('panen.detail', $this->panen))->assertOk()->assertSee('Masuk untuk memesan')->assertSee('pesanan kecil dipenuhi dulu');

        $this->post(route('masuk'), ['email' => $this->pembeli->email, 'password' => 'password'])
            ->assertRedirect(route('panen.detail', $this->panen));
    }

    /** @param array<string, mixed> $tambahan */
    private function pesan(mixed $jumlah, array $tambahan = []): TestResponse
    {
        return $this->actingAs($this->pembeli)->post(route('panen.pesan', $this->panen), [...$this->isi($jumlah), ...$tambahan]);
    }

    /** @return array<string, mixed> */
    private function isi(mixed $jumlah): array
    {
        return ['jumlah_kg' => $jumlah, 'no_hp' => '081299998888'];
    }
}
