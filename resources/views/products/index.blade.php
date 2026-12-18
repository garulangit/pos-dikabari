<x-layout title="Produk dan jasa">
    <div class="mb-5 flex items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Katalog</h2>
            <p class="text-sm text-slate-500">{{ number_format($products->total(), 0, ',', '.') }} item</p>
        </div>
        <a class="btn" href="{{ route('products.create') }}"><x-icon name="plus" class="size-5"/> Tambah produk atau jasa</a>
    </div>

    <div class="card">
        <form class="grid grid-cols-2 gap-3 border-b border-slate-100 p-4 xl:grid-cols-[minmax(12rem,2fr)_1fr_1fr_1fr_auto]">
            <label class="relative col-span-2 flex items-center xl:col-span-1">
                <span class="sr-only">Cari produk</span>
                <x-icon name="search" class="pointer-events-none absolute left-3 size-5 text-slate-400"/>
                <input type="search" name="q" class="input pl-10!" placeholder="Nama, SKU, kode batang" value="{{ $filters['q'] ?? '' }}" maxlength="120">
            </label>
            <select name="kind" class="input" aria-label="Jenis item">
                <option value="">Semua jenis</option>
                @foreach(\App\Models\Product::KINDS as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['kind'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="category" class="input" aria-label="Kategori">
                <option value="">Semua kategori</option>
                @foreach($categories as $category)
                    <option @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                @endforeach
            </select>
            <select name="status" class="input" aria-label="Status">
                <option value="">Semua nonarsip</option>
                @foreach(['active'=>'Tersedia', 'unavailable'=>'Tidak tersedia', 'inactive'=>'Nonaktif', 'archived'=>'Arsip'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="flex flex-wrap items-center justify-end gap-3">
                @if(array_filter($filters, 'filled'))
                    <a class="text-sm font-semibold text-emerald-700 hover:underline" href="{{ route('products.index') }}">Atur ulang</a>
                @endif
                <button class="btn-secondary flex-1">Terapkan</button>
            </div>
        </form>
        <div class="hidden gap-3 bg-slate-50 px-5 py-3 text-xs font-semibold text-slate-500 md:grid md:grid-cols-[2fr_1fr_0.7fr_1fr_6rem]">
            <span>Item</span><span>Harga jual</span><span>Stok</span><span>Status</span><span class="sr-only">Tindakan</span>
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse($products as $product)
                <li class="grid grid-cols-2 items-center gap-3 p-4 text-sm md:grid-cols-[2fr_1fr_0.7fr_1fr_6rem] md:px-5">
                    <div class="col-span-2 flex min-w-0 items-center gap-3 md:col-span-1">
                        @include('products.photo')
                        <div class="min-w-0">
                            <h3 class="font-bold wrap-anywhere text-slate-900">{{ $product->name }}</h3>
                            <p class="mt-1 text-xs wrap-anywhere text-slate-500">@if($product->kind !== 'product')<span class="font-semibold text-emerald-700">{{ \App\Models\Product::KINDS[$product->kind] }}</span> · @endif{{ $product->category }} @if($product->sku) · {{ $product->sku }} @endif</p>
                        </div>
                    </div>
                    <p class="font-semibold wrap-anywhere">{{ rp($product->price) }}@if($product->flexible_price)<span class="block text-xs font-normal text-slate-500">Bisa diubah</span>@endif</p>
                    <p class="text-right md:text-left">
                        <span class="md:hidden">Stok </span>
                        @if(! $product->track_stock)
                            <span class="text-slate-500">Tidak dilacak</span>
                        @elseif($product->archived_at)
                            {{ $product->stock }}
                        @else
                            <a href="{{ route('inventory.show', $product->id) }}" @class(['font-semibold hover:underline', 'text-amber-700'=>$product->stock <= $product->low_stock_threshold])>
                                {{ $product->stock }}
                                @if($product->stock <= $product->low_stock_threshold)
                                    <x-icon name="triangle-alert" class="inline size-4"/><span class="sr-only">Stok menipis</span>
                                @endif
                            </a>
                        @endif
                    </p>
                    <div>
                        @if($product->archived_at)
                            <span class="badge bg-slate-100 text-slate-600">Diarsipkan</span>
                        @elseif(! $product->active)
                            <span class="badge bg-slate-100 text-slate-600">Nonaktif</span>
                        @elseif($product->track_stock && $product->stock <= 0)
                            <span class="badge bg-amber-50 text-amber-800">Habis</span>
                        @elseif(! $product->available)
                            <span class="badge bg-amber-50 text-amber-800">Tidak tersedia</span>
                        @else
                            <span class="badge bg-emerald-50 text-emerald-700">Tersedia</span>
                        @endif
                    </div>
                    <div class="justify-self-end">
                        @if($product->archived_at)
                            <form action="{{ route('products.restore', $product->id) }}" method="post">
                                @csrf
                                @if($product->active && $product->available)<p class="text-xs">Akan tampil di kasir</p>@endif
                                <button class="btn-secondary">Pulihkan</button>
                            </form>
                        @else
                            <a href="{{ route('products.edit', $product->id) }}" class="btn-secondary" aria-label="Ubah {{ $product->name }}">
                                <x-icon name="pencil" class="size-4"/> Ubah
                            </a>
                        @endif
                    </div>
                </li>
            @empty
                <li class="p-10 text-center">
                    <x-icon name="package" class="mx-auto mb-3 size-10 text-slate-400"/>
                    @if(array_filter($filters, 'filled'))
                        <h3 class="font-bold">Item tidak ditemukan</h3>
                        <a class="mt-2 inline-block text-sm font-semibold text-emerald-700" href="{{ route('products.index') }}">Lihat katalog</a>
                    @else
                        <h3 class="font-bold">Katalog masih kosong</h3>
                        <p class="mt-2 text-sm text-slate-500">Tambahkan produk atau jasa pertama agar kasir bisa mulai berjualan.</p>
                    @endif
                </li>
            @endforelse
        </ul>
        @if($products->hasPages())
            <div class="border-t border-slate-100 p-4">{{ $products->links() }}</div>
        @endif
    </div>
</x-layout>
