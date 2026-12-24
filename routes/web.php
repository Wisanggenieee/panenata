<?php

use App\Http\Controllers\KomponenController;
use App\Http\Middleware\HanyaLokal;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(HanyaLokal::class)->prefix('komponen')->name('komponen.')->controller(KomponenController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/dashboard/{peran}', 'dashboard')->name('dashboard');
    Route::get('/galat/{kode}', 'galat')->whereIn('kode', ['403', '404', '419', '429', '500'])->name('galat');
});
