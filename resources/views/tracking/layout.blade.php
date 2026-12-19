<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#06362e">
    <title>@yield('title') · {{ $merchant->name }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <x-theme-init />
    @vite('resources/css/app.css')
</head>
<body class="min-h-dvh [overflow-wrap:anywhere]">
    <header class="bg-emerald-950 pb-16 pt-8 text-white sm:pt-12">
        <div class="mx-auto flex max-w-lg items-center gap-4 px-6">
            <div class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/10">
                @if ($merchant->repair_show_logo && $merchant->logo)
                    <img src="{{ route('tracking.logo', $merchant->repair_slug) }}" width="48" height="48" alt="" class="size-full bg-white object-contain">
                @else
                    <x-icon name="store" class="size-6 text-emerald-100"/>
                @endif
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-emerald-200">Layanan servis</p>
                <p class="mt-1 text-xl font-extrabold tracking-tight">{{ $merchant->name }}</p>
            </div>
            <div class="ml-auto"><x-theme /></div>
        </div>
    </header>
    <main class="mx-auto -mt-10 max-w-lg space-y-4 px-4">
        @yield('content')
        @if ($merchant->repair_phone)
            <a href="https://wa.me/{{ $merchant->repair_phone }}" target="_blank" rel="noopener noreferrer" class="btn-secondary w-full">
                <x-icon name="message-circle" class="size-5 text-emerald-700"/> Hubungi toko via WhatsApp
            </a>
        @endif
    </main>
    <footer class="flex items-center justify-center gap-1.5 py-8 text-xs text-slate-500">
        Didukung oleh <img src="/favicon.svg" alt="" width="18" height="18"><b class="text-emerald-950">DIKABARI POS</b>
    </footer>
</body>
</html>
