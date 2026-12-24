<?php

namespace App\Policies;

use App\Enums\StatusPesanan;
use App\Models\Pesanan;
use App\Models\User;

class PesananPolicy
{
    /** Pembeli hanya boleh membuka pesanannya sendiri. */
    public function view(User $user, Pesanan $pesanan): bool
    {
        return $pesanan->pembeli_id === $user->id;
    }

    /** Setelah DP masuk, pesanan tidak bisa dibatalkan sendiri. */
    public function batal(User $user, Pesanan $pesanan): bool
    {
        return $this->view($user, $pesanan) && $pesanan->status === StatusPesanan::MenungguDp;
    }
}
