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
             @offline.window="offline = true" @online.window="offline = false"
             @pageshow.window="if ($event.persisted) location.reload()"
             class="grid min-w-0 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_318px] xl:grid-cols-[minmax(0,1fr)_356px]">
            <section class="min-w-0 pb-24 lg:pb-0">
                <div class="flex items-center gap-3">
                    <label class="relative min-w-0 flex-1">
                        <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-400"/>
                        <input type="search" x-ref="search" @keydown.f2.window.prevent="$refs.search.focus()" class="input ps-12!" x-model="search" @keydown.enter.prevent="scan"
                               aria-label="Cari produk" placeholder="Cari produk, jasa, SKU, atau barcode" autocomplete="off">
                    </label>
                    <a class="btn-secondary shrink-0" href="{{ route('shifts.show', $shift->id) }}">
                        <span class="size-2 rounded-full bg-emerald-500"></span> Sif {{ $shift->opened_at->format('H:i') }}
                    </a>
                </div>

                <div class="my-4 flex gap-2 overflow-x-auto pb-1 text-sm font-semibold">
                    <template x-for="name in ['', ...categories]" :key="name">
                        <button type="button" @click="category = name" :aria-pressed="name === category"
                                class="min-h-10 shrink-0 rounded-full border px-4 transition-colors"
                                :class="name === category ? 'bg-emerald-700 text-white border-emerald-700' : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-600'"
                                x-text="name || 'Semua'"></button>
                    </template>
                </div>
                <p role="alert" x-show="error && !$refs.pay.open" x-text="error" class="mb-4 text-sm text-red-700"></p>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                    <template x-for="p in results" :key="p.id">
                        <button type="button" class="card group flex min-w-0 flex-col overflow-hidden text-left transition hover:border-emerald-500 hover:shadow-md disabled:opacity-60"
                                :disabled="remaining(p) <= 0" @click="choose(p)">
                            <div class="relative grid aspect-[2/1] w-full place-items-center overflow-hidden bg-emerald-50">
                                <template x-if="p.photo">
                                    <img loading="lazy" alt="" :src="p.photo" class="absolute inset-0 size-full object-cover">
                                </template>
                                <template x-if="!p.photo">
                                    <span class="text-3xl font-black text-emerald-700" x-text="p.name.slice(0,2).toUpperCase()"></span>
                                </template>
                                <span x-show="p.track_stock" class="absolute left-2 top-2 rounded-lg bg-white/95 px-2 py-1 text-xs font-semibold"
                                      x-text="remaining(p) <= 0 ? 'Habis' : 'Stok ' + (Number.isFinite(remaining(p)) ? remaining(p) : p.stock)"></span>
                            </div>
                            <div class="flex w-full flex-1 flex-col p-3">
                                <span x-show="p.kind !== 'product'" class="mb-1 text-xs font-semibold text-emerald-700" x-text="p.kind_label + (p.flexible_price ? ' · Fleksibel' : '')"></span>
                                <strong class="mb-2 text-sm leading-snug wrap-anywhere sm:text-base" x-text="p.name"></strong>
                                <div class="mt-auto flex items-center justify-between gap-1 text-emerald-700">
                                    <span class="min-w-0 text-sm font-bold wrap-anywhere" x-text="money(p.price)"></span>
                                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-emerald-50 group-hover:bg-emerald-700 group-hover:text-white">
                                        <x-icon name="plus" class="size-5"/>
                                    </span>
                                </div>
                            </div>
                        </button>
                    </template>
                </div>
                <div x-show="!results.length" class="card p-8 text-center text-sm text-slate-600">
                    @if(count($config['products']))
                        Tidak ada produk yang cocok.
                        <button type="button" class="mt-2 block w-full font-semibold text-emerald-700" @click="category=''; search=''">Tampilkan semua</button>
                    @else
                        Belum ada produk yang siap dijual.
                        @if(auth()->user()->role === 'owner')
                            <a class="mt-2 block font-semibold text-emerald-700" href="{{ route('products.index') }}">Kelola produk</a>
                        @endif
                    @endif
                </div>
            </section>
            <div x-show="count && !cartOpen" class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white p-4 lg:hidden">
                <button type="button" class="btn w-full justify-between!" @click="cartOpen = true">
                    <span class="flex items-center gap-2"><x-icon name="shopping-bag" class="size-5"/> Pesanan (<span x-text="count"></span>)</span>
                    <span x-text="money(total)"></span>
                </button>
            </div>
            @include('sales.cart')
            @include('sales.options')
            @include('sales.payment')
        </div>
    @endif
</x-layout>
