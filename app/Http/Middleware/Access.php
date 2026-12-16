<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class Access
{
    public static function rolesForHost(Request $request): array
    {
        if (! config('app.admin_url')) {
            return ['owner', 'cashier', 'superadmin'];
        }

        return $request->getHost() === parse_url(config('app.admin_url'), PHP_URL_HOST)
            ? ['superadmin']
            : ['owner', 'cashier'];
    }

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $version = $request->session()->get('account_version');

        $hasLogin = $request->session()->has(Auth::guard()->getName());
        if (! $user->active || (($hasLogin || $version !== null)
            && (int) $version !== (int) $user->session_version)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Silakan masuk kembali.'], 401)
                : redirect()->route('login')->with('error', 'Akses akun berubah. Silakan masuk kembali.');
        }

        abort_unless(in_array($user->role, $roles, true) && in_array($user->role, self::rolesForHost($request), true), 403);
        if ($user->role === 'superadmin') {
            abort_if($user->merchant_id !== null, 403);
        } else {
            abort_unless($user->merchant, 403);
            if (! in_array($user->merchant->status(), ['trial', 'active'], true)
                && ! $request->routeIs('settings.index', 'settings.password')) {
                if ($request->isMethod('GET') && ! $request->expectsJson()) {
                    return redirect()->route('settings.index');
                }
                abort(403, 'Akses usaha sedang tidak aktif.');
            }
        }

        return $next($request);
    }
}
