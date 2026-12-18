<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Merchant;
use App\Models\Platform;
use App\Models\RepairTicket;
use App\Models\User;
use App\Rules\AccountPassword;
use App\Services\AccountSecurity;
use App\Services\MerchantImage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $merchant = $user->merchant;
        $active = ! $merchant || in_array($merchant->status(), ['trial', 'active'], true);
        $tabs = [];
        if ($user->role === 'owner') {
            if ($active) {
                $tabs = ['business' => 'Usaha', 'cashiers' => 'Kasir', 'repairs' => 'Servis', 'audit' => 'Aktivitas'];
            }
            $tabs['plan'] = 'Langganan';
        }
        $tabs['security'] = 'Keamanan';
        $tab = (string) $request->string('tab', array_key_first($tabs));
        abort_unless(isset($tabs[$tab]), 403);

        return view('settings.index', [
            'tabs' => $tabs, 'tab' => $tab, 'user' => $user,
            'merchant' => $merchant, 'active' => $active,
            'events' => $tab === 'audit' ? AuditLog::forMerchant($merchant->id)->where('action', 'not like', 'platform.%')->latest('id')->paginate(25)->withQueryString() : null,
            'repairHasTickets' => $tab === 'repairs' && RepairTicket::forMerchant($merchant->id)->exists(),
            'technicians' => $tab === 'repairs' && $merchant->repairs_enabled
                ? $merchant->technicians()->orderByDesc('active')->orderBy('name')->paginate(10)->withQueryString()->fragment('teknisi')
                : null,
            'platform' => $tab === 'plan' ? Platform::settings() : null,
            'cashiers' => $tab === 'cashiers' ? $merchant->users()->where('role', 'cashier')
                ->orderByDesc('active')->orderBy('name')->paginate(10)->withQueryString() : null,
        ]);
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', new AccountPassword],
        ], ['password.different' => 'Kata sandi baru harus berbeda dari yang sekarang.']);

        $user = DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($user->session_version === $request->user()->session_version, 403);
            AccountSecurity::revoke($user, $data['password']);
            audit('account.password', ['account' => $user->id]);

            return $user;
        });
        $request->user()->setRawAttributes($user->getAttributes(), true);
        $request->session()->regenerate(true);
        $request->session()->put('account_version', $user->session_version);

        return back()->with('success', 'Kata sandi diubah. Perangkat lain harus masuk kembali.');
    }

    public function logo(Request $request): StreamedResponse
    {
        $merchant = $request->user()->merchant;
        abort_unless($merchant->logo && str_starts_with($merchant->logo, "logos/{$merchant->id}/")
            && Storage::disk('local')->exists($merchant->logo), 404);

        return Storage::disk('local')->response($merchant->logo, 'logo.jpg', [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function business(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:300'],
            'logo' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp', 'dimensions:max_width=3000,max_height=3000'],
            'remove_logo' => ['sometimes', 'boolean'],
            'receipt_footer' => ['nullable', 'string', 'max:200'],
            'paper_width' => ['required', 'integer', 'in:58,80'],
            'cashier_discount' => ['sometimes', 'integer', 'between:0,100'],
            'prevent_negative' => ['required', 'boolean'],
        ], ['logo.*' => 'Pilih logo JPG, PNG, atau WebP maksimal 2 MB dan 3.000 × 3.000 piksel.']);
        unset($data['logo'], $data['remove_logo']);

        $merchantId = $request->user()->merchant_id;
        $logo = $request->hasFile('logo') ? MerchantImage::store($request->file('logo'), $merchantId, logo: true) : null;
        try {
            $obsolete = DB::transaction(function () use ($merchantId, $request, $data, $logo) {
                $merchant = Merchant::lockForUpdate()->findOrFail($merchantId);
                $obsolete = null;
                if ($logo || $request->boolean('remove_logo')) {
                    $obsolete = $merchant->logo;
                    $merchant->logo = $logo;
                }
                $merchant->update($data);
                audit('business.settings', ['fields' => array_keys($merchant->getChanges())]);

                return $obsolete;
            });
        } catch (Throwable $error) {
            if ($logo) {
                Storage::disk('local')->delete($logo);
            }
            throw $error;
        }
        if ($obsolete && str_starts_with($obsolete, "logos/{$merchantId}/")) {
            Storage::disk('local')->delete($obsolete);
        }

        return back()->with('success', 'Pengaturan usaha disimpan.');
    }

    public function createCashier(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'current_password' => ['required', 'string', 'current_password'],
            'email' => ['required_without:username', 'prohibits:username', 'string', 'email', 'max:254'],
            'username' => ['required_without:email', 'string', 'regex:/^[a-zA-Z0-9_]{4,40}$/D'],
            'password' => ['required', 'string', 'confirmed', new AccountPassword],
        ]);

        try {
            DB::transaction(function () use ($request, $data) {
                $cashier = $request->user()->merchant->users()->create([
                    'name' => $data['name'], 'email' => isset($data['email']) ? mb_strtolower($data['email']) : null, 'username' => isset($data['username']) ? strtolower($data['username']) : null,
                    'password' => Hash::make($data['password']), 'role' => 'cashier',
                ]);
                audit('cashier.create', ['cashier' => $cashier->id]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username atau email sudah digunakan.']);
        }

        return to_route('settings.index', ['tab' => 'cashiers'])->with('success', 'Akun kasir ditambahkan.');
    }

    public function updateCashier(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'active' => ['required', 'boolean']]);

        DB::transaction(function () use ($request, $data, $id) {
            $cashier = $request->user()->merchant->users()->where('role', 'cashier')->lockForUpdate()->findOrFail($id);
            $cashier->fill($data);
            if ($cashier->isDirty('active')) {
                AccountSecurity::revoke($cashier);
            } else {
                $cashier->save();
            }
            audit('cashier.update', ['cashier' => $cashier->id, 'active' => $cashier->active]);
        });

        return back()->with('success', 'Akun kasir diperbarui.');
    }

    public function cashierPassword(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', new AccountPassword],
        ]);

        DB::transaction(function () use ($request, $data, $id) {
            $cashier = $request->user()->merchant->users()->where('role', 'cashier')->lockForUpdate()->findOrFail($id);
            AccountSecurity::revoke($cashier, $data['password']);
            audit('cashier.password', ['cashier' => $cashier->id]);
        });

        return back()->with('success', 'Kata sandi kasir diatur ulang. Kasir harus masuk kembali.');
    }
}
