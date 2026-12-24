<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusAkun;
use App\Enums\StatusPersetujuan;
use App\Models\ProfilPetani;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersetujuanPetaniTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ProfilPetani $profil;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->profil = ProfilPetani::factory()->create();
        $this->profil->forceFill(['status_persetujuan' => StatusPersetujuan::Menunggu])->save();
        $this->profil->refresh();
    }

    public function test_admin_menyetujui_petani(): void
    {
        $this->putuskan('setujui')->assertSessionHas('berhasil');

        $this->assertTrue($this->profil->user->fresh()->bolehBukaPanen());
    }

    public function test_menolak_tanpa_alasan_tidak_bisa(): void
    {
        $this->putuskan('tolak', ['alasan_ditolak' => '  '])->assertSessionHasErrors('alasan_ditolak');
        $this->assertSame(StatusPersetujuan::Menunggu, $this->profil->refresh()->status_persetujuan);
    }

    public function test_alasan_penolakan_terlihat_oleh_petani(): void
    {
        $this->putuskan('tolak', ['alasan_ditolak' => 'Foto lahannya buram.'])->assertSessionHasNoErrors();

        $this->assertSame(StatusPersetujuan::Ditolak, $this->profil->refresh()->status_persetujuan);
        $this->actingAs($this->profil->user)->get(route('petani.profil'))->assertSee('Foto lahannya buram.');
    }

    public function test_data_yang_berubah_setelah_dibuka_admin_tidak_langsung_disetujui(): void
    {
        $versi = $this->profil->versi();
        $this->profil->update(['no_rekening' => '5554443332']);

        $this->putuskan('setujui', ['versi' => $versi])->assertSessionHas('gagal');
        $this->assertSame(StatusPersetujuan::Menunggu, $this->profil->refresh()->status_persetujuan);
    }

    public function test_petani_dinonaktifkan_lalu_diaktifkan_lagi(): void
    {
        $petani = $this->profil->user;

        $this->actingAs($this->admin)->post(route('admin.petani.nonaktifkan', $petani));
        $this->assertSame(StatusAkun::Nonaktif, $petani->refresh()->status);
        $this->post(route('admin.petani.aktifkan', $petani));
        $this->assertSame(StatusAkun::Aktif, $petani->refresh()->status);
    }

    public function test_akun_selain_petani_tidak_bisa_diubah_dari_sini(): void
    {
        foreach ([$this->admin, User::factory()->create()] as $bukanPetani) {
            $this->actingAs($this->admin)->post(route('admin.petani.nonaktifkan', $bukanPetani))->assertNotFound();
        }
    }

    public function test_selain_admin_ditolak(): void
    {
        $this->actingAs($this->profil->user)
            ->post(route('admin.petani.setujui', $this->profil->user), ['versi' => $this->profil->versi()])
            ->assertForbidden();
    }

    public function test_daftar_bisa_dicari_dan_tanda_persen_bukan_pencocok_semua(): void
    {
        $this->profil->update(['desa' => 'Cangkringan']);
        $nama = $this->profil->user->name;
        $cari = fn (string $kata) => $this->actingAs($this->admin)->get(route('admin.petani', ['cari' => $kata]))->assertOk();

        $cari('cangkring')->assertSee($nama);
        $cari('%')->assertDontSee($nama);
    }

    /** @param array<string, string> $data */
    private function putuskan(string $aksi, array $data = [])
    {
        return $this->actingAs($this->admin)
            ->post(route("admin.petani.$aksi", $this->profil->user), ['versi' => $this->profil->versi(), ...$data]);
    }
}
