<?php

use App\Enums\Peran;
use App\Http\Controllers\Admin;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\CariPanenController;
use App\Http\Controllers\DaftarController;
use App\Http\Controllers\DetailPanenController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\KomponenController;
use App\Http\Controllers\LupaPasswordController;
use App\Http\Controllers\MasukController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\Pembeli\BayarController;
use App\Http\Controllers\Pembeli\NotaController;
use App\Http\Controllers\Pembeli\PesananController;
use App\Http\Controllers\Petani\PanenController;
use App\Http\Controllers\Petani\ProfilController;
use App\Http\Controllers\Petani\RingkasanController;
use App\Http\Controllers\Petani\SerahTerimaController;
use App\Http\Controllers\Petani\TimbangController;
use App\Http\Middleware\HanyaLokal;
use Illuminate\Support\Facades\Route;

Route::get('/', BerandaController::class)->name('beranda');

Route::get('/panen', CariPanenController::class)->name('panen.cari');
Route::get('/panen/{panen}', [DetailPanenController::class, 'lihat'])->name('panen.detail');
Route::get('/panen/{panen}/hitung', [DetailPanenController::class, 'hitung'])->middleware('throttle:120,1')->name('panen.hitung');
Route::post('/panen/{panen}/pesan', [PesananController::class, 'simpan'])->middleware(['auth', 'peran:pembeli', 'throttle:20,1'])->name('panen.pesan');

Route::post('/midtrans/notifikasi', [MidtransController::class, 'notifikasi'])->middleware('throttle:120,1')->name('midtrans.notifikasi');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', BerandaController::class)->defaults('popup', 'masuk')->name('masuk');
    Route::post('/masuk', [MasukController::class, 'masuk'])->middleware('throttle:masuk');
    Route::get('/daftar', BerandaController::class)->defaults('popup', 'daftar')->name('daftar');
    Route::post('/daftar', [DaftarController::class, 'simpan']);

    Route::get('/masuk/google', [GoogleController::class, 'buka'])->name('google');
    Route::get('/masuk/google/kembali', [GoogleController::class, 'kembali'])->middleware('throttle:20,1')->name('google.kembali');

    Route::get('/lupa-password', BerandaController::class)->defaults('popup', 'lupa')->name('password.lupa');
    Route::post('/lupa-password', [LupaPasswordController::class, 'kirim'])->middleware('throttle:5,1');
    // Nama password.reset dipakai Laravel untuk membuat tautan di email.
    Route::get('/password-baru/{token}', [LupaPasswordController::class, 'baru'])->name('password.reset');
    Route::post('/password-baru', [LupaPasswordController::class, 'simpan'])->middleware('throttle:10,1')->name('password.update');
});

Route::post('/keluar', [MasukController::class, 'keluar'])->middleware('auth')->name('keluar');

Route::middleware(['auth', 'peran:pembeli'])->prefix('pembeli')->name('pembeli.')->group(function () {
    Route::controller(PesananController::class)->prefix('pesanan')->group(function () {
        Route::get('/', 'index')->name('pesanan');
        Route::get('/{pesanan}', 'lihat')->name('pesanan.lihat');
        Route::delete('/{pesanan}', 'batal')->name('pesanan.batal');
        Route::post('/{pesanan}/rekening', 'rekening')->name('pesanan.rekening');
        Route::post('/{pesanan}/bayar', [BayarController::class, 'bayar'])->middleware('throttle:20,1')->name('pesanan.bayar');
        Route::post('/{pesanan}/cek', [BayarController::class, 'cek'])->middleware('throttle:20,1')->name('pesanan.cek');
    });

    Route::get('/nota', [NotaController::class, 'index'])->name('nota');
    Route::get('/nota/{pesanan}', [NotaController::class, 'lihat'])->name('nota.lihat');
});

Route::middleware(['auth', 'peran:petani'])->prefix('petani')->name('petani.')->group(function () {
    Route::get('/', RingkasanController::class)->name('ringkasan');
    Route::get('/profil', [ProfilController::class, 'lihat'])->name('profil');
    Route::post('/profil', [ProfilController::class, 'simpan']);

    Route::controller(PanenController::class)->prefix('panen')->group(function () {
        Route::get('/', 'index')->name('panen');
        Route::get('/buka', 'buka')->name('panen.buka');
        Route::post('/buka', 'simpan');
        Route::get('/{panen}/ubah', 'ubah')->name('panen.ubah');
        Route::put('/{panen}/ubah', 'perbarui');
        Route::delete('/{panen}', 'hapus')->name('panen.hapus');
        Route::post('/{panen}/timbang', TimbangController::class)->name('panen.timbang');
        Route::post('/{panen}/serahkan', SerahTerimaController::class)->name('panen.serahkan');
        Route::post('/{panen}/batal', 'ajukanBatal')->name('panen.batal');
        Route::delete('/{panen}/batal', 'tarikBatal');
    });
});

Route::middleware(['auth', 'peran:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\RingkasanController::class)->name('ringkasan');
    Route::get('/laporan', Admin\LaporanController::class)->name('laporan');

    Route::controller(Admin\PetaniController::class)->prefix('petani')->group(function () {
        Route::get('/', 'index')->name('petani');
        Route::post('/{petani}/setujui', 'setujui')->name('petani.setujui');
        Route::post('/{petani}/tolak', 'tolak')->name('petani.tolak');
    });

    Route::get('/pembeli', Admin\PembeliController::class)->name('pembeli');

    foreach ([Peran::Petani, Peran::Pembeli] as $peran) {
        Route::controller(Admin\AkunController::class)->prefix("$peran->value/{akun}")->name("$peran->value.")->group(function () {
            Route::post('/nonaktifkan', 'nonaktifkan')->name('nonaktifkan');
            Route::post('/aktifkan', 'aktifkan')->name('aktifkan');
            Route::delete('/', 'hapus')->name('hapus');
            Route::post('/kembalikan', 'kembalikan')->name('kembalikan');
        });
    }

    Route::controller(Admin\PanenController::class)->prefix('panen')->group(function () {
        Route::get('/', 'index')->name('panen');
        Route::post('/{panen}/setujui-batal', 'setujuiBatal')->name('panen.setujui-batal');
        Route::post('/{panen}/tolak-batal', 'tolakBatal')->name('panen.tolak-batal');
        Route::post('/{panen}/tampilkan', 'tampilkan')->name('panen.tampilkan');
        Route::delete('/{panen}', 'hapus')->name('panen.hapus');
        Route::post('/{panen}/kembalikan', 'kembalikan')->name('panen.kembalikan');
    });

    Route::controller(Admin\KuotaController::class)->prefix('kuota')->group(function () {
        Route::get('/', 'index')->name('kuota');
        Route::get('/{panen}', 'lihat')->name('kuota.lihat');
        Route::post('/{panen}/kunci', 'kunci')->name('kuota.kunci');
    });

    Route::controller(Admin\PembayaranController::class)->prefix('pembayaran')->group(function () {
        Route::get('/', 'index')->name('pembayaran');
        Route::post('/{pembayaran}/tandai', 'tandai')->name('pembayaran.tandai');
        Route::post('/{pembayaran}/cek', 'cek')->middleware('throttle:30,1')->name('pembayaran.cek');
    });
});

Route::middleware(HanyaLokal::class)->prefix('komponen')->name('komponen.')->controller(KomponenController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/dashboard/{peran}', 'dashboard')->name('dashboard');
    Route::get('/galat/{kode}', 'galat')->whereIn('kode', ['403', '404', '419', '429', '500'])->name('galat');
});
