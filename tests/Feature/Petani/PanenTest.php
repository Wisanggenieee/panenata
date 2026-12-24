<?php

namespace Tests\Feature\Petani;

use App\Enums\StatusPanen;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pesanan;
use App\Models\ProfilPetani;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanenTest extends TestCase
{
    use RefreshDatabase;

    private User $petani;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->petani = ProfilPetani::factory()->disetujui()->create()->user;
    }

    public function test_petani_yang_disetujui_membuka_panen(): void
    {
        $this->buka()->assertRedirect(route('petani.panen'))->assertSessionHasNoErrors();

        $panen = $this->petani->panen()->sole();
        $this->assertSame(9000, $panen->harga);
        $this->assertSame(StatusPanen::Dibuka, $panen->status);
        $this->assertCount(2, $panen->foto);
        Storage::disk('public')->assertExists($panen->foto);
        $this->get(route('petani.panen'))->assertOk()->assertSee('Tomat Ceri');
    }

    public function test_u13_petani_belum_disetujui_ditolak(): void
    {
        $belum = ProfilPetani::factory()->create()->user;

        $this->actingAs($belum)->get(route('petani.panen.buka'))->assertForbidden();
        $this->actingAs($belum)->post(route('petani.panen.buka'), $this->isi())->assertForbidden();
        $this->assertSame(0, Panen::count());
    }

    public function test_foto_kelima_ditolak(): void
    {
        $this->buka(['foto' => array_map(fn () => $this->foto(), range(1, 5))])
            ->assertSessionHasErrors(['foto' => 'Foto paling banyak 4.']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** @return array<string, array{string, mixed}> */
    public static function isianSalah(): array
    {
        return [
            'tanpa foto' => ['foto', []],
            'harga nol' => ['harga', 0],
            'harga pecahan' => ['harga', 9000.5],
            'batas kurang dari 1 kg' => ['batas_per_orang', 0.9],
            'batas lebih dari perkiraan' => ['batas_per_orang', 121],
            'berat dua angka desimal' => ['perkiraan_kg', 100.25],
            'panen hari ini' => ['tanggal_panen', 'hari ini'],
            'diambil sebelum panen' => ['jadwal_ambil', 'hari ini'],
        ];
    }

    #[DataProvider('isianSalah')]
    public function test_isian_yang_tidak_masuk_akal_ditolak(string $kolom, mixed $nilai): void
    {
        if ($nilai === 'hari ini') {
            $nilai = $kolom === 'tanggal_panen' ? today()->format('Y-m-d') : today()->format('Y-m-d\TH:i');
        }

        $this->buka([$kolom => $nilai])->assertSessionHasErrors($kolom);
        $this->assertSame(0, Panen::count());
    }

    public function test_admin_dan_petani_lain_tidak_bisa_mengubah_harga(): void
    {
        $panen = $this->panen();
        $admin = User::factory()->admin()->create();
        $lain = ProfilPetani::factory()->disetujui()->create()->user;

        foreach ([$admin, $lain] as $orang) {
            $this->actingAs($orang)->put(route('petani.panen.ubah', $panen), $this->isi(['harga' => 1000]))->assertForbidden();
            $this->actingAs($orang)->delete(route('petani.panen.hapus', $panen))->assertForbidden();
        }

        $this->assertSame(20000, $panen->refresh()->harga);
        $this->assertNotSoftDeleted($panen);
    }

    public function test_panen_yang_sudah_dipesan_tidak_bisa_diubah_atau_dihapus(): void
    {
        $panen = $this->panen();
        Pesanan::factory()->for($panen)->create();

        $this->actingAs($this->petani)->put(route('petani.panen.ubah', $panen), $this->isi())->assertForbidden();
        $this->actingAs($this->petani)->delete(route('petani.panen.hapus', $panen))->assertForbidden();
        $this->assertSame(20000, $panen->refresh()->harga);
    }

    public function test_pesanan_yang_batal_tidak_mengunci_panen(): void
    {
        $panen = $this->panen();
        Pesanan::factory()->for($panen)->create(['status' => StatusPesanan::Batal]);

        $this->actingAs($this->petani)->delete(route('petani.panen.hapus', $panen))->assertRedirect();
        $this->assertSoftDeleted($panen);
    }

    public function test_mengubah_panen_menyimpan_urutan_foto_dan_membuang_yang_dihapus(): void
    {
        $panen = $this->panen(['foto' => ['panen/a.webp', 'panen/b.webp']]);
        Storage::disk('public')->put('panen/a.webp', 'a');
        Storage::disk('public')->put('panen/b.webp', 'b');

        $this->actingAs($this->petani)
            ->put(route('petani.panen.ubah', $panen), $this->isi(['foto' => [['lama' => 'panen/b.webp'], $this->foto()]]))
            ->assertSessionHasNoErrors();

        $this->assertSame('panen/b.webp', $panen->refresh()->foto[0]);
        $this->assertCount(2, $panen->foto);
        Storage::disk('public')->assertMissing('panen/a.webp')->assertExists('panen/b.webp');
    }

    public function test_foto_milik_panen_lain_tidak_bisa_dipakai(): void
    {
        $this->panen(['foto' => ['panen/orang-lain.webp']]);

        $this->buka(['foto' => [['lama' => 'panen/orang-lain.webp']]])->assertSessionHasErrors('foto.0.lama');
    }

    public function test_panen_yang_dipesan_diajukan_batal_dengan_alasan_lalu_ditarik(): void
    {
        $panen = $this->panen();
        $alamat = route('petani.panen.batal', $panen);
        $this->actingAs($this->petani)->post($alamat, ['alasan_batal' => 'Banjir'])->assertForbidden();

        Pesanan::factory()->for($panen)->create();
        $this->post($alamat, ['alasan_batal' => ''])->assertSessionHasErrorsIn("batal$panen->id", 'alasan_batal');
        $this->post($alamat, ['alasan_batal' => 'Banjir'])->assertSessionHas('berhasil');
        $this->assertSame(StatusPanen::MintaBatal, $panen->refresh()->status);
        $this->get(route('petani.panen'))->assertSee('Alasan: Banjir');

        $this->delete($alamat);
        $this->assertSame(StatusPanen::Dibuka, $panen->refresh()->status);
        $this->assertNull($panen->alasan_batal);
    }

    /** @param array<string, mixed> $isi */
    private function panen(array $isi = []): Panen
    {
        return Panen::factory()->for($this->petani, 'petani')->create($isi);
    }

    /** @param array<string, mixed> $ubahan */
    private function buka(array $ubahan = [])
    {
        return $this->actingAs($this->petani)->post(route('petani.panen.buka'), $this->isi($ubahan));
    }

    /**
     * @param  array<string, mixed>  $ubahan
     * @return array<string, mixed>
     */
    private function isi(array $ubahan = []): array
    {
        return [
            'foto' => [$this->foto(), $this->foto()],
            'nama' => 'Tomat Ceri',
            'harga' => 9000,
            'perkiraan_kg' => 120,
            'batas_per_orang' => 40,
            'tanggal_panen' => today()->addDays(5)->format('Y-m-d'),
            'jadwal_ambil' => today()->addDays(6)->setTime(8, 0)->format('Y-m-d\TH:i'),
            'lokasi_ambil' => 'Balai Desa Pacet',
            ...$ubahan,
        ];
    }

    /** @return array<string, mixed> */
    private function foto(): array
    {
        return ['berkas' => UploadedFile::fake()->image('tomat.jpg', 1200, 900), 'geser' => ['x' => '50', 'y' => '50']];
    }
}
