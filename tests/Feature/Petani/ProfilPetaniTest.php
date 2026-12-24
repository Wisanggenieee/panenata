<?php

namespace Tests\Feature\Petani;

use App\Enums\StatusPersetujuan;
use App\Models\ProfilPetani;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfilPetaniTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_petani_mengirim_profil_lalu_menunggu_admin(): void
    {
        $petani = User::factory()->petani()->create(['no_hp' => null]);

        $this->kirim($petani)->assertRedirect(route('petani.profil'))->assertSessionHasNoErrors();

        $profil = $petani->refresh()->profilPetani;
        $this->assertSame('081234567890', $petani->no_hp);
        $this->assertSame(StatusPersetujuan::Menunggu, $profil->status_persetujuan);
        $this->assertFalse($petani->bolehBukaPanen());
        Storage::disk('public')->assertExists($profil->foto_lahan);
    }

    public function test_u11_foto_800_x_600_ditolak_dan_ukuran_minimal_disebut(): void
    {
        $petani = User::factory()->petani()->create();

        $this->kirim($petani, ['foto_lahan' => UploadedFile::fake()->image('lahan.jpg', 800, 600)])
            ->assertSessionHasErrors(['foto_lahan' => 'Foto ini 800 x 600 px, terlalu kecil. Minimal 1200 x 900 px.']);

        $this->assertNull($petani->refresh()->profilPetani);
    }

    public function test_berkas_php_yang_dinamai_jpg_ditolak(): void
    {
        $this->kirim(User::factory()->petani()->create(), [
            'foto_lahan' => UploadedFile::fake()->createWithContent('lahan.jpg', '<?php echo "halo";'),
        ])->assertSessionHasErrors('foto_lahan');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_foto_disimpan_ulang_sebagai_webp_4_banding_3_dengan_nama_acak(): void
    {
        $petani = User::factory()->petani()->create();
        $this->kirim($petani, ['foto_lahan' => UploadedFile::fake()->image('../rahasia.php.jpg', 2400, 1000)]);

        $lokasi = $petani->refresh()->profilPetani->foto_lahan;
        [$lebar, $tinggi, $jenis] = getimagesize(Storage::disk('public')->path($lokasi));

        $this->assertMatchesRegularExpression('#^lahan/[A-Za-z0-9]{40}\.webp$#', $lokasi);
        $this->assertSame(IMAGETYPE_WEBP, $jenis);
        $this->assertEqualsWithDelta(4 / 3, $lebar / $tinggi, 0.01);
    }

    public function test_foto_lebih_dari_5_mb_ditolak(): void
    {
        $foto = UploadedFile::fake()->image('lahan.jpg', 1200, 900)->size(5121);
        file_put_contents($foto->getRealPath(), str_repeat('0', 5 * 1024 * 1024), FILE_APPEND);

        $this->kirim(User::factory()->petani()->create(), ['foto_lahan' => $foto])->assertSessionHasErrors('foto_lahan');
    }

    /** @return array<string, array{array<string, mixed>, StatusPersetujuan}> */
    public static function perubahan(): array
    {
        return [
            'rekening' => [['no_rekening' => '9998887776'], StatusPersetujuan::Menunggu],
            'luas lahan' => [['luas_lahan' => '2,5'], StatusPersetujuan::Menunggu],
            'nomor HP saja' => [['no_hp' => '081299998888'], StatusPersetujuan::Disetujui],
        ];
    }

    /** @param array<string, mixed> $ubahan */
    #[DataProvider('perubahan')]
    public function test_mengubah_lahan_atau_rekening_harus_disetujui_lagi(array $ubahan, StatusPersetujuan $status): void
    {
        $profil = ProfilPetani::factory()->disetujui()->create();
        $petani = $profil->user;
        $data = [...$profil->only(['desa', 'luas_lahan', 'tanaman_utama', 'bank', 'no_rekening']), 'no_hp' => $petani->no_hp ?? '081211112222'];

        $this->actingAs($petani)->post(route('petani.profil'), [...$data, ...$ubahan])->assertSessionHasNoErrors();

        $this->assertSame($status, $profil->refresh()->status_persetujuan);
    }

    public function test_nomor_hp_yang_sama_dengan_tulisan_berbeda_ditolak(): void
    {
        User::factory()->create(['no_hp' => '081234567890']);

        $this->kirim(User::factory()->petani()->create(), ['no_hp' => '+62 812-3456-7890'])->assertSessionHasErrors('no_hp');
    }

    public function test_petani_lain_tidak_bisa_melihat_atau_mengubah_profil_ini(): void
    {
        $profil = ProfilPetani::factory()->create(['no_rekening' => '1112223334445']);
        $lain = User::factory()->petani()->create();

        $this->assertFalse($lain->can('view', $profil));
        $this->assertFalse($lain->can('update', $profil));
        $this->assertTrue($profil->user->can('view', $profil));
        $this->actingAs($lain)->get(route('petani.profil'))->assertOk()->assertDontSee('1112223334445');
        $this->actingAs($lain)->get(route('admin.petani', ['pilih' => $profil->user_id]))->assertForbidden();
    }

    public function test_status_dari_form_diabaikan(): void
    {
        $petani = User::factory()->petani()->create();
        $this->kirim($petani, ['status_persetujuan' => 'disetujui']);

        $this->assertSame(StatusPersetujuan::Menunggu, $petani->refresh()->profilPetani->status_persetujuan);
    }

    /** @param array<string, mixed> $ubahan */
    private function kirim(User $petani, array $ubahan = []): TestResponse
    {
        return $this->actingAs($petani)->post(route('petani.profil'), [
            'no_hp' => '0812 3456 7890',
            'desa' => 'Pakem, Sleman',
            'luas_lahan' => '0,4',
            'tanaman_utama' => 'Cabai',
            'foto_lahan' => UploadedFile::fake()->image('lahan.jpg', 1200, 900),
            'geser' => ['x' => '10', 'y' => '50'],
            'bank' => 'BRI',
            'no_rekening' => '1234 5678 90',
            ...$ubahan,
        ]);
    }
}
