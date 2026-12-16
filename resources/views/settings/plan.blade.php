@php
    $status = ['suspended'=>'Ditangguhkan', 'trial'=>'Uji coba', 'active'=>'Aktif', 'expired'=>'Kedaluwarsa'][$merchant->status()];
    $expiry = $merchant->subscription_ends_at ?? $merchant->trial_ends_at;
@endphp
<section class="card max-w-xl p-5 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-bold">DIKABARI POS</h2>
        <span @class(['badge', 'bg-emerald-50 text-emerald-800' => $active, 'bg-amber-50 text-amber-900' => !$active])>{{ $status }}</span>
    </div>
    <p class="mt-4"><strong class="text-3xl tracking-tight">{{ rp($platform->monthly_price) }}</strong> <span class="text-sm text-slate-600">/ bulan</span></p>
    <dl class="my-5 divide-y divide-slate-100 border-y border-slate-100 text-sm">
        <div class="flex justify-between gap-3 py-3">
            <dt class="text-slate-600">ID usaha</dt><dd class="font-bold">#{{ $merchant->id }}</dd>
        </div>
        <div class="flex flex-wrap justify-between gap-3 py-3">
            <dt class="text-slate-600">Akhir masa {{ $merchant->subscription_ends_at ? 'langganan' : 'uji coba' }}</dt>
            <dd class="font-bold">{{ $expiry?->format('d/m/Y H:i') ?? '—' }} WIB</dd>
        </div>
    </dl>
    @if(session()->has("account_version")) <livewire:renewal-estimate /> @endif
    <p class="text-sm leading-6 text-slate-600">Untuk aktivasi atau perpanjangan, hubungi pengelola DIKABARI dengan menyertakan ID usaha Anda. Perpanjangan dilakukan secara manual.</p>
    @if(config('app.support_email'))
        <a class="btn mt-5" href="mailto:{{ config('app.support_email') }}?subject={{ rawurlencode('Langganan DIKABARI POS #'.$merchant->id) }}">Hubungi pengelola</a>
    @endif
</section>
