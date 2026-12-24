<?php

namespace App\Policies;

use App\Enums\StatusPembayaran;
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

    public function nota(User $user, Pesanan $pesanan): bool
    {
        return $this->view($user, $pesanan) && in_array($pesanan->status, StatusPesanan::bernota(), true);
    }

    /** Rekening boleh diperbaiki selama uangnya belum ditransfer. */
    public function isiRekening(User $user, Pesanan $pesanan): bool
    {
        return $this->view($user, $pesanan) && $pesanan->pengembalian->contains('status', StatusPembayaran::Menunggu);
    }

    /** Setelah DP masuk, pesanan tidak bisa dibatalkan sendiri. */
    public function batal(User $user, Pesanan $pesanan): bool
    {
        return $this->view($user, $pesanan) && $pesanan->status === StatusPesanan::MenungguDp;
    }
}
