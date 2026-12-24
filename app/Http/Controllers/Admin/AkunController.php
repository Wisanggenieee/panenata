<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Tombol kelola akun yang sama untuk petani dan pembeli. Akun admin tidak bisa diubah dari sini. */
class AkunController extends Controller
{
    public function nonaktifkan(Request $request, User $akun): RedirectResponse
    {
        return $this->ubahStatus($request, $akun, StatusAkun::Nonaktif, "$akun->name sudah dinonaktifkan.");
    }

    public function aktifkan(Request $request, User $akun): RedirectResponse
    {
        return $this->ubahStatus($request, $akun, StatusAkun::Aktif, "$akun->name aktif lagi.");
    }

    public function hapus(Request $request, User $akun): RedirectResponse
    {
        $this->pastikanCocok($request, $akun);

        $terhapus = DB::transaction(function () use ($akun) {
            $akun = User::lockForUpdate()->findOrFail($akun->id);

            // AB-14: akun yang punya transaksi hanya bisa dinonaktifkan.
            return $akun->punyaTransaksi() ? false : $akun->delete();
        });

        return $this->kembali($akun)->with(...$terhapus
            ? ['berhasil', "Akun $akun->name dihapus. Masih bisa dikembalikan dalam ".User::hariSimpan().' hari.']
            : ['gagal', "$akun->name punya transaksi, jadi hanya bisa dinonaktifkan."]);
    }

    public function kembalikan(Request $request, int $akun): RedirectResponse
    {
        $akun = User::terhapus()->findOrFail($akun);
        $this->pastikanCocok($request, $akun);
        $akun->restore();

        return $this->kembali($akun)->with('berhasil', "Akun $akun->name dikembalikan.");
    }

    private function ubahStatus(Request $request, User $akun, StatusAkun $status, string $pesan): RedirectResponse
    {
        $this->pastikanCocok($request, $akun);
        $akun->status = $status;
        $akun->save();

        return $this->kembali($akun)->with('berhasil', $pesan);
    }

    /** Alamat petani hanya untuk akun petani, dan alamat pembeli hanya untuk akun pembeli. */
    private function pastikanCocok(Request $request, User $akun): void
    {
        abort_unless($request->routeIs("admin.{$akun->peran->value}.*"), 404);
    }

    private function kembali(User $akun): RedirectResponse
    {
        return redirect()->route("admin.{$akun->peran->value}", ['pilih' => $akun->id]);
    }
}
