<x-layout title="Persediaan">
    @if($lowCount)
        <a href="{{ route('inventory.index', ['low'=>1]) }}" class="mb-5 flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <x-icon name="triangle-alert" class="size-5 shrink-0"/>
            <span class="grow"><strong>{{ $lowCount }} produk</strong> menipis atau habis</span>
            <span class="font-semibold">Lihat</span>
            <x-icon name="chevron-right" class="size-4 shrink-0"/>
        </a>
    @endif
    <section class="card mb-5">
        <div class="flex flex-wrap items-center justify-between gap-3 p-5">
            <div>
                <h2 class="text-lg font-bold">Stok produk</h2>
                <p class="mt-1 text-sm text-slate-500">Diurutkan dari stok terendah.</p>
            </div>
            <a href="{{ route('products.index') }}" class="btn-secondary"><x-icon name="package" class="size-4"/> Kelola produk</a>
        </div>
        <form class="grid grid-cols-2 items-center gap-3 px-5 pb-5 md:grid-cols-[1fr_auto_auto_auto]">
            <label class="relative col-span-2 flex items-center md:col-span-1">
                <span class="sr-only">Cari produk</span>
                <x-icon name="search" class="pointer-events-none absolute left-3 size-5 text-slate-400"/>
                <input type="search" name="q" class="input pl-10!" placeholder="Nama, SKU, kode batang" value="{{ $filters['q'] ?? '' }}" maxlength="120">
            </label>
            <label class="flex cursor-pointer items-center gap-2 text-sm">
                <input class="size-5 shrink-0 accent-emerald-600" type="checkbox" name="low" value="1" @checked($filters['low'] ?? false)>
                Stok menipis
            </label>
            <button class="btn-secondary">Terapkan</button>
            @if(array_filter($filters, 'filled'))
                <a class="text-sm font-semibold text-emerald-700 hover:underline" href="{{ route('inventory.index') }}">Atur ulang</a>
            @endif
        </form>
        <ul class="divide-y divide-slate-100 border-t border-slate-100">
            @forelse($products as $product)
                <li>
                    <a href="{{ route('inventory.show', $product->id) }}" class="flex items-center gap-3 p-4 text-sm hover:bg-slate-50 sm:px-5">
                        @include('products.photo')
                        <div class="min-w-0 grow">
                            <h3 class="font-bold wrap-anywhere text-slate-900">{{ $product->name }}</h3>
                            <p class="mt-1 text-xs wrap-anywhere text-slate-500">{{ $product->category }} @if($product->sku) · {{ $product->sku }} @endif</p>
                        </div>
                        <div class="text-right">
                            <p @class(['font-bold', 'text-amber-700'=>$product->stock <= $product->low_stock_threshold])>{{ $product->stock }} unit</p>
                            <p class="mt-1 text-xs text-slate-500">Batas {{ $product->low_stock_threshold }}</p>
                        </div>
                        <span class="btn-secondary ml-3 hidden! sm:inline-flex!">Kelola stok</span>
                        <x-icon name="chevron-right" class="size-4 shrink-0 text-slate-400 sm:hidden"/>
                    </a>
                </li>
            @empty
                <li class="p-7 text-center text-sm text-slate-500">
                    @if(array_filter($filters, 'filled'))
                        Tidak ada produk yang cocok.
                    @else
                        Belum ada stok yang dilacak. Aktifkan “Lacak stok” saat membuat atau mengubah produk.
                    @endif
                </li>
            @endforelse
        </ul>
        @if($products->hasPages())
            <div class="border-t border-slate-100 p-4">{{ $products->links() }}</div>
        @endif
    </section>
    @include('inventory.history', ['all'=>true])
</x-layout>
