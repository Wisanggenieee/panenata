<?php

namespace Tests\Feature\Admin;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPanen;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class KunciKuotaTest extends TestCase
{
    use RefreshDatabase;

    private Panen $panen;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
        $this->panen = Panen::factory()->create(['harga' => 20000]);
        $this->panen->forceFill(['tanggal_panen' => today()])->save();
    }

    /**
     * Pesanan 10, 30, dan 80 kg. Isi tiap baris: hasil, jatah, status, dan DP yang dikembalikan.
     *
     * @return array<string, array{float, list<string>, list<StatusPesanan>, list<int>}>
     */
    public static function kasus(): array
    {
        $dibagi = StatusPesanan::KuotaDibagi;

        return [
            'U-01 hasil 70 kg' => [70, ['10.0', '30.0', '30.0'], [$dibagi, $dibagi, $dibagi], []],
            'U-04 hasil lebih banyak dari pesanan' => [150, ['10.0', '30.0', '80.0'], [$dibagi, $dibagi, $dibagi], []],
            'U-05 gagal panen' => [0, ['0.0', '0.0', '0.0'], array_fill(0, 3, StatusPesanan::Dikembalikan), [60000, 180000, 480000]],
            // Jatah 10 kg = Rp200.000, padahal DP pesanan 80 kg Rp480.000.
            'U-06 DP lebih besar dari tagihan' => [30, ['10.0', '10.0', '10.0'], [$dibagi, $dibagi, StatusPesanan::Lunas], [280000]],
        ];
    }

    /**
     * @param  list<string>  $jatah
     * @param  list<StatusPesanan>  $status
     * @param  list<int>  $kembali
     */
    #[DataProvider('kasus')]
    public function test_pembagian_dari_timbang_sampai_terkunci(float $hasil, array $jatah, array $status, array $kembali): void
    {
        $this->freezeSecond();
        $this->pesan(10, 30, 80);

        $this->timbang($hasil)->assertRedirect(route('petani.ringkasan'))->assertSessionHasNoErrors();
        $this->kunci()->assertSessionHasNoErrors();

        $pesanan = $this->panen->pesanan()->oldest('id')->get();
        $this->assertSame($jatah, $pesanan->pluck('jatah_kg')->all());
        $this->assertSame($status, $pesanan->pluck('status')->all());
        $this->assertSame($kembali, Pembayaran::where('jenis', JenisPembayaran::Pengembalian)->where('status', StatusPembayaran::Menunggu)->oldest('id')->pluck('jumlah')->all());

        foreach ($pesanan->where('status', StatusPesanan::KuotaDibagi) as $satu) {
            $this->assertTrue($satu->batas_bayar->equalTo(now()->addDays(2)));
        }

        $this->assertSame($hasil > 0 ? StatusPanen::Dibagi : StatusPanen::Dibatalkan, $this->panen->refresh()->status);
        $this->get(route('admin.kuota.lihat', $this->panen))->assertOk()->assertSee('Pembagian terkunci');
    }

    public function test_contoh_prd_tampil_di_layar(): void
    {
        $this->pesan(10, 30, 80);
        $this->timbang(70);

        $this->actingAs($this->admin)->get(route('admin.kuota.lihat', $this->panen))->assertOk()
            ->assertSeeInOrder(['Rp1.400.000', 'Rp720.000', 'Rp680.000'])
            ->assertSee("70\u{00A0}kg dibagi 3 orang")
            ->assertSee("Sisa 60\u{00A0}kg dibagi 2 orang");
        $this->get(route('admin.kuota'))->assertOk()->assertSee('1 panen menunggu dibagi');
    }

    public function test_simulasi_tidak_menyimpan_apa_pun(): void
    {
        $this->pesan(10, 30, 80);
        $this->timbang(70);

        $this->actingAs($this->admin)->get(route('admin.kuota.lihat', $this->panen).'?coba=30')->assertOk()->assertSee('Ini simulasi')->assertSee('Kembali Rp280.000');

        $this->assertSame('70.0', $this->panen->refresh()->hasil_kg);
        $this->assertNull(Pesanan::first()->jatah_kg);
    }

    public function test_pesanan_yang_belum_bayar_dp_dibatalkan_saat_dikunci(): void
    {
        [$sudah] = $this->pesan(10);
        $belum = Pesanan::factory()->for($this->panen)->create(['jumlah_kg' => 50]);
        $this->timbang(10);

        $this->kunci();

        $this->assertSame('10.0', $sudah->refresh()->jatah_kg);
        $this->assertSame(StatusPesanan::Batal, $belum->refresh()->status);
        $this->assertNull($belum->jatah_kg);
    }

    public function test_harus_dicentang_cocok_dan_angkanya_belum_berubah(): void
    {
        $this->pesan(10);
        $this->timbang(70);

        $this->kunci(['cocok' => null])->assertSessionHasErrors('cocok');
        $this->kunci(['hasil_kg' => '65.0'])->assertSessionHasErrors('cocok');
        $this->kunci(['foto' => 'timbangan/lain.webp'])->assertSessionHasErrors('cocok');

        $this->assertSame(StatusPanen::Ditimbang, $this->panen->refresh()->status);
    }

    public function test_pembagian_yang_terkunci_tidak_bisa_diubah(): void
    {
        $this->pesan(10, 30, 80);
        $this->timbang(70);
        $this->kunci();

        $this->kunci()->assertSessionHasErrors('cocok');
        $this->timbang(100)->assertForbidden();
        $this->assertSame(['10.0', '30.0', '30.0'], $this->panen->pesanan()->oldest('id')->pluck('jatah_kg')->all());
    }

    public function test_kalau_gagal_di_tengah_tidak_ada_yang_berubah(): void
    {
        $this->pesan(10, 30, 80);
        $this->timbang(30);
        Pembayaran::creating(fn () => throw new RuntimeException('listrik mati'));

        $this->kunci()->assertServerError();

        $this->assertSame(StatusPanen::Ditimbang, $this->panen->refresh()->status);
        $this->assertSame(3, $this->panen->pesanan()->where('status', StatusPesanan::DpDiterima)->whereNull('jatah_kg')->count());
    }

    public function test_hanya_petaninya_yang_mengirim_timbangan_dan_wajib_berfoto(): void
    {
        $this->pesan(10);

        $this->actingAs(User::factory()->petani()->create())->post(route('petani.panen.timbang', $this->panen), $this->isiTimbang(70))->assertForbidden();
        $this->timbang(70, ['foto_timbangan' => null])->assertSessionHasErrors(['foto_timbangan' => 'Tambahkan foto timbangan dulu.']);
        $this->timbang(70, ['foto_timbangan' => UploadedFile::fake()->image('kecil.jpg', 700, 900)])->assertSessionHasErrors('foto_timbangan');
        $this->timbang(-1)->assertSessionHasErrors('hasil_kg');

        $this->assertNull($this->panen->refresh()->hasil_kg);
    }

    public function test_belum_hari_panen_atau_belum_ada_dp_tidak_bisa_ditimbang(): void
    {
        $this->timbang(70)->assertForbidden();

        $this->pesan(10);
        $this->panen->forceFill(['tanggal_panen' => today()->addDay()])->save();
        $this->timbang(70)->assertForbidden();
    }

    public function test_petani_memperbaiki_angka_tanpa_mengunggah_foto_lagi(): void
    {
        $this->pesan(10);
        $this->timbang(70);
        $foto = $this->panen->refresh()->foto_timbangan;

        $this->timbang(65.5, ['foto_timbangan' => null])->assertSessionHasNoErrors();

        $this->assertSame(['65.5', $foto], [$this->panen->refresh()->hasil_kg, $this->panen->foto_timbangan]);
        $this->get(route('petani.ringkasan'))->assertOk()->assertSee("65,5\u{00A0}kg");
    }

    public function test_hanya_admin_yang_membuka_dan_mengunci(): void
    {
        $this->pesan(10);
        $this->timbang(70);

        foreach ([$this->panen->petani, User::factory()->create()] as $orang) {
            $this->actingAs($orang)->get(route('admin.kuota.lihat', $this->panen))->assertForbidden();
            $this->post(route('admin.kuota.kunci', $this->panen))->assertForbidden();
        }
    }

    /** @return list<Pesanan> */
    private function pesan(int ...$kg): array
    {
        return array_map(function (int $satu) {
            $pesanan = Pesanan::factory()->for($this->panen)->create(['jumlah_kg' => $satu, 'status' => StatusPesanan::DpDiterima, 'batas_bayar' => null]);
            Pembayaran::factory()->for($pesanan)->create(['jumlah' => $pesanan->dp(), 'status' => StatusPembayaran::Diterima]);

            return $pesanan;
        }, $kg);
    }

    /** @param array<string, mixed> $ganti */
    private function timbang(float $kg, array $ganti = []): TestResponse
    {
        return $this->actingAs($this->panen->petani)->post(route('petani.panen.timbang', $this->panen), [...$this->isiTimbang($kg), ...$ganti]);
    }

    /** @return array<string, mixed> */
    private function isiTimbang(float $kg): array
    {
        return ['hasil_kg' => (string) $kg, 'foto_timbangan' => UploadedFile::fake()->image('timbangan.jpg', 800, 900)];
    }

    /** @param array<string, mixed> $ganti */
    private function kunci(array $ganti = []): TestResponse
    {
        $this->panen->refresh();

        return $this->actingAs($this->admin)->post(route('admin.kuota.kunci', $this->panen), [
            'cocok' => '1', 'hasil_kg' => $this->panen->hasil_kg, 'foto' => $this->panen->foto_timbangan, ...$ganti,
        ]);
    }
}
