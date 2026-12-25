<section :inert="!ready || !!pending" :class="cartOpen ? 'pos-sheet-open flex' : 'hidden'"
         @keydown.escape.window="if (!$event.target.closest('dialog')) cartOpen = false"
         class="pos-cart card fixed inset-0 z-40 min-w-0 flex-col overflow-y-auto max-lg:rounded-none! lg:sticky lg:top-20 lg:z-auto lg:flex lg:h-[calc(100dvh-6rem)]">
    <div class="flex shrink-0 items-center justify-between gap-1 border-b px-4 py-2">
        <h2 class="flex items-center gap-2 text-base font-extrabold">
            <x-icon name="shopping-bag" class="size-5 text-emerald-700"/> Pesanan
            <span class="badge bg-emerald-50 text-emerald-800" x-text="count"></span>
        </h2>
        <button type="button" class="ml-auto grid size-12 place-items-center text-rose-700" x-show="count"
                aria-label="Kosongkan pesanan" title="Kosongkan pesanan" @click="if (confirm('Kosongkan semua isi pesanan?')) clearCart()">
            <x-icon name="trash-2" class="size-5"/>
        </button>
        <button type="button" class="grid size-12 place-items-center lg:hidden" @click="cartOpen = false" aria-label="Kembali ke menu"><x-icon name="x" class="size-5"/></button>
    </div>
    <div x-show="!cart.length" class="m-auto px-4 py-8 text-center">
        <div class="mx-auto grid size-16 place-items-center rounded-full bg-emerald-50 text-emerald-700"><x-icon name="shopping-basket" class="size-8"/></div>
        <p class="mt-4 font-bold">Pesanan masih kosong</p>
        <p class="mt-1 text-sm text-slate-500">Pilih produk untuk memulai.</p>
        <button type="button" x-show="held.length" class="btn-secondary mt-4 min-h-12!" @click="showHeld()">Buka pesanan tersimpan</button>
    </div>
    <div x-show="cart.length" class="min-h-32 flex-1 divide-y divide-slate-100 overflow-y-auto px-4">
        <template x-for="(line, i) in cart" :key="i">
            <div class="py-3">
                <div class="flex flex-wrap justify-between gap-x-1 font-bold">
                    <span class="wrap-anywhere" x-text="line.product.name"></span>
                    <span x-text="money(price(line) * line.quantity)"></span>
                </div>
                <p class="mt-0.5 text-xs leading-relaxed wrap-anywhere text-slate-600" x-text="description(line)"></p>
                <div class="mt-2 flex flex-wrap items-center justify-between gap-x-2">
                    <button type="button" class="flex min-h-12 items-center gap-1 text-xs font-semibold text-emerald-700" @click="choose(line.product, i)">
                        <x-icon name="pencil" class="size-4"/>
                        <span x-text="line.stale ? 'Pilih ulang' : line.product.flexible_price ? 'Ubah harga' : 'Catatan'"></span>
                    </button>
                    <div class="flex items-center gap-1">
                        <button type="button" class="grid size-12 place-items-center rounded-xl border border-slate-200" aria-label="Kurangi jumlah" @click="reduce(i)"><x-icon name="minus" class="size-5"/></button>
                        <span class="min-w-8 text-center text-base font-bold" x-text="line.quantity"></span>
                        <button type="button" class="grid size-12 place-items-center rounded-xl bg-emerald-50 text-emerald-800 disabled:opacity-50" aria-label="Tambah jumlah"
                                :disabled="line.stale || line.quantity >= 999 || remaining(line.product) <= 0" @click="line.quantity++"><x-icon name="plus" class="size-5"/></button>
                    </div>
                </div>
            </div>
        </template>
    </div>
    <div class="pos-safe-bottom shrink-0 space-y-3 border-t border-dashed px-4 pt-3 text-sm">
        <button type="button" x-show="stale" class="btn-secondary w-full" @click="reviewChanges()">Tinjau perubahan</button>
        <div x-show="count" class="grid grid-cols-2 gap-2">
            <button type="button" class="btn-secondary min-h-12! px-1! text-xs!" @click="hold()" :disabled="!count || !!pending || busy || !ready">
                <x-icon name="pause" class="size-4"/> Tahan pesanan
            </button>
            <button type="button" class="btn-secondary min-h-12! px-1!" :aria-expanded="moreOpen" aria-controls="pos-more" @click="moreOpen = !moreOpen">
                <x-icon name="ellipsis" class="size-5"/> Lainnya
            </button>
        </div>
        <div id="pos-more" x-show="moreOpen && count" class="space-y-2">
            <div x-show="!directSale" class="grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1">
                @foreach(['dine_in' => 'Makan di tempat', 'takeaway' => 'Bawa pulang'] as $key => $label)
                    <button type="button" class="min-h-12 rounded-lg text-sm font-semibold"
                            :class="orderType === '{{ $key }}' ? 'bg-white text-emerald-800 shadow-sm' : 'text-slate-500'"
                            :aria-pressed="orderType === '{{ $key }}'" @click="orderType = '{{ $key }}'">{{ $label }}</button>
                @endforeach
            </div>
            <label class="flex items-center justify-between gap-3 text-slate-600">Diskon (Rp)
                <input type="number" inputmode="numeric" x-model.number="discount" min="0" :max="Math.max(0,subtotal-1)"
                       class="input min-h-12! max-w-36 text-right" placeholder="0" @focus="$el.select()">
            </label>
        </div>
        <div x-show="count" class="flex flex-wrap justify-between gap-1 text-xs font-semibold text-slate-600">
            <span x-text="directSale ? 'Transaksi langsung' : orderType === 'takeaway' ? 'Bawa pulang' : 'Makan di tempat'"></span>
            <span x-show="discount > 0" x-text="'Diskon ' + money(discount)"></span>
        </div>
        <p x-show="count && (total <= 0 || discount < 0 || !Number.isInteger(total))" class="text-xs text-rose-700">Diskon harus dalam rupiah utuh dan kurang dari subtotal.</p>
        <p x-show="total > 999999999999" class="text-xs text-rose-700">Nilai terlalu besar. Pisahkan pesanan.</p>
        <button type="button" class="btn min-h-14! w-full justify-between! text-base!" @click="payment" :disabled="checkoutDisabled()">
            <span x-text="offline ? 'Tanpa koneksi' : 'Bayar'"></span><span x-text="money(total)"></span>
        </button>
    </div>
</section>
