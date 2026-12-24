<?php

namespace Tests\Feature\Akun;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LupaPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_pesannya_sama_untuk_email_terdaftar_dan_tidak(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/lupa-password', ['email' => $user->email])->assertRedirect(route('password.lupa'));
        $terdaftar = session('terkirim');
        $this->post('/lupa-password', ['email' => 'tidak-ada@contoh.test'])->assertRedirect(route('password.lupa'));

        $this->assertNotEmpty($terdaftar);
        $this->assertSame($terdaftar, session('terkirim'));
        Notification::assertSentTimes(ResetPassword::class, 1);
        $this->get('/lupa-password')->assertOk()->assertSee($terdaftar);
    }

    public function test_password_diganti_lewat_tautan_di_email_dan_tautannya_sekali_pakai(): void
    {
        $user = User::factory()->create();
        $token = $this->mintaTautan($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()->assertSee('Buat password baru');
        $isian = ['token' => $token, 'email' => $user->email, 'password' => 'rahasia-baru'];
        $this->post('/password-baru', $isian)->assertRedirect(route('masuk'));
        $this->assertTrue(Hash::check('rahasia-baru', $user->refresh()->password));

        $this->post('/password-baru', [...$isian, 'password' => 'rahasia-lain'])->assertSessionHasErrors('token');
        $this->assertTrue(Hash::check('rahasia-baru', $user->refresh()->password));
    }

    public function test_tautan_lewat_1_jam_dan_milik_orang_lain_ditolak(): void
    {
        [$user, $lain] = User::factory(2)->create();
        $token = $this->mintaTautan($user);

        $this->post('/password-baru', ['token' => $token, 'email' => $lain->email, 'password' => 'rahasia-baru'])->assertSessionHasErrors('token');
        $this->travel(61)->minutes();
        $this->post('/password-baru', ['token' => $token, 'email' => $user->email, 'password' => 'rahasia-baru'])->assertSessionHasErrors('token');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
        $this->assertTrue(Hash::check('password', $lain->refresh()->password));
    }

    public function test_isi_email_berbahasa_indonesia(): void
    {
        $email = (string) (new ResetPassword('kode'))->toMail(User::factory()->create(['name' => 'Bu Rina']))->render();

        $this->assertStringContainsString('Halo Bu Rina', $email);
        $this->assertStringContainsString('Kalau tombol', $email);
    }

    private function mintaTautan(User $user): string
    {
        Notification::fake();
        $this->post('/lupa-password', ['email' => $user->email]);
        $token = '';
        Notification::assertSentTo($user, function (ResetPassword $kiriman) use (&$token) {
            $token = $kiriman->token;

            return true;
        });

        return $token;
    }
}
