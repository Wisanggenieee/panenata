<?php

namespace App\Http\Middleware;

use App\Enums\Peran;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Dipasang di rute sebagai "peran:admin", selalu setelah "auth". */
class PastikanPeran
{
    public function handle(Request $request, Closure $next, string $peran): Response
    {
        abort_unless($request->user()?->peran === Peran::from($peran), 403);

        return $next($request);
    }
}
