<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\ProfilPetani;
use App\Models\User;

class ProfilPetaniPolicy
{
    /** Nomor HP dan rekening hanya terlihat oleh pemiliknya dan admin. */
    public function view(User $user, ProfilPetani $profil): bool
    {
        return $user->peran === Peran::Admin || $profil->user_id === $user->id;
    }

    public function update(User $user, ProfilPetani $profil): bool
    {
        return $profil->user_id === $user->id;
    }

    /** Menyetujui atau menolak. */
    public function periksa(User $user, ProfilPetani $profil): bool
    {
        return $user->peran === Peran::Admin;
    }
}
