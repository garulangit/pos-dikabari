<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RepairsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()->merchant->repairs_enabled, 403, 'Modul servis belum diaktifkan.');

        return $next($request);
    }
}
