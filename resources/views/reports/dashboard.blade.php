<x-layout title="Dasbor">
    <div class="space-y-4 sm:space-y-5">
        @include('reports.header')

        <div class="grid gap-4 sm:gap-5 md:grid-cols-[minmax(0,1.8fr)_minmax(16rem,1fr)]">
            <section class="card min-w-0 p-4 sm:p-5">
                <h2 class="font-bold">Tren omzet</h2>
                <p class="mt-1 text-xs text-slate-500">Penjualan per {{ $period === 'day' ? 'jam' : 'hari' }} dalam rupiah</p>
                @php($peak = max(array_column($series, 'amount')))
                @if ($peak > 0)
                    <div class="mt-8 flex h-48 gap-3 pr-1 text-[10px] font-medium tabular-nums text-slate-500 sm:text-xs">
                        <div class="-my-2 flex flex-col justify-between text-right">
                            <span>{{ number_format($peak, 0, ',', '.') }}</span>
                            <span>{{ number_format(intdiv($peak, 2), 0, ',', '.') }}</span>
                            <span>0</span>
                        </div>
                        <div class="relative flex grow border-y border-slate-200">
                            <div class="absolute inset-x-0 top-1/2 border-t border-dashed border-slate-200"></div>
                            @foreach ($series as $point)
                                <div tabindex="0" role="img" aria-label="{{ $point['title'] }}, {{ rp($point['amount']) }}"
                                     class="group relative flex min-w-0 flex-1 items-end justify-center hover:bg-slate-50 focus-visible:bg-slate-50">
                                    @if ($point['amount'])
                                        <div class="w-2/3 max-w-10 rounded-t-md bg-emerald-600 group-hover:bg-emerald-800 group-focus:bg-emerald-800"
                                             style="height: max(2px, {{ 100 * $point['amount'] / $peak }}%)"></div>
                                    @endif
                                    <span class="absolute top-full mt-2">{{ $point['label'] }}</span>
                                    <span @class([
                                        'pointer-events-none absolute top-0 z-10 hidden rounded-lg bg-slate-900 px-2 py-1.5 text-center whitespace-nowrap text-white shadow-lg group-hover:block group-focus:block',
                                        'left-0' => $loop->index < $loop->count / 3,
                                        'right-0' => $loop->index > $loop->count * 2 / 3,
                                    ])>
                                        {{ $point['title'] }}<br>{{ rp($point['amount']) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="h-6"></div>
                @else
                    <div class="py-12 text-center text-sm text-slate-500">
                        <x-icon name="chart-column" class="mx-auto mb-3 size-8 text-slate-400" />
                        Belum ada omzet pada periode ini.
                    </div>
                @endif
            </section>
            @include('reports.best')

            <section class="card min-w-0 p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-bold">Transaksi terbaru</h2>
                    <a href="{{ route('sales.index') }}" class="inline-flex items-center gap-1 py-1 text-sm font-semibold text-emerald-700 hover:underline">
                        Lihat semua <x-icon name="arrow-right" class="size-4" />
                    </a>
                </div>
                <ul class="mt-2 divide-y divide-slate-100">
                    @forelse ($recent as $sale)
                        <li>
                            <a href="{{ route('sales.show', $sale->id) }}" class="flex items-center gap-3 py-3 hover:bg-slate-50">
                                <span class="hidden size-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 sm:flex">
                                    <x-icon name="receipt-text" class="size-4" />
                                </span>
                                <div class="min-w-0 grow">
                                    <div class="truncate text-sm font-semibold">{{ $sale->number }}</div>
                                    <p class="mt-0.5 truncate text-xs text-slate-500">{{ $sale->created_at->format('d/m/Y H:i') }} · {{ $sale->cashier_name }}</p>
                                </div>
                                <div class="text-right">
                                    <div @class(['text-sm font-semibold tabular-nums', 'text-slate-500 line-through' => $sale->status !== 'completed'])>{{ rp($sale->total) }}</div>
                                    <div class="mt-0.5 text-xs text-slate-500">{{ $methods[$sale->payment_method] }} · {{ $statuses[$sale->status] }}</div>
                                </div>
                            </a>
                        </li>
                    @empty
                        <li class="py-8 text-center text-sm text-slate-500">Belum ada transaksi pada periode ini.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card min-w-0 p-4 sm:p-5">
                <div class="flex items-center gap-2">
                    <h2 class="font-bold">Stok menipis</h2>
                    @if ($stockCount)
                        <span class="badge bg-amber-100 text-amber-900">{{ $stockCount }}</span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-slate-500">Stok saat ini di batas minimum atau lebih rendah</p>
                <ul class="mt-3 divide-y divide-slate-100">
                    @forelse ($stock as $product)
                        <li>
                            <a class="flex items-center justify-between gap-2 py-3 text-sm hover:text-emerald-700" href="{{ route('inventory.show', $product->id) }}">
                                <span class="truncate font-medium">{{ $product->name }}</span>
                                <span @class(['badge shrink-0 tabular-nums', 'bg-amber-50 text-amber-800' => $product->stock > 0, 'bg-red-50 text-red-800' => $product->stock <= 0])>
                                    {{ $product->stock }} tersisa
                                </span>
                            </a>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-slate-500">
                            <x-icon name="package-check" class="mx-auto mb-3 size-7 text-emerald-600" />
                            Tidak ada peringatan stok.
                        </li>
                    @endforelse
                </ul>
                <a href="{{ route('inventory.index', $stockCount ? ['low' => 1] : []) }}" class="mt-2 inline-flex items-center gap-1 py-2 text-sm font-semibold text-emerald-700 hover:underline">
                    Periksa stok <x-icon name="arrow-right" class="size-4" />
                </a>
            </section>
        </div>
    </div>
</x-layout>
