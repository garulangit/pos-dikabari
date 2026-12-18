<section class="card fixed inset-0 z-40 min-w-0 flex-col overflow-y-auto max-lg:rounded-none! lg:sticky lg:top-20 lg:z-auto lg:flex lg:max-h-[calc(100dvh-6rem)]"
         :class="cartOpen ? 'flex' : 'hidden'">
    <div class="p-4">
        <div class="flex items-center justify-between gap-2">
            <h2 class="flex items-center gap-2 text-lg font-bold">
                <x-icon name="shopping-bag" class="size-5 text-emerald-700"/> Pesanan
                <span class="badge bg-emerald-50 text-emerald-800" x-text="count"></span>
            </h2>
            <button type="button" class="ml-auto p-1 text-xs font-semibold text-rose-700" x-show="count"
                    @click="if (confirm('Kosongkan semua isi pesanan?')) clearCart()">Kosongkan</button>
            <button type="button" class="grid size-10 place-items-center lg:hidden" @click="cartOpen = false" aria-label="Kembali ke menu"><x-icon name="x" class="size-5"/></button>
        </div>
        <p x-show="directSale" class="mt-3 text-sm text-slate-600">Transaksi langsung</p>
        <div x-show="!directSale" class="mt-4 grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1">
            @foreach(['dine_in' => 'Makan di tempat', 'takeaway' => 'Bawa pulang'] as $key => $label)
                <button type="button" class="min-h-10 rounded-lg text-sm font-semibold"
                        :class="orderType === '{{ $key }}' ? 'bg-white text-emerald-800 shadow-sm' : 'text-slate-500'"
                        :aria-pressed="orderType === '{{ $key }}'" @click="orderType = '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>
    </div>
    <div x-show="!cart.length" class="px-4 py-12 text-center">
        <div class="mx-auto grid size-14 place-items-center rounded-full bg-slate-50 text-slate-400"><x-icon name="shopping-basket" class="size-7"/></div>
        <p class="mt-4 font-semibold">Pesanan masih kosong</p>
        <p class="mt-1 text-sm text-slate-500">Pilih produk untuk memulai.</p>
    </div>
    <div x-show="cart.length" class="min-h-32 flex-1 divide-y divide-slate-100 overflow-y-auto px-4">
        <template x-for="(line, i) in cart" :key="i">
            <div class="flex gap-3 py-3">
                <template x-if="line.product.photo"><img alt="" :src="line.product.photo" class="size-12 shrink-0 rounded-xl object-cover"></template>
                <div class="min-w-0 flex-1 text-sm">
                    <div class="flex flex-wrap justify-between gap-x-1 font-bold">
                        <span class="wrap-anywhere" x-text="line.product.name + (line.stale ? ' · Pilih ulang' : '')"></span>
                        <span x-text="money(price(line) * line.quantity)"></span>
                    </div>
                    <p class="mt-0.5 text-xs leading-relaxed wrap-anywhere text-slate-600" x-text="description(line)"></p>
                    <div class="mt-2 flex items-center justify-between">
                        <button class="flex items-center gap-1 py-2 text-xs font-semibold text-emerald-700" @click="choose(line.product, i)">
                            <x-icon name="pencil" class="size-3.5"/> <span x-text="line.product.flexible_price ? 'Ubah harga' : 'Catatan'"></span>
                        </button>
                        <div class="flex items-center gap-1">
                            <button type="button" class="grid size-11 place-items-center rounded-xl border border-slate-200" aria-label="Kurangi jumlah" @click="reduce(i)"><x-icon name="minus" class="size-4"/></button>
                            <span class="min-w-7 text-center font-semibold" x-text="line.quantity"></span>
                            <button type="button" class="grid size-11 place-items-center rounded-xl bg-emerald-50 text-emerald-800 disabled:opacity-50" aria-label="Tambah jumlah"
                                    :disabled="line.quantity >= 999 || remaining(line.product) <= 0" @click="line.quantity++"><x-icon name="plus" class="size-4"/></button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
    <div class="space-y-3 border-t border-dashed border-slate-200 p-4 text-sm">
        <div class="flex justify-between text-slate-600"><span>Subtotal</span><span class="font-semibold" x-text="money(subtotal)"></span></div>
        <label class="flex items-center justify-between gap-3 text-slate-600">Diskon (Rp)
            <input type="number" inputmode="numeric" x-model.number="discount" min="0" :max="Math.max(0,subtotal-1)"
                   class="input max-w-36 py-1.5! text-right" placeholder="0" @focus="$el.select()">
        </label>
        <p x-show="count && (total <= 0 || discount < 0 || !Number.isInteger(total))" class="text-xs text-rose-700">Diskon harus dalam rupiah utuh dan kurang dari subtotal.</p>
        <p x-show="total > 999999999999" class="text-xs text-rose-700">Nilai terlalu besar. Pisahkan pesanan.</p>
        <button type="button" class="btn min-h-12 w-full justify-between! text-base!" @click="payment"
                :disabled="stale || !count || total <= 0 || total > 999999999999 || discount < 0 || !Number.isInteger(total) || offline">
            <span x-text="offline ? 'Tanpa koneksi' : 'Bayar'"></span><span x-text="money(total)"></span>
        </button>
    </div>
</section>
