<?php

namespace App\Policies;

use App\Enums\StatusPanen;
use App\Enums\StatusPesanan;
use App\Models\Panen;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Tidak ada pengecualian untuk admin: harga hanya milik petaninya (AB-01). */
class PanenPolicy
{
    /** Panen yang disembunyikan admin atau milik petani nonaktif dianggap tidak ada. */
    public function view(?User $user, Panen $panen): Response
    {
        return $panen->tampil && $panen->petani->aktif() ? Response::allow() : Response::denyAsNotFound();
    }

    /** U-13: petani yang belum disetujui tidak bisa membuka panen. */
    public function create(User $user): bool
    {
        return $user->bolehBukaPanen();
    }

    public function update(User $user, Panen $panen): Response
    {
        return $this->belumDipesan($user, $panen, 'diubah');
    }

    public function delete(User $user, Panen $panen): Response
    {
        return $this->belumDipesan($user, $panen, 'dihapus');
    }

    /** Hasil timbang boleh diperbaiki selama admin belum mengunci pembagiannya. */
    public function timbang(User $user, Panen $panen): bool
    {
        return $this->pemilik($user, $panen)
            && ($panen->siapDitimbang() || $panen->status === StatusPanen::Ditimbang)
            && $panen->pesanan()->where('status', StatusPesanan::DpDiterima)->exists();
    }

    public function serahkan(User $user, Panen $panen): bool
    {
        return $this->pemilik($user, $panen) && $panen->status === StatusPanen::Dibagi;
    }

    public function ajukanBatal(User $user, Panen $panen): bool
    {
        return $this->pemilik($user, $panen) && $panen->status === StatusPanen::Dibuka && $panen->sudahDipesan();
    }

    public function tarikBatal(User $user, Panen $panen): bool
    {
        return $this->pemilik($user, $panen) && $panen->status === StatusPanen::MintaBatal;
    }

    /** AB-13: panen yang sudah dipesan hanya bisa diajukan batal. */
    private function belumDipesan(User $user, Panen $panen, string $aksi): Response
    {
        if (! $this->pemilik($user, $panen)) {
            return Response::deny();
        }

        return $panen->status === StatusPanen::Dibuka && ! $panen->sudahDipesan()
            ? Response::allow()
            : Response::deny("Panen ini sudah dipesan, jadi tidak bisa $aksi.");
    }

    private function pemilik(User $user, Panen $panen): bool
    {
        return $panen->petani_id === $user->id;
    }
}
