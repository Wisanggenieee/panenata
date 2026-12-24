<?php

namespace Tests\Feature;

use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pesanan;
use App\Models\ProfilPetani;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CariPanenTest extends TestCase
{
    use RefreshDatabase;

    public function test_mencari_dari_nama_panen_petani_dan_desa(): void
    {
        $wati = User::factory()->petani()->create(['name' => 'Bu Wati']);
        $wati->profilPetani()->save(ProfilPetani::factory()->make(['desa' => 'Trawas, Mojokerto', 'user_id' => $wati->id]));
        Panen::factory()->for($wati, 'petani')->create(['nama' => 'Tomat']);
        Panen::factory()->create(['nama' => 'Jagung']);

        foreach (['tomat', 'wati', 'trawas'] as $kata) {
            $this->assertSame(['Tomat'], $this->hasil(['cari' => $kata]));
        }

        // Tanda persen dicari sebagai huruf biasa, bukan sebagai "semua".
        $this->assertSame([], $this->hasil(['cari' => '%']));
    }

    public function test_urutan_dan_saringan(): void
    {
        $this->panen('A', harga: 9000, hari: 3, dipesan: 120);
        $this->panen('B', harga: 7000, hari: 5, dipesan: 100);
        $this->panen('C', harga: 8000, hari: 9, dipesan: 0);

        $this->assertSame(['A', 'B', 'C'], $this->hasil([]));
        $this->assertSame(['B', 'C', 'A'], $this->hasil(['urut' => 'termurah']));
        $this->assertSame(['C', 'B', 'A'], $this->hasil(['urut' => 'longgar']));
        // Tepat 100 dari 100 kg belum melebihi perkiraan.
        $this->assertSame(['B', 'C'], $this->hasil(['cukup' => '1']));
        $this->assertSame(['A', 'B', 'C'], $this->hasil(['urut' => 'ngawur']));
    }

    public function test_panen_yang_tidak_bisa_dipesan_tidak_muncul(): void
    {
        $this->panen('Tersembunyi', harga: 1000, hari: 3)->forceFill(['tampil' => false])->save();
        $this->panen('Hari ini', harga: 1000, hari: 0);
        $this->panen('Terhapus', harga: 1000, hari: 3)->delete();

        $this->assertSame([], $this->hasil([]));
        $this->get(route('panen.cari'))->assertSee('0 panen dibuka');
    }

    /**
     * @param  array<string, string>  $saringan
     * @return list<string>
     */
    private function hasil(array $saringan): array
    {
        return $this->get(route('panen.cari', $saringan))->assertOk()->viewData('daftar')->pluck('nama')->all();
    }

    private function panen(string $nama, int $harga, int $hari, float $dipesan = 0): Panen
    {
        $panen = Panen::factory()->create(['nama' => $nama, 'harga' => $harga, 'perkiraan_kg' => 100, 'tanggal_panen' => today()->addDays($hari)]);

        if ($dipesan) {
            Pesanan::factory()->for($panen)->create(['jumlah_kg' => $dipesan, 'status' => StatusPesanan::DpDiterima]);
            // Pesanan batal tidak ikut dihitung.
            Pesanan::factory()->for($panen)->create(['jumlah_kg' => 50, 'status' => StatusPesanan::Batal]);
        }

        return $panen;
    }
}
