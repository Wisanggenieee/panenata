<?php

namespace Tests\Feature\Akun;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** U-12: tiap dashboard hanya terbuka untuk perannya sendiri. */
class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    private const DASHBOARD = ['pembeli' => '/pembeli/pesanan', 'petani' => '/petani', 'admin' => '/admin'];

    /** @return iterable<string, array{Peran, string, int}> */
    public static function semuaPasangan(): iterable
    {
        foreach (Peran::cases() as $peran) {
            foreach (self::DASHBOARD as $pemilik => $alamat) {
                yield "{$peran->value} membuka $alamat" => [$peran, $alamat, $peran->value === $pemilik ? 200 : 403];
            }
        }
    }

    #[DataProvider('semuaPasangan')]
    public function test_dashboard_hanya_untuk_perannya(Peran $peran, string $alamat, int $hasil): void
    {
        $user = User::factory()->create(['peran' => $peran]);

        $this->actingAs($user)->get($alamat)->assertStatus($hasil);
    }

    public function test_tamu_diminta_masuk_lalu_dikembalikan_ke_halaman_tujuan(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (self::DASHBOARD as $alamat) {
            $this->get($alamat)->assertRedirectToRoute('masuk');
        }

        $this->post('/masuk', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin');
    }
}
