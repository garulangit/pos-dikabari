@props(['title','public'=>false])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#007855">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Aplikasi kasir untuk usaha kuliner, perdagangan, dan jasa. Catat penjualan, pantau stok, dan lihat laba kotor dalam satu tempat.">
    <title>{{ $title }} · DIKABARI POS</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/192.png">
    <link rel="manifest" href="/manifest.webmanifest">
    @vite(['resources/css/app.css','resources/js/app.js'])
    @stack('styles')
</head>
<body x-data="{menu:false, connected:navigator.onLine}" @offline.window="connected=false" @online.window="connected=true" @keydown.escape.window="menu=false">
<div class="no-print fixed left-1/2 top-2 z-[100] -translate-x-1/2 rounded-xl bg-amber-100 px-4 py-3 font-bold text-amber-900 shadow text-center" x-cloak x-show="!connected" role="alert">Koneksi terputus. Sambungkan internet untuk bertransaksi.</div>
@if($public || !auth()->check())
    @unless(request()->routeIs('home'))
        <header class="border-b bg-white"><div class="mx-auto flex h-[72px] max-w-6xl items-center justify-between px-5"><a href="{{ config('app.landing_url') ?: route('home') }}"><x-brand /></a></div></header>
    @endunless
    @if(session('error') || session('success') || $errors->any()) <div class="mx-auto max-w-lg px-5 mt-6"><x-messages /></div> @endif
    {{ $slot }}
@else
    @php
        $user = auth()->user();
        $shop = $user->merchant;
        $roleName = ['owner'=>'Pemilik','cashier'=>'Kasir','superadmin'=>'Superadmin'][$user->role];
        $links = match($user->role) {
            'owner' => ['dashboard'=>['Ringkasan','layout-dashboard'],'pos'=>['Kasir','monitor-smartphone'],'sales.index'=>['Transaksi','receipt-text'],'shifts.index'=>['Sif kasir','clock-3'],'products.index'=>['Produk','package'],'inventory.index'=>['Stok','boxes'],'reports.index'=>['Laporan','chart-no-axes-combined']],
            'cashier' => ['pos'=>['Kasir','monitor-smartphone'],'sales.index'=>['Transaksi','receipt-text'],'shifts.index'=>['Sif kasir','clock-3']],
            'superadmin' => ['admin.index'=>['Kelola usaha','store']],
        };
        if ($shop?->repairs_enabled) {
            $links['repairs.index'] = ['Servis', 'wrench'];
            if (isset($links['products.index'])) $links['products.index'][0] = 'Produk & Jasa';
        }
        if($shop && !in_array($shop->status(),['active','trial'])) $links=[];
        $links['settings.index']=['Pengaturan','settings'];
    @endphp
    <div class="no-print fixed inset-0 z-40 bg-slate-950/30 {{ request()->routeIs('pos') ? '' : 'lg:hidden' }}" x-cloak x-show="menu" @click="menu=false"></div>
    <aside id="sidebar" class="no-print fixed inset-y-0 left-0 z-50 flex w-60 flex-col overflow-y-auto border-r bg-white {{ request()->routeIs('pos') ? '' : 'lg:!flex' }}" x-show="menu" style="display:none">
        <div class="flex min-h-16 items-center justify-between px-5"><a href="{{ route(array_key_first($links)) }}"><x-brand /></a><span class="text-xs">1.0.1</span><button class="{{ request()->routeIs('pos') ? '' : 'lg:hidden' }} p-1" @click="menu=false" aria-label="Tutup menu"><x-icon name="x" class="size-5"/></button></div>
        <div class="mx-4 my-4 flex items-center gap-3 rounded-xl border p-3">
            <div class="rounded-lg bg-emerald-50 p-2 text-emerald-700"><x-icon name="store" class="size-5"/></div>
            <div class="min-w-0"><div class="truncate text-sm font-bold">{{ $shop?->name ?? 'DIKABARI' }}</div>
            <div class="text-xs mt-1 text-slate-500">{{ $roleName }}</div></div>
        </div>
        <nav class="space-y-1 px-4 py-2" aria-label="Menu utama">
            @foreach($links as $route=>[$label,$icon])
                @php($active = request()->routeIs(str_replace('.index','.*',$route)))
                <a href="{{ route($route) }}" @if($active) aria-current="page" @endif @class(['flex min-h-11 items-center gap-3 px-3.5 rounded-xl font-semibold','bg-emerald-50 text-emerald-700'=>$active,'text-slate-600 hover:bg-slate-50'=>!$active])><x-icon :name="$icon" class="size-5"/>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="mt-auto p-4">
            @if($user->role==='owner' && $shop->status()==='trial')
                <a href="{{ route('settings.index', ['tab'=>'plan']) }}" class="mb-4 block rounded-xl bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-600">Uji coba sampai <b>{{ $shop->trial_ends_at->format('d/m/Y') }}</b></a>
            @endif
            <form action="{{ route('logout') }}" method="post">@csrf<button class="flex min-h-11 w-full items-center gap-3 rounded-xl px-4 font-semibold text-slate-600 hover:bg-rose-50 hover:text-rose-700"><x-icon name="log-out" class="size-5"/> Keluar</button></form>
        </div>
    </aside>
    <div class="{{ request()->routeIs('pos') ? '' : 'lg:pl-60' }} print:!pl-0">
        <header class="no-print sticky top-0 z-30 flex h-16 items-center gap-2 border-b bg-white px-4 sm:px-6 lg:px-8">
            <button @click="menu=true" aria-controls="sidebar" :aria-expanded="menu" aria-label="Buka menu" class="-ml-2 p-2 {{ request()->routeIs('pos') ? '' : 'lg:hidden' }}"><x-icon name="menu" class="size-6"/></button>
            <h1 class="truncate text-lg font-extrabold sm:text-xl">{{ $title }}</h1>
            <span class="ml-auto hidden items-center gap-2 px-3 text-xs text-slate-500 sm:flex" x-show="connected"><span class="size-2 rounded-full bg-emerald-500"></span>Terhubung</span>
            <a href="{{ route('settings.index') }}" class="ml-auto flex items-center gap-2.5 sm:ml-2 sm:border-l sm:pl-5" aria-label="Pengaturan akun">
                <span class="grid size-9 place-items-center rounded-full bg-emerald-100 font-extrabold text-emerald-800">{{ mb_strtoupper(mb_substr($user->name,0,1)) }}</span>
                <span class="hidden max-w-44 truncate font-bold md:inline">{{ $user->name }}</span>
            </a>
        </header>
        <main class="mx-auto max-w-[1440px] p-4 sm:p-6 lg:px-8 print:!p-0"><x-messages />{{ $slot }}</main>
    </div>
@endif
@livewireScriptConfig(['nonce'=>Vite::cspNonce()])
@stack('scripts')
</body>
</html>
