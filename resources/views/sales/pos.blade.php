<x-layout title="Kasir">
    @if(!$shift)
        <section class="card mx-auto max-w-lg p-7 text-center md:mt-16">
            <div class="mx-auto grid size-16 place-items-center rounded-2xl bg-emerald-50 text-emerald-700">
                <x-icon name="store" class="size-8"/>
            </div>
            <h2 class="mt-5 text-xl font-bold">Siap berjualan?</h2>
            <p class="mt-2 text-sm text-slate-600">Hitung uang di laci dan buka sif untuk mencatat penjualan.</p>
            @include('shifts.open')
        </section>
    @else
        <div x-data="pos({{ Js::from($config) }})" x-cloak
             @fullscreenchange.document="focusMode = !!document.fullscreenElement" :class="{ 'pos-focused': focusMode }"
             class="pos-terminal grid min-w-0 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_324px] xl:grid-cols-[minmax(0,1fr)_356px]">
            <section :inert="!ready || !!pending" class="min-w-0 pb-24 lg:pb-0">
                <div class="pos-toolbar sticky top-16 z-20 bg-slate-50 pb-3 pt-1">
                    <p x-show="ready && offline" role="status" class="mb-2 rounded-xl bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">
                        Offline. Pesanan bisa ditahan di perangkat ini. Sambungkan kembali untuk membayar.
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="relative min-w-0 flex-1">
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-3.5 size-5 text-slate-500"/>
                            <input type="search" x-ref="search" @keydown.f2.window.prevent="$refs.search.focus()" class="input min-h-12! ps-10!"
                                   x-model="search" @keydown.enter.prevent="scan" aria-label="Cari produk"
                                   :placeholder="smallScreen ? 'Cari' : 'Cari produk atau barcode'"
                                   @resize.window="smallScreen = window.innerWidth < 640"
                                   autocomplete="off" title="Cari produk atau barcode (F2)">
                        </label>
                        <a class="btn-secondary min-h-12! min-w-12 px-2!" href="{{ route('shifts.show', $shift->id) }}" aria-label="Sif {{ $shift->opened_at->format('H:i') }}">
                            <x-icon name="clock" class="size-5"/><span class="hidden sm:inline">Sif {{ $shift->opened_at->format('H:i') }}</span>
                        </a>
                        <button type="button" @click="showHeld()" class="btn-secondary relative min-h-12! min-w-12 px-2! sm:px-3!" aria-label="Tersimpan">
                            <x-icon name="history" class="size-5"/><span class="hidden sm:inline">Tersimpan</span>
                            <span x-show="held.length" class="absolute -top-1 -right-1 rounded-full bg-emerald-700 px-1.5 py-0.5 text-xs text-white" x-text="held.length"></span>
                        </button>
                        <button type="button" class="btn-secondary size-12 px-0!" @click="$refs.display.showModal()" aria-label="Tampilan kasir" title="Tampilan kasir">
                            <x-icon name="layout-grid" class="size-5"/>
                        </button>
                        <button type="button" @click="fullscreen()" class="btn-secondary size-12 px-0! max-sm:hidden!" title="Layar penuh"
                                :aria-label="focusMode ? 'Keluar layar penuh' : 'Layar penuh'" :aria-pressed="focusMode">
                            <span x-show="!focusMode"><x-icon name="maximize" class="size-5"/></span>
                            <span x-show="focusMode"><x-icon name="minimize" class="size-5"/></span>
                        </button>
                    </div>
                    <div class="pos-categories mt-2 flex items-center gap-2 overflow-x-auto">
                        @foreach(['all' => 'Semua', 'favorites' => 'Favorit', 'frequent' => 'Sering dijual'] as $filter => $label)
                            <button type="button" @click="filterBy('{{ $filter }}')" :aria-pressed="section === '{{ $filter }}'"
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border px-3 font-semibold transition-colors"
                                    :class="section === '{{ $filter }}' ? 'bg-emerald-700 border-emerald-700 text-white' : 'bg-white text-slate-600 hover:border-emerald-600'">
                                @if($filter === 'favorites')<x-icon name="star" class="size-4"/>@endif
                                {{ $label }}
                            </button>
                        @endforeach
                        <span class="mx-1 h-6 border-l"></span>
                        <template x-for="name in categories" :key="name">
                            <button type="button" @click="filterBy('category', name)" :aria-pressed="category === name"
                                    class="shrink-0 rounded-xl border px-3 font-semibold transition-colors"
                                    :class="category === name ? 'bg-emerald-700 border-emerald-700 text-white' : 'bg-white text-slate-600 hover:border-emerald-600'"
                                    x-text="name"></button>
                        </template>
                    </div>
                </div>
                <p role="alert" x-show="preferenceError" x-text="preferenceError" class="mb-3 text-amber-800"></p>
                <p role="alert" x-show="error && !$refs.pay.open" x-text="error" class="mb-3 text-rose-700"></p>
                <div class="pos-products" :data-display="displayMode" x-effect="updateCatalog()">
                    <template x-for="p in visibleProducts" :key="p.id">
                        <div class="relative flex min-w-0">
                            <button type="button" class="card flex min-w-0 w-full flex-col overflow-hidden text-left transition hover:border-emerald-600 disabled:opacity-60"
                                    :disabled="remaining(p) <= 0" @click="choose(p)">
                                <template x-if="displayMode === 'photo'">
                                    <span class="pos-photo grid w-full place-items-center overflow-hidden bg-slate-50">
                                        <template x-if="p.photo"><img loading="lazy" decoding="async" alt="" :src="p.photo" class="size-full min-h-0"></template>
                                        <template x-if="!p.photo"><span class="text-2xl font-extrabold text-emerald-700" x-text="p.name.slice(0,2).toUpperCase()"></span></template>
                                    </span>
                                </template>
                                <span class="pos-info flex w-full flex-1 flex-col gap-1 p-2.5">
                                    <span x-show="p.track_stock" class="pos-stock absolute left-2 top-2 max-w-[calc(100%-3.5rem)] rounded-lg bg-white px-1.5 py-1 text-xs font-semibold wrap-anywhere"
                                          :class="remaining(p) <= 0 ? 'text-rose-700' : 'text-slate-700'"
                                          x-text="remaining(p) <= 0 ? 'Habis' : 'Stok ' + (Number.isFinite(remaining(p)) ? remaining(p) : p.stock)"></span>
                                    <span class="pos-name flex-1 font-bold wrap-anywhere">
                                        <small x-show="p.kind !== 'product'" class="block text-xs font-semibold text-slate-500" x-text="p.kind_label + (p.flexible_price ? ' · Fleksibel' : '')"></small>
                                        <span x-text="p.name"></span>
                                    </span>
                                    <span class="pos-price flex flex-wrap items-center justify-between gap-1 font-bold text-emerald-700">
                                        <span class="wrap-anywhere" x-text="money(p.price)"></span>
                                        <span class="grid size-6 place-items-center rounded-full bg-emerald-50"><x-icon name="plus" class="size-4"/></span>
                                    </span>
                                </span>
                            </button>
                            <button type="button" @click="toggleFavorite(p.id)" :aria-pressed="favorites.includes(p.id)"
                                    :aria-label="(favorites.includes(p.id) ? 'Hapus favorit ' : 'Favoritkan ') + p.name"
                                    class="pos-favorite absolute right-0 top-0 grid size-12 place-items-center">
                                <span class="grid size-8 place-items-center rounded-full bg-white" :class="favorites.includes(p.id) ? 'text-amber-600' : 'text-slate-500'">
                                    <x-icon name="star" class="size-[18px]"/>
                                </span>
                            </button>
                        </div>
                    </template>
                </div>
                <button type="button" x-show="hasMore" class="btn-secondary mt-4 min-h-12! w-full" @click="loadMore()">Tampilkan lebih banyak</button>
                <div x-show="!visibleProducts.length" class="card p-8 text-center text-sm text-slate-600">
                    @if(count($config['products']))
                        <p x-text="section === 'favorites' && !search ? 'Ketuk bintang pada produk untuk menambah favorit.' : section === 'frequent' && !search ? 'Belum ada produk terjual.' : 'Tidak ada produk yang cocok.'"></p>
                        <button type="button" class="mt-2 min-h-12 w-full font-semibold text-emerald-700" @click="search=''; filterBy('all')">Tampilkan semua</button>
                    @else
                        Belum ada produk yang siap dijual.
                        @if(auth()->user()->role === 'owner')
                            <a class="mt-2 block font-semibold text-emerald-700" href="{{ route('products.index') }}">Kelola produk</a>
                        @endif
                    @endif
                </div>
            </section>
            <div x-show="count && !cartOpen" :inert="!ready || !!pending" class="pos-safe-bottom fixed inset-x-0 bottom-0 z-30 flex gap-2 border-t bg-white px-3 pt-3 lg:hidden">
                <button type="button" class="btn-secondary min-h-12! px-3!" @click="cartOpen = true">
                    <x-icon name="shopping-bag" class="size-5"/> Pesanan <span x-text="count"></span>
                </button>
                <button type="button" class="btn min-h-12! flex-1 flex-wrap" @click="payment" :disabled="checkoutDisabled()">
                    <span x-text="offline ? 'Offline' : 'Bayar'"></span><span x-text="money(total)"></span>
                </button>
            </div>
            @include('sales.cart')
            <dialog x-ref="display" aria-labelledby="display-title" class="m-auto w-[min(380px,94vw)] rounded-2xl bg-white p-4 text-slate-900 shadow-xl backdrop:bg-slate-950/50">
                <div class="mb-2 flex items-center justify-between">
                    <h2 id="display-title" class="text-lg font-bold">Tampilan kasir</h2>
                    <button type="button" aria-label="Tutup" class="grid size-12 place-items-center" @click="$refs.display.close()"><x-icon name="x" class="size-5"/></button>
                </div>
                @foreach(['photo' => ['layout-grid','Foto'], 'compact' => ['rows-3','Ringkas'], 'list' => ['list','Daftar']] as $mode => [$icon,$label])
                    <button type="button" class="btn-secondary mt-2 min-h-12! w-full justify-start!" :aria-pressed="displayMode === '{{ $mode }}'" @click="setDisplay('{{ $mode }}')">
                        <x-icon :name="$icon" class="size-5"/> {{ $label }}
                        <span class="ml-auto text-emerald-700" x-show="displayMode === '{{ $mode }}'"><x-icon name="check" class="size-5"/></span>
                    </button>
                @endforeach
                <button type="button" @click="$refs.display.close(); fullscreen()" class="btn-secondary mt-2 min-h-12! w-full justify-start! sm:hidden!" :aria-pressed="focusMode">
                    <span x-show="!focusMode"><x-icon name="maximize" class="size-5"/></span>
                    <span x-show="focusMode"><x-icon name="minimize" class="size-5"/></span>
                    <span x-text="focusMode ? 'Keluar layar penuh' : 'Layar penuh'"></span>
                </button>
                <p class="mt-4 text-sm text-slate-600">Tekan F2 untuk mencari atau memindai barcode.</p>
            </dialog>
            @include('sales.held')
            @include('sales.options')
            @include('sales.payment')
        </div>
    @endif
</x-layout>
