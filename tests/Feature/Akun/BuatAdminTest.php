<?php

namespace Tests\Feature\Akun;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuatAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_perintah_membuat_akun_admin(): void
    {
        $this->jalankan('Pengelola', 'pengelola@contoh.test', 'rahasia-123')->assertSuccessful();

        $this->assertSame(Peran::Admin, User::sole()->peran);
        $this->post('/masuk', ['email' => 'pengelola@contoh.test', 'password' => 'rahasia-123'])->assertRedirectToRoute('admin.ringkasan');
    }

    public function test_isian_yang_salah_tidak_membuat_akun(): void
    {
        $this->jalankan('Pengelola', 'bukan-email', 'pendek')
            ->expectsOutputToContain('Password minimal 8 karakter.')
            ->assertFailed();

        $this->assertDatabaseEmpty('users');
    }

    private function jalankan(string $nama, string $email, string $password)
    {
        return $this->artisan('admin:buat')
            ->expectsQuestion('Nama lengkap', $nama)
            ->expectsQuestion('Email', $email)
            ->expectsQuestion('Password (tidak terlihat saat diketik)', $password);
    }
}
