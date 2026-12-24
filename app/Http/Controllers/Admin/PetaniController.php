<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KelompokPetani;
use App\Enums\Peran;
use App\Enums\StatusAkun;
use App\Enums\StatusPersetujuan;
use App\Enums\StatusPesanan;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PetaniController extends Controller
{
    public function index(Request $request): View
    {
        $dipilih = User::where('peran', Peran::Petani)
            ->with('profilPetani')
            ->withCount(['pesananMasuk as pesanan_jalan' => fn ($query) => $query->whereIn('pesanan.status', StatusPesanan::berjalan())])
            ->find($request->integer('pilih'));

        $kelompok = $request->enum('kelompok', KelompokPetani::class)
            ?? ($dipilih ? KelompokPetani::dari($dipilih) : KelompokPetani::Menunggu);
        $cari = $request->string('cari')->trim()->limit(100, '')->toString();

        $daftar = User::query()
            ->tap(fn ($query) => $kelompok->saring($query))
            ->cariPetani($cari)
            ->with('profilPetani')
            ->latest()->latest('id')
            ->paginate(20)->withQueryString();

        return view('admin.petani', [
            'kelompok' => $kelompok,
            'cari' => $cari,
            'daftar' => $daftar,
            'dipilih' => $dipilih,
            'jumlah' => collect(KelompokPetani::cases())
                ->mapWithKeys(fn (KelompokPetani $k) => [$k->value => User::query()->tap(fn ($query) => $k->saring($query))->count()]),
        ]);
    }

    public function setujui(Request $request, User $petani): RedirectResponse
    {
        return $this->putuskan($request, $petani, StatusPersetujuan::Disetujui, null, "$petani->name sekarang aktif dan bisa membuka panen.");
    }

    public function tolak(Request $request, User $petani): RedirectResponse
    {
        $data = $request->validate(['alasan_ditolak' => ['required', 'string', 'max:500']]);

        return $this->putuskan($request, $petani, StatusPersetujuan::Ditolak, $data['alasan_ditolak'], "Pendaftaran $petani->name ditolak.");
    }

    public function nonaktifkan(User $petani): RedirectResponse
    {
        return $this->ubahAkun($petani, StatusAkun::Nonaktif, "$petani->name sudah dinonaktifkan.");
    }

    public function aktifkan(User $petani): RedirectResponse
    {
        return $this->ubahAkun($petani, StatusAkun::Aktif, "$petani->name aktif lagi.");
    }

    private function putuskan(Request $request, User $petani, StatusPersetujuan $status, ?string $alasan, string $pesan): RedirectResponse
    {
        $this->pastikanPetani($petani);

        $berhasil = DB::transaction(function () use ($request, $petani, $status, $alasan) {
            $profil = $petani->profilPetani()->lockForUpdate()->firstOrFail();
            Gate::authorize('periksa', $profil);

            // Kalau petani mengubah datanya setelah halaman ini dibuka, admin harus melihat yang baru dulu.
            if ($request->input('versi') !== $profil->versi()) {
                return false;
            }

            $profil->status_persetujuan = $status;
            $profil->alasan_ditolak = $alasan;

            return $profil->save();
        });

        $tujuan = redirect()->route('admin.petani', ['pilih' => $petani->id]);

        return $berhasil ? $tujuan->with('berhasil', $pesan) : $tujuan->with('gagal', 'Data petani ini baru saja berubah. Periksa lagi sebelum memutuskan.');
    }

    private function ubahAkun(User $petani, StatusAkun $status, string $pesan): RedirectResponse
    {
        $this->pastikanPetani($petani);
        $petani->status = $status;
        $petani->save();

        return redirect()->route('admin.petani', ['pilih' => $petani->id])->with('berhasil', $pesan);
    }

    private function pastikanPetani(User $petani): void
    {
        abort_unless($petani->peran === Peran::Petani, 404);
    }
}
