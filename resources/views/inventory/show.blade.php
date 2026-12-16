<x-layout title="Kelola stok">
    <a class="mb-5 inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:underline" href="{{ route('inventory.index') }}">
        <x-icon name="arrow-left" class="size-4"/> Persediaan
    </a>
    <div class="mb-5 grid items-start gap-5 md:grid-cols-[1fr_1.4fr]">
        <section class="card space-y-5 p-5 sm:p-6">
            <div class="flex items-center gap-3">
                @include('products.photo')
                <div>
                    <h2 class="text-lg font-bold wrap-anywhere">{{ $product->name }}</h2>
                    <p class="text-sm wrap-anywhere text-slate-500">{{ $product->category }} @if($product->sku) · {{ $product->sku }} @endif</p>
                </div>
            </div>
            <div class="space-y-2 rounded-xl bg-slate-50 p-4">
                <p class="text-sm text-slate-600">Stok saat ini</p>
                <p class="text-3xl font-bold">{{ $product->stock }} <span class="text-base font-medium text-slate-500">unit</span></p>
                @if($product->stock <= $product->low_stock_threshold)
                    <span class="badge bg-amber-100 text-amber-800">{{ $product->stock <= 0 ? 'Stok habis' : 'Stok menipis' }}</span>
                @endif
                <p class="text-sm text-slate-500">Batas stok menipis {{ $product->low_stock_threshold }} unit</p>
            </div>
            <a href="{{ route('products.edit', $product->id) }}" class="text-sm font-semibold text-emerald-700 hover:underline">Ubah pengaturan produk →</a>
        </section>
        <form class="card space-y-4 p-5 sm:p-6" method="post" action="{{ route('inventory.adjust', $product->id) }}" x-data="{ type: {{ Js::from(old('type') === 'adjustment' ? 'adjustment' : 'restock') }}, quantity: '' }">
            @csrf
            <h2 class="text-lg font-bold">Catat perubahan stok</h2>
            <input type="hidden" name="expected" value="{{ $product->stock }}">
            <fieldset class="flex flex-wrap gap-4 text-sm font-semibold">
                <legend class="sr-only">Jenis perubahan</legend>
                <label class="flex cursor-pointer items-center gap-2">
                    <input class="size-5 accent-emerald-600" type="radio" name="type" value="restock" x-model="type" checked> Stok masuk
                </label>
                <label class="flex cursor-pointer items-center gap-2">
                    <input class="size-5 accent-emerald-600" type="radio" name="type" value="adjustment" x-model="type"> Sesuaikan stok
                </label>
            </fieldset>
            <div>
                <label class="label" for="quantity" x-text="type === 'restock' ? 'Jumlah yang ditambahkan' : 'Jumlah fisik setelah dihitung ulang'">Jumlah yang ditambahkan</label>
                <input class="input" id="quantity" type="number" x-model="quantity" :min="type === 'restock' ? 1 : 0" max="999999999" inputmode="numeric" required name="quantity">
                <p class="mt-2 text-sm text-emerald-700" x-show="quantity !== ''" x-cloak aria-live="polite">Stok akhir <strong x-text="Number(quantity) + (type === 'restock' ? {{ $product->stock }} : 0)"></strong> unit</p>
            </div>
            <div>
                <label class="label" for="note">Catatan</label>
                <input class="input" id="note" name="note" maxlength="255" required placeholder="Contoh: Kiriman pemasok" value="{{ is_string(old('note')) ? old('note') : '' }}">
            </div>
            <button class="btn w-full">Simpan perubahan</button>
        </form>
    </div>
    @include('inventory.history', ['all'=>false])
</x-layout>
