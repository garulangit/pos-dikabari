<section class="card min-w-0 p-4 sm:p-5">
    <h2 class="font-bold">Produk terlaris</h2>
    <p class="mt-1 text-xs text-slate-500">Berdasarkan jumlah yang terjual</p>
    @if ($best->isNotEmpty())
        <ol class="mt-4 space-y-3 text-sm">
            @foreach ($best as $product)
                <li class="flex items-center gap-3">
                    <span @class(['flex size-8 shrink-0 items-center justify-center rounded-lg text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $loop->first, 'bg-slate-100 text-slate-600' => !$loop->first])>
                        {{ $loop->iteration }}
                    </span>
                    <div class="min-w-0 grow">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="truncate font-medium" title="{{ $product->name }}">{{ $product->name }}</span>
                            <span class="font-bold tabular-nums">{{ number_format($product->units, 0, ',', '.') }}</span>
                        </div>
                        <div class="mt-1.5 h-1 rounded-full bg-slate-100" aria-hidden="true">
                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ 100 * $product->units / $best->first()->units }}%"></div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
    @else
        <div class="py-10 text-center text-sm text-slate-500">
            <x-icon name="shopping-basket" class="mx-auto mb-3 size-7 text-slate-400" />
            Belum ada produk terjual.
        </div>
    @endif
</section>
