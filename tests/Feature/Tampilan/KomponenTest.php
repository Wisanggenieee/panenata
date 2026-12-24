<?php

namespace Tests\Feature\Tampilan;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class KomponenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    #[TestWith(['production'])]
    #[TestWith(['testing'])]
    public function test_halaman_komponen_tidak_ada_di_luar_lokal(string $lingkungan): void
    {
        $this->app->detectEnvironment(fn () => $lingkungan);

        $this->get('/komponen')->assertNotFound();
        $this->get('/komponen/dashboard/admin')->assertNotFound();
        // 500 menjadi 404, bukti alamatnya benar-benar tertutup.
        $this->get('/komponen/galat/500')->assertNotFound();
    }

    public function test_halaman_komponen_terbuka_di_lokal(): void
    {
        $this->pakaiLokal();

        $this->get('/komponen')->assertOk()
            ->assertSeeText('Rp20.000')
            ->assertSee('Akan dibagi adil')
            ->assertSee('Harga harus lebih dari Rp0.');
    }

    #[TestWith(['pembeli', 'Pesanan Saya', 'Pembagian Kuota'])]
    #[TestWith(['petani', 'Panen Saya', 'Pesanan Saya'])]
    #[TestWith(['admin', 'Pembagian Kuota', 'Panen Saya'])]
    public function test_menu_dashboard_mengikuti_peran(string $peran, string $terlihat, string $tidakTerlihat): void
    {
        $this->pakaiLokal();

        $this->get("/komponen/dashboard/$peran")->assertOk()->assertSee($terlihat)->assertDontSee($tidakTerlihat);
    }

    #[TestWith([403, 'Halaman ini bukan untuk akunmu'])]
    #[TestWith([404, 'Halaman tidak ditemukan'])]
    #[TestWith([419, 'Halaman ini terlalu lama dibuka'])]
    #[TestWith([429, 'Terlalu banyak percobaan'])]
    #[TestWith([500, 'Ada yang rusak di web ini'])]
    public function test_halaman_galat_berbahasa_indonesia(int $kode, string $judul): void
    {
        $this->pakaiLokal();

        $this->get("/komponen/galat/$kode")->assertStatus($kode)->assertSee($judul);
    }

    private function pakaiLokal(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
    }
}
