<?php

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

/** Midtrans tidak bisa dihubungi atau menolak permintaan. Status bayar tidak berubah. */
class MidtransGagal extends RuntimeException
{
    public function render(Request $request): RedirectResponse|Response
    {
        // Balasan 503 membuat Midtrans mengirim ulang notifikasinya nanti.
        return $request->routeIs('midtrans.notifikasi')
            ? response('Coba lagi nanti.', 503)
            : back()->with('gagal', $this->getMessage());
    }
}
