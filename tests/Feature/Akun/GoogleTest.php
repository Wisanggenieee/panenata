<?php

namespace Tests\Feature\Akun;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as AkunGoogle;
use Tests\TestCase;

class GoogleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'contoh', 'services.google.client_secret' => 'contoh']);
    }

    public function test_tombol_hilang_kalau_kunci_google_belum_diisi(): void
    {
        $this->get('/masuk')->assertSee('Masuk dengan Google');
        config(['services.google.client_id' => null]);
        $this->get('/masuk')->assertDontSee('Masuk dengan Google');
        $this->get(route('google'))->assertNotFound();
    }

    public function test_akun_baru_menjadi_pembeli(): void
    {
        $this->pulangDariGoogle('baru@contoh.test')->assertRedirectToRoute('pembeli.pesanan');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['g-1', Peran::Pembeli, 'baru@contoh.test'], [$user->google_id, $user->peran, $user->email]);
    }

    public function test_email_sama_masuk_ke_akun_yang_sudah_ada(): void
    {
        $petani = User::factory()->petani()->create(['email' => 'wati@contoh.test']);

        $this->pulangDariGoogle('wati@contoh.test')->assertRedirectToRoute('petani.ringkasan');
        $this->assertAuthenticatedAs($petani);
        $this->assertSame('g-1', $petani->refresh()->google_id);
        $this->assertSame(1, User::count());
    }

    public function test_email_yang_belum_terverifikasi_di_google_ditolak(): void
    {
        $user = User::factory()->create(['email' => 'rina@contoh.test']);

        $this->pulangDariGoogle('rina@contoh.test', terverifikasi: false)->assertRedirect(route('masuk'))->assertSessionHasErrors('email', errorBag: 'masuk');
        $this->assertGuest();
        $this->assertNull($user->refresh()->google_id);
    }

    public function test_akun_google_kedua_tidak_bisa_mengambil_alih(): void
    {
        $user = User::factory()->create(['email' => 'rina@contoh.test']);
        $user->forceFill(['google_id' => 'g-lama'])->save();

        $this->pulangDariGoogle('rina@contoh.test')->assertSessionHasErrors('email', errorBag: 'masuk');
        $this->assertGuest();
        $this->assertSame('g-lama', $user->refresh()->google_id);
    }

    public function test_akun_nonaktif_dan_terhapus_tetap_ditolak(): void
    {
        User::factory()->nonaktif()->create(['email' => 'mati@contoh.test']);
        User::factory()->create(['email' => 'hapus@contoh.test'])->delete();

        foreach (['mati@contoh.test', 'hapus@contoh.test'] as $email) {
            $this->pulangDariGoogle($email)->assertSessionHasErrors('email', errorBag: 'masuk');
            $this->assertGuest();
        }
    }

    public function test_batal_di_halaman_google_kembali_ke_masuk(): void
    {
        $this->get(route('google.kembali', ['error' => 'access_denied']))->assertRedirect(route('masuk'))->assertSessionHasErrors('email', errorBag: 'masuk');
    }

    private function pulangDariGoogle(string $email, bool $terverifikasi = true): TestResponse
    {
        Socialite::fake('google', (new AkunGoogle)->setRaw(['email_verified' => $terverifikasi])->map(['id' => 'g-1', 'name' => 'Orang Google', 'email' => $email]));

        return $this->get(route('google.kembali'));
    }
}
