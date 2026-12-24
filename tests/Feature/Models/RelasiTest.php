<?php

namespace Tests\Feature\Models;

use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\ProfilPetani;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_panen_mengembalikan_semua_pesanannya_saja(): void
    {
        $panen = Panen::factory()->create();
        $pesanan = Pesanan::factory()->count(3)->for($panen)->create();
        Pesanan::factory()->create();

        $this->assertEqualsCanonicalizing($pesanan->modelKeys(), $panen->pesanan->modelKeys());
    }

    public function test_pesanan_mengembalikan_pembayarannya_saja(): void
    {
        $pesanan = Pesanan::factory()->create();
        $pembayaran = Pembayaran::factory()->count(2)->for($pesanan)->create();
        Pembayaran::factory()->create();

        $this->assertEqualsCanonicalizing($pembayaran->modelKeys(), $pesanan->pembayaran->modelKeys());
    }

    public function test_panen_mengenali_petani_dan_pesanan_mengenali_pembelinya(): void
    {
        $petani = User::factory()->petani()->create();
        $pembeli = User::factory()->create();
        $panen = Panen::factory()->for($petani, 'petani')->create();
        $pesanan = Pesanan::factory()->for($panen)->for($pembeli, 'pembeli')->create();

        $this->assertTrue($panen->petani->is($petani));
        $this->assertTrue($petani->panen->first()->is($panen));
        $this->assertTrue($pesanan->pembeli->is($pembeli));
        $this->assertTrue($pembeli->pesanan->first()->is($pesanan));
    }

    public function test_petani_punya_satu_profil(): void
    {
        $profil = ProfilPetani::factory()->create();

        $this->assertTrue($profil->user->profilPetani->is($profil));
    }

    public function test_harga_pesanan_tetap_saat_harga_panen_berubah(): void
    {
        $panen = Panen::factory()->create(['harga' => 20000]);
        $pesanan = Pesanan::factory()->for($panen)->create();

        $panen->forceFill(['harga' => 25000])->save();

        $this->assertSame(20000, $pesanan->fresh()->harga);
    }

    public function test_panen_yang_dihapus_masih_bisa_dikembalikan(): void
    {
        $panen = Panen::factory()->create();

        $panen->delete();
        $this->assertSoftDeleted($panen);

        $panen->restore();
        $this->assertNotSoftDeleted($panen);
    }

    public function test_panen_yang_punya_pesanan_tidak_bisa_dihapus_permanen(): void
    {
        $pesanan = Pesanan::factory()->create();

        $this->expectException(QueryException::class);

        $pesanan->panen->forceDelete();
    }
}
