<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Services\Midtrans;
use App\Services\TerimaPembayaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransController extends Controller
{
    /** Kabar dari Midtrans hanya dipakai sebagai tanda. Statusnya tetap ditanyakan lagi ke Midtrans. */
    public function notifikasi(Request $request, Midtrans $midtrans, TerimaPembayaran $terimaPembayaran): JsonResponse
    {
        abort_unless($midtrans->tandaTanganCocok($request->post()), 403);

        $pembayaran = Pembayaran::uangMasuk()->where('kode', $request->post('order_id'))->firstOrFail();
        $terimaPembayaran->periksa($pembayaran);

        return response()->json(['pesan' => 'Diterima']);
    }
}
