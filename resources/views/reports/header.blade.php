@php
    $dashboard = request()->routeIs('dashboard');
    $parameters = $period === 'custom'
        ? ['period' => $period, 'from' => $from->toDateString(), 'to' => $to->toDateString()]
        : ['period' => $period];
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="text-lg font-bold tracking-tight sm:text-xl">{{ $dashboard ? 'Ringkasan penjualan' : 'Laporan penjualan' }}</h2>
        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
            {{ $from->format('d/m/Y') }}@if (!$from->isSameDay($to)) – {{ $to->format('d/m/Y') }}@endif · WIB
        </p>
    </div>
    @if ($dashboard)
        <a class="btn" href="{{ route('pos') }}"><x-icon name="shopping-cart" class="size-4" /> Buka kasir</a>
    @else
        <a class="btn" href="{{ route('reports.export', $parameters) }}">
            <x-icon name="download" class="size-4" /> Unduh CSV
        </a>
    @endif
</div>

<div class="flex flex-wrap items-center justify-between gap-3">
    <nav aria-label="Periode penjualan" class="grid w-full grid-cols-3 rounded-xl bg-slate-200/70 p-1 text-center text-xs font-semibold sm:w-auto sm:text-sm">
        @foreach (['day' => 'Hari ini', 'week' => 'Minggu ini', 'month' => 'Bulan ini'] as $key => $label)
            <a href="{{ route($dashboard ? 'dashboard' : 'reports.index', ['period' => $key]) }}"
               @if ($period === $key) aria-current="page" @endif
               @class(['rounded-lg px-1 py-2.5 sm:px-4', 'bg-white text-emerald-800 shadow-sm' => $period === $key, 'text-slate-600 hover:text-slate-950' => $period !== $key])>
                {{ $label }}
            </a>
        @endforeach
    </nav>
    @if ($dashboard)
        <a class="inline-flex items-center gap-1 py-2 text-sm font-semibold text-emerald-700 hover:underline" href="{{ route('reports.index', $parameters) }}">
            Lihat laporan <x-icon name="arrow-right" class="size-4" />
        </a>
    @else
        <form action="{{ route('reports.index') }}" method="get" class="grid w-full grid-cols-2 items-end gap-2 sm:flex sm:w-auto">
            <input type="hidden" name="period" value="custom">
            <label class="min-w-0">
                <span class="label">Dari tanggal</span>
                <input class="input min-w-0" type="date" name="from" required value="{{ $from->toDateString() }}">
            </label>
            <label class="min-w-0">
                <span class="label">Sampai tanggal</span>
                <input class="input min-w-0" type="date" name="to" required value="{{ $to->toDateString() }}">
            </label>
            <button class="btn-secondary col-span-2" type="submit">Terapkan</button>
        </form>
    @endif
</div>

<dl class="card grid grid-cols-2 overflow-hidden tabular-nums md:grid-cols-4">
    @foreach ([
        ['Omzet', rp($totals->revenue), 'wallet'],
        ['Transaksi selesai', number_format($totals->transactions, 0, ',', '.'), 'receipt-text'],
        ['Laba kotor', rp($totals->profit), 'chart-no-axes-combined'],
        ['Rata-rata transaksi', rp($totals->average), 'calculator'],
    ] as [$label, $value, $icon])
        <div @class([
            'min-w-0 border-slate-100 p-3 sm:p-5',
            'bg-emerald-700 text-white' => $loop->first,
            'border-t md:border-l md:border-t-0' => $loop->index >= 2,
            'border-l' => $loop->last,
        ])>
            <dt @class(['flex items-center gap-2 text-xs font-medium sm:text-sm', 'text-emerald-50' => $loop->first, 'text-slate-600' => !$loop->first])>
                <x-icon :name="$icon" class="hidden size-4 shrink-0 sm:block" />
                {{ $label }}
            </dt>
            <dd class="mt-2 text-lg font-bold tracking-tight [overflow-wrap:anywhere] sm:text-xl xl:text-2xl">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
