<?php

namespace Tests\Feature;

use App\Enums\StatusAkun;
use App\Enums\StatusPanen;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_tetap_terbuka_saat_tidak_ada_panen(): void
    {
        $this->get('/')->assertOk()->assertSee('Belum ada panen yang dibuka');
    }

    public function test_panen_dibuka_tampil_dengan_jumlah_yang_dipesan(): void
    {
        $panen = Panen::factory()->create(['nama' => 'Cabai Rawit', 'perkiraan_kg' => 100]);
        Pesanan::factory()->for($panen)->create(['jumlah_kg' => 30, 'status' => StatusPesanan::DpDiterima]);
        Pesanan::factory()->for($panen)->create(['jumlah_kg' => 50, 'status' => StatusPesanan::Batal]);

        $this->get('/')->assertSee('Cabai Rawit')->assertSee($panen->petani->name)->assertSee("30 dari 100\u{00A0}kg");
    }

    public function test_panen_yang_tidak_boleh_dipesan_tidak_tampil(): void
    {
        Panen::factory()->create(['nama' => 'Disembunyikan'])->forceFill(['tampil' => false])->save();
        Panen::factory()->create(['nama' => 'Dibatalkan'])->forceFill(['status' => StatusPanen::Dibatalkan])->save();
        Panen::factory()->create(['nama' => 'Sudah harinya', 'tanggal_panen' => today()]);
        Panen::factory()->create(['nama' => 'Dihapus'])->delete();
        $nonaktif = User::factory()->petani()->create();
        Panen::factory()->for($nonaktif, 'petani')->create(['nama' => 'Petani nonaktif']);
        $nonaktif->forceFill(['status' => StatusAkun::Nonaktif])->save();

        $this->get('/')->assertOk()
            ->assertDontSeeText(['Disembunyikan', 'Dibatalkan', 'Sudah harinya', 'Dihapus', 'Petani nonaktif'])
            ->assertSee('Belum ada panen yang dibuka');
    }

    public function test_jumlah_query_tetap_walau_panennya_bertambah(): void
    {
        Panen::factory()->create();
        $sedikit = $this->hitungQuery();
        Panen::factory()->count(6)->create();

        $this->assertSame($sedikit, $this->hitungQuery());
    }

    private function hitungQuery(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/')->assertOk();

        return count(DB::getQueryLog());
    }
}
