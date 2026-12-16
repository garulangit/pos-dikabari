<?php

namespace App\Livewire;

use App\Models\Platform;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class RenewalEstimate extends Component
{
    public int $months = 1;

    public function render(): View
    {
        $user = auth()->user();
        abort_unless($user?->active && $user->role === 'owner' &&
            (int) session('account_version') === (int) $user->session_version, 403);

        // An estimate only. Never change entitlements or accept a client price.
        $months = max(1, min(12, $this->months));

        return view('livewire.renewal-estimate', [
            'amount' => Platform::settings()->monthly_price * $months,
        ]);
    }
}
