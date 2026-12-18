<dialog x-ref="pay" aria-labelledby="payment-title" @cancel="if (pending) $event.preventDefault()"
        class="m-auto max-h-[92dvh] w-[min(430px,94vw)] rounded-2xl bg-white p-5 text-slate-900 shadow-xl backdrop:bg-slate-950/50">
    <form @submit.prevent="submit" class="space-y-5">
        <header class="flex items-center justify-between">
            <h2 id="payment-title" class="text-lg font-bold">Pembayaran</h2>
            <button type="button" class="p-1" aria-label="Tutup" x-show="!pending" @click="$refs.pay.close()"><x-icon name="x" class="size-5"/></button>
        </header>
        <div class="rounded-xl bg-emerald-50 p-4 text-center text-emerald-900">
            <p class="text-sm">Total&nbsp;<span x-text="count"></span>&nbsp;item</p>
            <p x-text="money(total)" class="mt-1 text-2xl font-bold"></p>
        </div>
        <fieldset class="space-y-5" :disabled="!!pending">
            <div class="grid grid-cols-2 gap-2">
                @foreach(['cash' => ['banknote','Tunai'], 'qris' => ['qr-code','QRIS']] as $key => [$icon,$label])
                    <button type="button" @click="method='{{ $key }}'; confirmed=false" :aria-pressed="method === '{{ $key }}'"
                            class="flex min-h-12 items-center justify-center gap-2 rounded-xl border text-sm font-semibold"
                            :class="method === '{{ $key }}' ? 'bg-emerald-50 border-emerald-600 text-emerald-800' : 'border-slate-200'">
                        <x-icon :name="$icon" class="size-5"/> {{ $label }}
                    </button>
                @endforeach
            </div>
            <div x-show="method === 'cash'">
                <label class="label">Uang diterima (Rp)
                    <input type="number" min="0" max="999999999999" inputmode="numeric" x-ref="tender"
                           :disabled="method !== 'cash'" class="input mt-1 text-lg!" x-model.number="paid" placeholder="0">
                </label>
                <div class="mt-2 flex flex-wrap gap-2">
                    <template x-for="amount in [total, ...tenders]" :key="amount">
                        <button type="button" class="rounded-lg bg-slate-100 px-3 py-2.5 text-sm font-medium hover:bg-slate-200"
                                @click="paid = amount" x-text="amount === total ? 'Uang pas' : money(amount)"></button>
                    </template>
                </div>
                <div class="mt-5 flex justify-between font-semibold">
                    <span x-text="paid && paid < total ? 'Kurang' : 'Kembalian'"></span>
                    <span :class="paid && paid < total ? 'text-rose-700' : 'text-emerald-700'" x-text="money(paid ? Math.abs(paid - total) : 0)"></span>
                </div>
            </div>
            <div x-show="method === 'qris'" class="space-y-4 text-sm">
                <p class="text-slate-600">Minta pelanggan memindai QRIS usaha Anda. Periksa mutasi di aplikasi pembayaran. Verifikasi dilakukan secara manual.</p>
                <label class="flex items-start gap-3 font-semibold"><input class="size-5 shrink-0 accent-emerald-700" type="checkbox" x-model="confirmed">
                    <span>QRIS manual · Saya sudah memeriksa dan menerima <span x-text="money(total)"></span> melalui QRIS.</span>
                </label>
            </div>
        </fieldset>
        <p role="alert" class="text-sm text-rose-700" x-show="error || offline" x-text="offline ? 'Perlu koneksi internet untuk menyelesaikan pembayaran.' : error"></p>
        <button type="button" class="btn-secondary w-full" x-show="error && !pending && !busy" @click="location.reload()">Muat ulang katalog dan sif</button>
        <button type="submit" class="btn min-h-12 w-full" :disabled="busy || !payable || offline"
                x-text="busy ? 'Mencatat…' : (pending ? 'Coba lagi' : 'Selesaikan pembayaran')"></button>
        <button class="btn-secondary w-full" type="button" x-show="pending && !busy" @click="checkPayment">Cek status pembayaran</button>
        <a href="{{ route('sales.index') }}" class="btn-secondary w-full" x-show="pending && !busy">Periksa riwayat transaksi</a>
    </form>
</dialog>
