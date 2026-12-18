<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Merchant;
use App\Models\Platform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class AdminController extends Controller
{
    private const STATUSES = ['pending' => 'Menunggu', 'rejected' => 'Ditolak',
        'active' => 'Aktif', 'trial' => 'Uji coba',
        'expired' => 'Kedaluwarsa', 'suspended' => 'Ditangguhkan',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
        ]);
        $at = now();
        $classified = Merchant::query()->select('merchants.*')->selectRaw(
            "CASE
                WHEN approval <> 'approved' THEN approval WHEN suspended_at IS NOT NULL THEN 'suspended'
                WHEN subscription_ends_at > ? THEN 'active'
                WHEN subscription_ends_at IS NULL AND trial_ends_at > ? THEN 'trial'
                ELSE 'expired'
            END AS state",
            [$at, $at]
        );

        $counts = DB::query()->fromSub($classified, 'classified')->selectRaw('state, count(*) as total')
            ->groupBy('state')->pluck('total', 'state');
        $businesses = Merchant::query()->fromSub($classified, 'merchants')
            ->with(['users' => fn ($query) => $query->where('role', 'owner')->select('id', 'merchant_id', 'name', 'email', 'username')])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('state', $status))
            ->when(filled($filters['q'] ?? null), function ($query) use ($filters) {
                $pattern = '%'.$filters['q'].'%';
                $query->where(function ($search) use ($pattern) {
                    $search->whereLike('name', $pattern)->orWhereHas('users', function ($owner) use ($pattern) {
                        $owner->where('role', 'owner')->where(fn ($q) => $q->whereLike('email', $pattern)->orWhereLike('username', $pattern));
                    });
                });
            })->latest('id')->paginate(12)->withQueryString();

        // Only disclose platform events. The same table stores merchants' private audit data.
        $logs = AuditLog::where('action', 'like', 'platform.%')
            ->with(['user:id,email', 'merchant:id,name'])->latest('id')->paginate(10, ['*'], 'logs')->withQueryString();

        return view('admin.index', [
            'platform' => Platform::settings(),
            'statuses' => self::STATUSES, 'counts' => $counts,
            'businesses' => $businesses, 'logs' => $logs,
        ]);
    }

    public function platform(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'monthly_price' => ['required', 'integer', 'between:1,1000000000'],
            'trial_days' => ['required', 'integer', 'between:0,365'],
        ]);
        DB::transaction(function () use ($data) {
            $platform = Platform::lockForUpdate()->findOrFail(1);
            $before = $platform->only('monthly_price', 'trial_days');
            $platform->update($data);
            audit('platform.settings', ['before' => $before, 'after' => $data]);
        });

        return back()->with('success', 'Harga dan masa uji coba berhasil disimpan.');
    }

    public function manage(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['renew', 'suspend', 'resume', 'trial', 'reject'])],
            'note' => ['nullable', 'string', 'max:200'],
            'amount' => ['nullable', 'integer', 'between:0,12000000000'],
            'months' => ['required_if:action,renew', 'integer', 'between:1,12'],
            'revision' => ['required', 'string', 'size:64'],
        ]);

        DB::transaction(function () use ($data, $id) {
            $merchant = Merchant::lockForUpdate()->findOrFail($id);
            if (self::revision($merchant) !== $data['revision']) {
                throw ValidationException::withMessages(['revision' => 'Status usaha sudah berubah. Periksa kembali sebelum melanjutkan.']);
            }
            $details = ['before' => $merchant->status(), 'note' => $data['note'] ?? null];
            $pending = $merchant->approval === 'pending';
            abort_unless(in_array($data['action'], match ($merchant->approval) {
                'pending' => ['trial', 'reject', 'renew'],
                'approved' => ['renew', 'suspend', 'resume'],
                default => [],
            }, true), 409);
            if ($pending) {
                $merchant->approval = $data['action'] === 'reject' ? 'rejected' : 'approved';
                if ($merchant->approval === 'approved') {
                    $merchant->users()->where('role', 'owner')->update(['active' => true]);
                }
            }
            if ($data['action'] === 'trial') {
                $days = Platform::settings()->trial_days;
                if (! $days) {
                    throw ValidationException::withMessages(['action' => 'Uji coba dinonaktifkan.']);
                }
                $merchant->trial_ends_at = now()->addDays($days);
                $details['days'] = $days;
            } elseif ($data['action'] === 'renew') {
                $details['monthly_price'] = Platform::settings()->monthly_price;
                $details['amount'] = (int) ($data['amount'] ?? $details['monthly_price'] * (int) $data['months']);
                abort_if($merchant->suspended_at, 403);
                $end = $merchant->subscription_ends_at ?? $merchant->trial_ends_at;
                $start = $end?->isFuture() ? $end : now();
                $merchant->subscription_ends_at = $start->copy()->addMonthsNoOverflow((int) $data['months']);
                $details['months'] = (int) $data['months'];
                $details['from'] = $start->format('d/m/Y H:i');
                $details['to'] = $merchant->subscription_ends_at->format('d/m/Y H:i');
            } elseif ($data['action'] === 'suspend') {
                abort_if($merchant->suspended_at, 409);
                $merchant->suspended_at = now();
                // Reactivation must not restore sessions on devices logged in before suspension.
                $merchant->users()->increment('session_version');
            } elseif ($data['action'] === 'resume') {
                abort_unless($merchant->suspended_at, 409);
                $merchant->suspended_at = null;
            }
            $merchant->save();
            audit('platform.'.$data['action'], $details + ['after' => $merchant->status()], $id);
        });

        return back()->with('success', 'Status usaha berhasil diperbarui.');
    }

    public static function revision(Merchant $merchant): string
    {
        return hash('sha256', json_encode($merchant->only('id', 'approval', 'trial_ends_at', 'subscription_ends_at', 'suspended_at')));
    }
}
