<?php

namespace Tests\Feature\Akun;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DaftarTest extends TestCase
{
    use RefreshDatabase;

    private const ISIAN = ['name' => 'Bu Rina', 'email' => 'rina@contoh.test', 'password' => 'rahasia-123'];

    public function test_alamat_daftar_membuka_popup_daftar(): void
    {
        $this->get('/daftar')->assertOk()->assertSeeInOrder(['id="popup-daftar"', 'data-langsung-buka', 'Buat akun'], false);
    }

    public function test_daftar_tanpa_centang_menjadi_pembeli_dan_langsung_masuk(): void
    {
        $this->post('/daftar', self::ISIAN)->assertRedirectToRoute('pembeli.pesanan');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(Peran::Pembeli, $user->peran);
        $this->assertTrue(Hash::check('rahasia-123', $user->password));
    }

    public function test_daftar_dengan_centang_menjadi_petani(): void
    {
        $this->post('/daftar', [...self::ISIAN, 'peran' => 'petani'])->assertRedirectToRoute('petani.ringkasan');

        $this->assertSame(Peran::Petani, User::sole()->peran);
    }

    #[TestWith(['admin'])]
    #[TestWith(['raja'])]
    #[TestWith([['admin']])]
    public function test_peran_selain_pembeli_dan_petani_ditolak(mixed $peran): void
    {
        $this->post('/daftar', [...self::ISIAN, 'peran' => $peran])->assertSessionHasErrors('peran', errorBag: 'daftar');

        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
    }

    public function test_status_dari_form_diabaikan(): void
    {
        $this->post('/daftar', [...self::ISIAN, 'status' => 'nonaktif']);

        $this->assertDatabaseHas('users', ['email' => 'rina@contoh.test', 'status' => 'aktif']);
    }

    public function test_email_yang_sudah_dipakai_ditolak_dengan_pesan_indonesia(): void
    {
        User::factory()->create(['email' => 'rina@contoh.test']);

        $this->followingRedirects()->post('/daftar', self::ISIAN)
            ->assertSee('Email sudah dipakai.')
            ->assertSee('data-langsung-buka', false);

        $this->assertDatabaseCount('users', 1);
    }

    #[TestWith(['name', '', 'Nama lengkap wajib diisi.'])]
    #[TestWith(['email', 'bukan-email', 'Email harus berupa alamat email yang benar.'])]
    #[TestWith(['password', 'pendek', 'Password minimal 8 karakter.'])]
    public function test_isian_yang_salah_ditolak(string $kolom, string $nilai, string $pesan): void
    {
        $this->post('/daftar', [...self::ISIAN, $kolom => $nilai])
            ->assertRedirectToRoute('daftar')
            ->assertSessionHasErrors([$kolom => $pesan], errorBag: 'daftar');

        $this->assertDatabaseEmpty('users');
    }
}
