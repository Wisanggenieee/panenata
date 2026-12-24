<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusAkun;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pesanan;
use App\Models\ProfilPetani;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F-13, AB-13, dan AB-14. */
class KelolaDataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_pembeli_dinonaktifkan_lalu_diaktifkan_lagi(): void
    {
        $pembeli = User::factory()->create(['name' => 'Bu Rina']);
        $this->actingAs($this->admin);

        $this->get(route('admin.pembeli', ['cari' => 'rina', 'pilih' => $pembeli]))->assertOk()->assertSee('Bu Rina')->assertSee('Hapus akun');
        $this->post(route('admin.pembeli.nonaktifkan', $pembeli))->assertSessionHas('berhasil');
        $this->assertSame(StatusAkun::Nonaktif, $pembeli->refresh()->status);
        $this->post(route('admin.pembeli.aktifkan', $pembeli));
        $this->assertSame(StatusAkun::Aktif, $pembeli->refresh()->status);
    }

    public function test_akun_yang_punya_transaksi_tidak_bisa_dihapus(): void
    {
        $pesanan = Pesanan::factory()->create();
        $this->actingAs($this->admin);

        $this->delete(route('admin.pembeli.hapus', $pesanan->pembeli))->assertSessionHas('gagal');
        $this->delete(route('admin.petani.hapus', $pesanan->panen->petani))->assertSessionHas('gagal');

        // Panen yang sudah dihapus tetap dihitung sebagai riwayat.
        $panen = Panen::factory()->create();
        $panen->delete();
        $this->delete(route('admin.petani.hapus', $panen->petani))->assertSessionHas('gagal');

        $this->assertSame(0, User::onlyTrashed()->count());
    }

    public function test_akun_terhapus_bisa_dikembalikan_sebelum_30_hari(): void
    {
        $pembeli = User::factory()->create();
        $this->actingAs($this->admin)->delete(route('admin.pembeli.hapus', $pembeli))->assertSessionHas('berhasil');
        $this->assertSoftDeleted($pembeli);

        $this->travel(29)->days();
        $this->get(route('admin.pembeli', ['pilih' => $pembeli->id]))->assertOk()->assertSee('Hilang permanen dalam 1 hari');
        $this->post(route('admin.pembeli.kembalikan', $pembeli->id))->assertSessionHas('berhasil');
        $this->assertNotSoftDeleted($pembeli);
    }

    public function test_setelah_30_hari_hilang_permanen_tapi_riwayat_pesanan_aman(): void
    {
        $petani = User::factory()->petani()->has(ProfilPetani::factory())->create();
        $petani->delete();
        $kosong = Panen::factory()->create();
        $kosong->delete();
        $pernahDipesan = Pesanan::factory()->create(['status' => StatusPesanan::Batal])->panen;
        $pernahDipesan->delete();

        $this->travel(30)->days();
        $this->actingAs($this->admin)->post(route('admin.petani.kembalikan', $petani->id))->assertNotFound();
        $this->artisan('model:prune')->assertSuccessful();

        $this->assertModelMissing($petani);
        $this->assertModelMissing($kosong);
        $this->assertSoftDeleted($pernahDipesan);
    }

    public function test_panen_disembunyikan_lalu_ditampilkan(): void
    {
        $panen = Panen::factory()->create();
        $this->actingAs($this->admin);

        $this->post(route('admin.panen.tampilkan', $panen), ['tampil' => 0]);
        $this->get(route('admin.panen', ['pilih' => $panen]))->assertOk()->assertSee('Disembunyikan');
        $this->get(route('panen.detail', $panen))->assertNotFound();

        $this->post(route('admin.panen.tampilkan', $panen), ['tampil' => 1]);
        $this->get(route('panen.detail', $panen))->assertOk();
    }

    public function test_panen_belum_dipesan_dihapus_lalu_dikembalikan(): void
    {
        $panen = Panen::factory()->create();
        $dipesan = Pesanan::factory()->create()->panen;
        $this->actingAs($this->admin);

        $this->delete(route('admin.panen.hapus', $dipesan))->assertSessionHas('gagal');
        $this->assertNotSoftDeleted($dipesan);

        $this->delete(route('admin.panen.hapus', $panen))->assertSessionHas('berhasil');
        $this->assertSoftDeleted($panen);
        $this->get(route('admin.panen', ['pilih' => $panen->id]))->assertOk()->assertSee('Kembalikan panen');
        $this->post(route('admin.panen.kembalikan', $panen->id))->assertSessionHas('berhasil');
        $this->assertNotSoftDeleted($panen);
    }

    public function test_selain_admin_ditolak_dan_akun_admin_tidak_bisa_diubah(): void
    {
        $korban = User::factory()->create();
        $panen = Panen::factory()->create();

        foreach ([User::factory()->create(), $panen->petani] as $bukanAdmin) {
            $this->actingAs($bukanAdmin);
            $this->get(route('admin.pembeli'))->assertForbidden();
            $this->post(route('admin.pembeli.nonaktifkan', $korban))->assertForbidden();
            $this->delete(route('admin.pembeli.hapus', $korban))->assertForbidden();
            $this->delete(route('admin.panen.hapus', $panen))->assertForbidden();
            $this->post(route('admin.panen.tampilkan', $panen))->assertForbidden();
        }

        $this->actingAs($this->admin)->delete(route('admin.pembeli.hapus', $this->admin))->assertNotFound();
        $this->delete(route('admin.petani.hapus', $korban))->assertNotFound();
        $this->assertNotSoftDeleted($korban);
    }
}
