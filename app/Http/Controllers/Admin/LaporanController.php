<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LaporanRequest;
use App\Models\Panen;
use App\Services\LaporanTransaksi;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __invoke(LaporanRequest $request, LaporanTransaksi $laporan): View
    {
        $dari = $request->date('dari');
        $sampai = $request->date('sampai');
        $panen = $request->string('panen')->toString() ?: null;
        $transaksi = $laporan->ambil($dari, $sampai, $panen);

        return view('admin.laporan', [
            'dari' => $dari,
            'sampai' => $sampai,
            'panen' => $panen,
            'transaksi' => $transaksi,
            'total' => $laporan->total($transaksi),
            'namaPanen' => Panen::withTrashed()->has('pembayaran')->distinct()->orderBy('nama')->pluck('nama'),
        ]);
    }
}
