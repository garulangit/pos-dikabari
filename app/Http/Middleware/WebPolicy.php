<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

final class WebPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $admin = parse_url(config('app.admin_url') ?: '', PHP_URL_HOST);
        $landing = parse_url(config('app.landing_url') ?: '', PHP_URL_HOST);
        $app = parse_url(config('app.url'), PHP_URL_HOST);
        if (app()->environment(['production', 'staging'])) {
            abort_unless(in_array($host, [$app, $admin, $landing], true), 400);
        }
        if ($admin === $host) {
            abort_unless($request->routeIs('home', 'login', 'login.store', 'logout', 'admin.*', 'settings.index', 'settings.password', 'password.*'), 404);
        }
        if ($landing === $host && $landing !== $app && ! $request->routeIs('home', 'privacy', 'terms')) {
            abort_unless($request->isMethod('get') && $request->routeIs('login', 'register'), 404);

            return redirect()->away(rtrim(config('app.url'), '/').'/'.$request->path());
        }
        Vite::useCspNonce();
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', $request->routeIs('tracking.*') ? 'no-referrer' : 'same-origin');
        if (! Vite::isRunningHot()) {
            $nonce = Vite::cspNonce();
            $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self' 'nonce-$nonce' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
        }

        return $response;
    }
}
