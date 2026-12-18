<?php

namespace App\Http\Controllers;

use App\Http\Middleware\Access;
use App\Models\Merchant;
use App\Models\Platform;
use App\Models\User;
use App\Notifications\PasswordReset;
use App\Rules\AccountPassword;
use App\Services\AccountSecurity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class AuthController extends Controller
{
    public function loginForm(Request $request): View
    {
        return view('auth.login', ['admin' => Access::rolesForHost($request) === ['superadmin']]);
    }

    public function login(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->has('username')) {
            $request->merge(['email' => $request->input('username')]);
        }
        $attributes = $request->validate([
            'email' => ['required', 'string', 'max:254'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $email = mb_strtolower($attributes['email']);
        $key = 'login:'.hash('sha256', $email.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages(['email' => "Terlalu banyak percobaan. Coba lagi dalam $seconds detik."]);
        }
        if (strlen($attributes['password']) > 72 || ! Auth::attempt([
            (str_contains($email, '@') ? 'email' : 'username') => $email, 'password' => $attributes['password'],
            'active' => true, 'role' => Access::rolesForHost($request),
        ])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Username/email atau kata sandi tidak cocok, atau akun tidak aktif.']);
        }

        if ($request->user()->merchant?->suspended_at) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Usaha ditangguhkan. Hubungi admin.']);
        }
        RateLimiter::clear($key);

        return $this->signedIn($request);
    }

    public function registerForm(Request $request): View
    {
        abort_unless(in_array('owner', Access::rolesForHost($request), true), 404);

        return view('auth.register', ['platform' => Platform::settings()]);
    }

    public function register(Request $request): RedirectResponse
    {
        abort_unless(in_array('owner', Access::rolesForHost($request), true), 404);
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'regex:/^[a-zA-Z0-9_]{4,40}$/D'],
            'phone' => ['required', 'string', 'regex:/^[0-9]{9,15}$/D'],
            'password' => ['required', 'string', 'confirmed', new AccountPassword],
        ]);
        try {
            DB::transaction(function () use ($data) {
                $merchant = Merchant::create([
                    'name' => $data['business_name'],
                    'approval' => 'pending', 'phone' => $data['phone'],
                ]);
                $owner = User::create([
                    'merchant_id' => $merchant->id,
                    'role' => 'owner',
                    'name' => $data['name'],
                    'username' => strtolower($data['username']), 'active' => false,
                    'password' => Hash::make($data['password']),
                ]);
                audit('account.register', ['owner' => $owner->id], $merchant->id);

            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username sudah digunakan.']);
        }

        return redirect()->route('login')->with('success', 'Pendaftaran diterima. Tunggu persetujuan admin sebelum masuk.');
    }

    private function signedIn(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $request->session()->regenerate();
        $request->session()->put('account_version', $user->session_version);
        $destination = match ($user->role) {
            'superadmin' => 'admin.index',
            'cashier' => 'pos',
            'owner' => 'dashboard',
        };
        if ($user->role !== 'superadmin' && ! in_array($user->merchant->status(), ['trial', 'active'], true)) {
            $destination = 'settings.index';
        }

        $path = route($destination, [], false);

        return $request->expectsJson()
            ? response()->json(['destination' => $path])
            : new RedirectResponse($path, 303);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function forgotForm(): View
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:254']]);
        try {
            Password::sendResetLink([
                'email' => mb_strtolower($data['email']),
                'active' => true,
                'role' => Access::rolesForHost($request),
            ], function (User $user, string $token) {
                $user->notify(new PasswordReset($token));
            });
        } catch (TransportExceptionInterface) {
            // No recipient details or reset URLs in application error logs.
            Log::warning('Pengiriman email pemulihan gagal. Periksa layanan SMTP.');
        }

        return back()->with('success', 'Jika akun aktif dan terdaftar, silakan cek kotak masuk atau folder spam untuk tautan pemulihan.');
    }

    public function resetForm(string $token): View
    {
        return view('auth.reset', compact('token'));
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'token' => ['required', 'string', 'max:128'],
            'password' => ['required', 'string', 'confirmed', new AccountPassword],
        ]);
        $data['email'] = mb_strtolower($data['email']);
        $data['active'] = true;
        $data['role'] = Access::rolesForHost($request);

        $result = DB::transaction(function () use ($data) {
            // Serialize token consumption against any other password change.
            User::where('email', $data['email'])->lockForUpdate()->first();

            return Password::reset($data, function (User $user, string $password) {
                AccountSecurity::revoke($user, $password);
                audit('account.reset', ['account' => $user->id], $user->merchant_id);
            });
        });
        if ($result !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Email atau tautan tidak sesuai, atau tautan sudah kedaluwarsa.']);
        }

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diatur ulang. Silakan masuk.');
    }
}
