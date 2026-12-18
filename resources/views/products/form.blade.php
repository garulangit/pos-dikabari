<x-layout :title="$product->exists ? 'Ubah item' : 'Tambah produk atau jasa'">
    @php
        $value = function ($field, $fallback = null) use ($product) {
            $input = old($field, $product->$field ?? $fallback);
            return is_scalar($input) ? $input : null;
        };
    @endphp
    <a class="mb-5 inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:underline" href="{{ route('products.index') }}">
        <x-icon name="arrow-left" class="size-4"/> Katalog
    </a>
    <form x-data="{ kind: {{ Js::from($value('kind')) }}, track: {{ Js::from((bool) $value('track_stock')) }} }"
          action="{{ $product->exists ? route('products.update', $product->id) : route('products.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        @if($product->exists)
            <input type="hidden" name="revision" value="{{ old('revision',$product->revision()) }}">
        @endif
        @if($product->exists) @method('PUT') @endif
        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_21rem]">
            <div class="min-w-0 space-y-5">
                <section class="card space-y-4 p-5 sm:p-6">
                    <h2 class="text-lg font-bold">Informasi katalog</h2>
                    <fieldset>
                        <legend class="label">Jenis item</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach(\App\Models\Product::KINDS as $key => $label)
                                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 text-sm font-semibold has-checked:border-emerald-700 has-checked:bg-emerald-50 has-checked:text-emerald-800">
                                    <input type="radio" name="kind" required value="{{ $key }}" class="size-4 accent-emerald-700"
                                           x-model="kind" @checked($value('kind') === $key)
                                           @change="track = $event.target.value === 'part' || ($event.target.value === 'product' && track)">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-2 text-sm text-slate-500" x-show="kind === 'service'" x-cloak>Jasa tidak memakai stok dan bisa dijual langsung tanpa tiket servis.</p>
                    </fieldset>
                    <div>
                        <label class="label" for="name">Nama item</label>
                        <input class="input" name="name" id="name" maxlength="120" required value="{{ $value('name') }}" :placeholder="kind === 'service' ? 'Misalnya, Jasa pemasangan' : kind === 'part' ? 'Misalnya, Modul daya' : 'Misalnya, Es Kopi Susu'">
                    </div>
                    <div>
                        <label class="label" for="category">Kategori</label>
                        <input class="input" name="category" id="category" list="categories" maxlength="60" required value="{{ $value('category') }}" placeholder="Pilih atau ketik kategori baru">
                        <datalist id="categories">
                            @foreach($categories as $category)
                                <option value="{{ $category }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="price">Harga jual (Rp)</label>
                            <input class="input" name="price" id="price" type="number" min="1" max="999999999" inputmode="numeric" required value="{{ $value('price') }}" placeholder="15000">
                        </div>
                        <div>
                            <label class="label" for="cost">Harga modal (Rp)</label>
                            <input class="input" name="cost" id="cost" type="number" min="0" max="999999999" inputmode="numeric" required value="{{ $value('cost') }}" placeholder="5000">
                            <p class="mt-1.5 text-xs text-slate-500">Modal per unit untuk menghitung laba kotor.</p>
                        </div>
                        <div>
                            <label class="label" for="sku">SKU <span class="font-normal text-slate-500">(opsional)</span></label>
                            <input class="input uppercase" name="sku" id="sku" maxlength="60" value="{{ $value('sku') }}" :placeholder="kind === 'product' ? 'KOPI-01' : 'TV-01'">
                        </div>
                        <div>
                            <label class="label" for="barcode">Kode batang <span class="font-normal text-slate-500">(opsional)</span></label>
                            <input class="input" name="barcode" id="barcode" maxlength="60" value="{{ $value('barcode') }}">
                        </div>
                    </div>
                    <label x-show="kind === 'service'" x-cloak class="flex cursor-pointer items-start gap-3 rounded-xl bg-slate-50 p-3">
                        <input name="flexible_price" type="checkbox" value="1" class="mt-0.5 size-5 shrink-0 accent-emerald-600"
                               :disabled="kind !== 'service'" @checked($value('flexible_price'))>
                        <span class="text-sm font-semibold">Izinkan kasir menyesuaikan harga jasa
                            <span class="mt-1 block text-xs font-normal text-slate-600">Harga jual menjadi acuan. Varian dan tambahan tetap dihitung terpisah.</span>
                        </span>
                    </label>
                    <div>
                        <label class="label" for="description">Deskripsi <span class="font-normal text-slate-500">(opsional)</span></label>
                        <textarea class="input" id="description" name="description" rows="2" maxlength="1000">{{ $value('description') }}</textarea>
                    </div>
                </section>
                @include('products.options')
            </div>
            <div class="min-w-0 space-y-5">
                <section class="card space-y-4 p-5 sm:p-6">
                    <h2 class="text-lg font-bold">Foto item</h2>
                    @if($product->image)
                        <div class="flex items-center gap-4">
                            @include('products.photo')
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="remove_image" value="1" class="size-5 accent-emerald-600"> Hapus foto
                            </label>
                        </div>
                    @endif
                    <label class="block text-sm">
                        <span class="sr-only">Unggah foto</span>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="block w-full cursor-pointer overflow-hidden rounded-xl border border-dashed border-slate-300 p-3 text-sm text-slate-500 file:mr-2 file:cursor-pointer file:rounded-lg file:bg-emerald-50 file:p-2 file:font-semibold file:text-emerald-700">
                        <span class="mt-2 block text-xs text-slate-500">JPG, PNG, atau WebP hingga 2 MB dan 3.000 × 3.000 piksel.</span>
                    </label>
                </section>
                <section class="card space-y-4 p-5 sm:p-6">
                    <h2 class="text-lg font-bold">Status penjualan</h2>
                    @foreach(['active' => ['Item aktif', 'Tampilkan di halaman kasir.'], 'available' => ['Tersedia', 'Izinkan kasir menjual item ini.']] as $field => [$label, $hint])
                        <label class="flex cursor-pointer items-start gap-3">
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" name="{{ $field }}" value="1" @checked($value($field)) class="mt-0.5 size-5 shrink-0 accent-emerald-600">
                            <span class="text-sm font-semibold">{{ $label }}<span class="mt-1 block text-xs font-normal text-slate-500">{{ $hint }}</span></span>
                        </label>
                    @endforeach
                </section>
                <section class="card space-y-4 p-5 sm:p-6" x-cloak x-show="kind !== 'service'">
                    <h2 class="text-lg font-bold">Persediaan</h2>
                    <label class="flex cursor-pointer items-start gap-3">
                        <input type="hidden" name="track_stock" value="0">
                        <input type="checkbox" name="track_stock" value="1" @checked($value('track_stock')) x-model="track" :disabled="kind === 'service'" class="mt-0.5 size-5 shrink-0 accent-emerald-600">
                        <span class="text-sm font-semibold">Lacak stok<span class="mt-1 block text-xs font-normal text-slate-500">Stok berkurang saat produk terjual.</span></span>
                    </label>
                    <div x-show="track" x-cloak class="space-y-4">
                        @if($product->exists)
                            <p class="text-sm">Stok tercatat <strong>{{ $product->stock }} unit</strong></p>
                            @if($product->track_stock)
                                <a class="inline-block text-sm font-semibold text-emerald-700 hover:underline" href="{{ route('inventory.show', $product->id) }}">Kelola stok →</a>
                            @else
                                <p class="text-xs text-slate-500">Setelah menyimpan, sesuaikan jumlah stok dari menu Persediaan.</p>
                            @endif
                        @else
                            <div>
                                <label class="label" for="stock">Stok awal</label>
                                <input class="input" id="stock" name="stock" type="number" inputmode="numeric" min="0" max="999999999" :disabled="!track || kind === 'service'" value="{{ $value('stock', 0) }}">
                            </div>
                        @endif
                        <div>
                            <label class="label" for="threshold">Batas stok menipis</label>
                            <input class="input" id="threshold" name="low_stock_threshold" type="number" inputmode="numeric" min="0" max="999999999" :disabled="!track || kind === 'service'" value="{{ $value('low_stock_threshold') }}">
                        </div>
                    </div>
                </section>
            </div>
        </div>
        <div class="my-5 flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('products.index') }}" class="btn-secondary">Batal</a>
            <button class="btn"><x-icon name="check" class="size-5"/> <span x-text="kind === 'service' ? 'Simpan jasa' : kind === 'part' ? 'Simpan suku cadang' : 'Simpan produk'">Simpan produk</span></button>
        </div>
    </form>
    @if($product->exists)
        <details class="rounded-xl border border-slate-200 p-4 text-sm">
            <summary class="cursor-pointer font-semibold text-red-700">Arsipkan item</summary>
            <form class="mt-3 flex flex-wrap items-center justify-between gap-3" method="post" action="{{ route('products.archive', $product->id) }}">
                @csrf
                @if($product->track_stock && $product->stock)
                    <p class="font-bold">Masih ada saldo stok {{ $product->stock }} unit.</p>
                @endif
                <p>Item akan disembunyikan dari kasir. Riwayat transaksi tetap tersimpan. Item bisa dipulihkan dari arsip.</p>
                <button class="btn-danger">Ya, arsipkan</button>
            </form>
        </details>
    @endif
</x-layout>
