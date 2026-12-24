<?php

namespace Tests\Feature\Seeders;

use App\Enums\JenisPembayaran;
use App\Enums\Peran;
use App\Enums\StatusPanen;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_membuat_akun_tiap_peran_dan_panen_di_semua_status(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('peran', Peran::Admin)->count());
        $this->assertSame(3, User::where('peran', Peran::Petani)->count());
        $this->assertSame(4, User::where('peran', Peran::Pembeli)->count());

        foreach (StatusPanen::cases() as $status) {
            $this->assertTrue(Panen::where('status', $status)->exists(), "Belum ada panen berstatus {$status->value}.");
        }
        foreach (StatusPesanan::cases() as $status) {
            $this->assertTrue(Pesanan::where('status', $status)->exists(), "Belum ada pesanan berstatus {$status->value}.");
        }
    }

    public function test_cabai_sama_dengan_contoh_prd(): void
    {
        $this->seed(DatabaseSeeder::class);

        $cabai = Panen::where('status', StatusPanen::Ditimbang)->sole();
        $dp = Pembayaran::whereBelongsTo($cabai)->where('jenis', JenisPembayaran::Dp)->get();

        $this->assertSame(20000, $cabai->harga);
        $this->assertSame('70.0', $cabai->hasil_kg);
        $this->assertSame(['10.0', '30.0', '80.0'], $cabai->pesanan()->orderBy('jumlah_kg')->pluck('jumlah_kg')->all());
        $this->assertTrue($cabai->pesanan->every(fn ($pesanan) => $pesanan->status === StatusPesanan::DpDiterima));
        $this->assertSame([60000, 180000, 480000], $dp->sortBy('jumlah')->pluck('jumlah')->values()->all());
    }

    public function test_uang_panen_selesai_habis_disalurkan_ke_petani(): void
    {
        $this->seed(DatabaseSeeder::class);

        $selesai = Panen::where('status', StatusPanen::Selesai)->sole();
        $masuk = $selesai->pembayaran()->whereIn('jenis', [JenisPembayaran::Dp, JenisPembayaran::Pelunasan])
            ->where('status', StatusPembayaran::Diterima)->sum('jumlah');
        $keluar = $selesai->pembayaran()->where('jenis', JenisPembayaran::Penyaluran)->sum('jumlah');

        $this->assertGreaterThan(0, $masuk);
        $this->assertEquals($masuk, $keluar);
    }

    /** U-08 dan U-09 harus bisa diperagakan walau kunci Midtrans kosong atau internet mati. */
    public function test_sepuluh_menit_kemudian_ada_yang_batal_dan_hangus(): void
    {
        Http::preventStrayRequests();
        $this->seed(DatabaseSeeder::class);
        $jumlah = fn (StatusPesanan $status) => Pesanan::where('status', $status)->count();
        [$batal, $hangus] = [$jumlah(StatusPesanan::Batal), $jumlah(StatusPesanan::Hangus)];

        $this->artisan('panenata:batas-waktu')->assertSuccessful();
        $this->assertSame([$batal, $hangus], [$jumlah(StatusPesanan::Batal), $jumlah(StatusPesanan::Hangus)]);

        $this->travel(11)->minutes();
        $this->artisan('panenata:batas-waktu')->assertSuccessful();
        $this->assertSame([$batal + 1, $hangus + 1], [$jumlah(StatusPesanan::Batal), $jumlah(StatusPesanan::Hangus)]);
    }

    public function test_foto_yang_dipakai_panen_benar_benar_ada(): void
    {
        $this->seed(DatabaseSeeder::class);

        Panen::all()->flatMap(fn (Panen $panen) => [...$panen->foto, $panen->foto_timbangan])->filter()
            ->each(fn (string $foto) => Storage::disk('public')->assertExists($foto));
    }

    public function test_menolak_jalan_di_web_sungguhan(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        try {
            $this->app->make(DatabaseSeeder::class)->run();
            $this->fail('Data contoh seharusnya ditolak.');
        } catch (RuntimeException) {
            $this->assertDatabaseEmpty('users');
        }
    }

    public function test_perintah_demo_menolak_web_sungguhan_dan_bertanya_dulu(): void
    {
        $user = User::factory()->create();

        $this->artisan('demo:ulang')->expectsConfirmation('Semua isi database akan dihapus dan diganti data demo. Lanjut?', 'no')->assertSuccessful();
        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('demo:ulang', ['--ya' => true])->assertFailed();

        $this->assertModelExists($user);
    }
}
