<dialog x-ref="pay" aria-labelledby="payment-title" @cancel="if (pending || busy) $event.preventDefault()"
        class="m-auto max-h-[94dvh] w-[min(440px,95vw)] overflow-y-auto rounded-3xl bg-white text-slate-900 shadow-xl backdrop:bg-slate-950/60">
    <form @submit.prevent="submit">
        <header class="relative rounded-t-3xl bg-emerald-50 px-4 py-5 text-center text-emerald-900">
            <h2 id="payment-title" class="text-sm font-semibold">Total pembayaran · <span x-text="count"></span> item</h2>
            <p x-text="money(total)" class="mt-1 text-[clamp(1.25rem,7vw,2rem)] font-extrabold tracking-tight tabular-nums"></p>
            <button type="button" class="absolute top-0 right-0 grid size-12 place-items-center rounded-full"
                    aria-label="Tutup" x-show="!pending && !busy" @click="$refs.pay.close()">
                <x-icon name="x" class="size-5"/>
            </button>
        </header>

        <fieldset class="space-y-4 px-4 pt-4 sm:px-5" :disabled="!!pending || busy" x-show="!pending">
            <legend class="sr-only">Metode pembayaran</legend>
            <div class="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1">
                @foreach(['cash' => ['banknote','Tunai'], 'qris' => ['qr-code','QRIS']] as $key => [$icon,$label])
                    <button type="button" @click="method='{{ $key }}'; confirmed=false" :aria-pressed="method === '{{ $key }}'"
                            class="flex min-h-12 items-center justify-center gap-2 rounded-xl text-sm font-bold"
                            :class="method === '{{ $key }}' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-600'">
                        <x-icon :name="$icon" class="size-5"/> {{ $label }}
                    </button>
                @endforeach
            </div>

            <div x-show="method === 'cash'" class="space-y-3">
                <label class="label">Uang diterima (Rp)
                    <input type="number" min="0" max="999999999999" inputmode="numeric" x-ref="tender"
                           :disabled="method !== 'cash'" class="input mt-1 min-h-12 text-lg! tabular-nums"
                           x-model.number="paid" placeholder="0" @focus="$el.select()">
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <template x-for="amount in [total, ...tenders]" :key="amount">
                        <button type="button" class="min-h-12 rounded-xl border px-1 text-sm font-bold tabular-nums"
                                :class="paid === amount ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-slate-200 hover:bg-slate-50'"
                                :aria-pressed="paid === amount" @click="paid = amount"
                                x-text="amount === total ? 'Uang pas' : money(amount)"></button>
                    </template>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-1 pt-1 font-bold" aria-live="polite">
                    <span x-text="paid && paid < total ? 'Kurang' : 'Kembalian'"></span>
                    <span class="text-lg tabular-nums" :class="paid && paid < total ? 'text-rose-700' : 'text-emerald-700'"
                          x-text="money(paid ? Math.abs(paid - total) : 0)"></span>
                </div>
            </div>

            <section x-show="method === 'qris'" class="space-y-3 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-bold">QRIS manual</h3>
                    <span class="badge" role="status" :class="confirmed ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-900'"
                          x-text="confirmed ? 'Dikonfirmasi kasir' : 'Menunggu konfirmasi'"></span>
                </div>
                @if($qris = auth()->user()->merchant->qris_image)
                    <template x-if="method === 'qris' && !pending">
                        <div class="text-center" x-data="{ failed: false }">
                            <img src="{{ route('settings.qris', ['v' => hash('sha256', $qris)], false) }}"
                                 class="mx-auto size-[min(60vw,240px)] rounded-xl border object-contain p-2"
                                 style="background-color: white" alt="QRIS statis {{ auth()->user()->merchant->name }}"
                                 x-show="!failed" x-on:error="failed=true">
                            <p x-show="failed" role="alert" class="text-rose-700">QRIS gagal dimuat. Gunakan kode cetak milik usaha atau muat ulang kasir.</p>
                            <p x-show="!failed" class="mt-2 text-slate-600">Pindai kode, lalu masukkan <strong x-text="money(total)"></strong>.</p>
                        </div>
                    </template>
                @else
                    <p class="text-slate-600">Minta pelanggan memindai QRIS cetak usaha dan memasukkan nominal sesuai total.</p>
                @endif
                <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl bg-slate-100 p-3 font-semibold">
                    <input class="size-6 shrink-0 accent-emerald-700" type="checkbox" x-model="confirmed">
                    <span>Saya sudah memeriksa mutasi dan menerima <span x-text="money(total)"></span> di aplikasi penyedia QRIS.</span>
                </label>
            </section>
        </fieldset>

        <div class="space-y-3 p-4 sm:p-5">
            <p x-show="pending && !busy" class="rounded-xl bg-amber-50 p-3 text-sm font-semibold text-amber-900">
                Periksa status sebelum mencoba lagi. Jangan terima pembayaran kedua.
            </p>
            <p role="alert" class="text-sm text-rose-700" x-show="storageError || error || offline"
               x-text="storageError || (offline ? 'Perlu koneksi internet untuk menyelesaikan pembayaran.' : error)"></p>
            <button type="button" class="btn-secondary min-h-12 w-full" x-show="!busy && (sessionExpired || (error && !pending))"
                    @click="location.reload()" x-text="sessionExpired ? 'Muat ulang sesi' : 'Muat ulang katalog dan sif'"></button>
            <button class="btn min-h-12 w-full" type="button" x-show="pending && !busy && !sessionExpired"
                    :disabled="offline" @click="checkPayment">Cek status pembayaran</button>
            <button type="submit" class="min-h-12 w-full" :class="pending && !busy ? 'btn-secondary' : 'btn'"
                    :disabled="busy || !payable || offline || !!storageError || sessionExpired"
                    x-text="busy ? 'Memproses…' : (pending ? 'Coba lagi' : 'Selesaikan pembayaran')"></button>
            <a href="{{ route('sales.index') }}" class="flex min-h-12 items-center justify-center text-sm font-bold text-emerald-700"
               x-show="pending && !busy">Periksa riwayat transaksi</a>
        </div>
    </form>
</dialog>
