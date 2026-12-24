<?php

use App\Http\Middleware\PastikanAkunAktif;
use App\Http\Middleware\PastikanPeran;
use App\Support\Menu;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Diperiksa di tiap halaman, supaya akun yang dinonaktifkan langsung keluar.
        $middleware->web(append: [PastikanAkunAktif::class]);
        $middleware->alias(['peran' => PastikanPeran::class]);
        // Midtrans tidak punya token CSRF. Pengirimnya diperiksa lewat tanda tangan.
        $middleware->preventRequestForgery(except: ['midtrans/notifikasi']);
        $middleware->redirectGuestsTo(fn () => route('masuk'));
        $middleware->redirectUsersTo(fn (Request $request) => Menu::dashboard($request->user()->peran));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
