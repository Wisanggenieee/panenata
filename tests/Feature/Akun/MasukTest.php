<?php

namespace Tests\Feature\Akun;

use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasukTest extends TestCase
{
    use RefreshDatabase;

    public function test_alamat_masuk_membuka_popup_masuk(): void
    {
        $this->get('/masuk')->assertOk()->assertSeeInOrder(['id="popup-masuk"', 'data-langsung-buka', 'Masuk ke Panenata'], false);
        $this->get('/')->assertOk()->assertSee('id="popup-masuk"', false)->assertDontSee('data-langsung-buka', false);
    }

    public function test_tiap_peran_masuk_ke_dashboardnya(): void
    {
        $tujuan = ['pembeli.pesanan' => User::factory(), 'petani.ringkasan' => User::factory()->petani(), 'admin.ringkasan' => User::factory()->admin()];

        foreach ($tujuan as $rute => $factory) {
            $user = $factory->create();

            $this->masuk($user->email)->assertRedirectToRoute($rute);
            $this->assertAuthenticatedAs($user);
            $this->get('/masuk')->assertRedirectToRoute($rute);

            $this->post('/keluar')->assertRedirect('/');
            $this->assertGuest();
        }
    }

    public function test_sesi_diperbarui_setelah_masuk(): void
    {
        $user = User::factory()->create();
        $this->get('/masuk');
        $sesiLama = session()->getId();

        $this->masuk($user->email);

        $this->assertNotSame($sesiLama, session()->getId());
    }

    public function test_pesan_gagal_sama_untuk_email_salah_dan_password_salah(): void
    {
        $user = User::factory()->create();
        $pesan = ['email' => 'Email atau password salah.'];

        $this->masuk($user->email, 'keliru-123')->assertRedirectToRoute('masuk')->assertSessionHasErrors($pesan, errorBag: 'masuk');
        $this->masuk('tidak@ada.test')->assertRedirectToRoute('masuk')->assertSessionHasErrors($pesan, errorBag: 'masuk');
        $this->assertGuest();
    }

    public function test_percobaan_keenam_dalam_satu_menit_ditolak(): void
    {
        $user = User::factory()->create(['email' => 'rina@contoh.test']);

        // Variasi huruf tidak menambah jatah percobaan.
        foreach (['rina@contoh.test', 'RINA@contoh.test', 'rína@contoh.test', 'Rina@Contoh.test', 'riná@contoh.test'] as $email) {
            $this->masuk($email, 'keliru-123')->assertRedirectToRoute('masuk');
        }

        // Password benar pun ditolak selama jatahnya habis.
        $this->masuk($user->email)->assertTooManyRequests();
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->masuk($user->email)->assertRedirectToRoute('pembeli.pesanan');
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        $user = User::factory()->nonaktif()->create();

        $this->masuk($user->email)->assertSessionHasErrors(['email' => 'Akun ini dinonaktifkan. Hubungi admin.'], errorBag: 'masuk');
        $this->assertGuest();

        // Status akun tidak dibocorkan ke orang yang tidak tahu passwordnya.
        $this->masuk($user->email, 'keliru-123')->assertSessionHasErrors(['email' => 'Email atau password salah.'], errorBag: 'masuk');
    }

    public function test_akun_yang_dinonaktifkan_saat_masuk_langsung_dikeluarkan(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/pembeli/pesanan')->assertOk();

        $user->status = StatusAkun::Nonaktif;
        $user->save();

        $this->get('/pembeli/pesanan')->assertRedirectToRoute('masuk')->assertSessionHasErrors('email', errorBag: 'masuk');
        $this->assertGuest();
    }

    public function test_isian_yang_bentuknya_salah_tidak_membuat_web_rusak(): void
    {
        $this->post('/masuk', ['email' => ['a'], 'password' => ['b']])->assertSessionHasErrors(['email', 'password'], errorBag: 'masuk');
    }

    private function masuk(string $email, string $password = 'password')
    {
        return $this->post('/masuk', ['email' => $email, 'password' => $password]);
    }
}
