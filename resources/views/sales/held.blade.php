<div x-cloak x-show="storageError" class="fixed inset-0 z-[110] grid place-items-center bg-slate-950/50 p-4">
    <section class="card max-w-sm space-y-4 p-5" role="alert">
        <h2 class="text-lg font-bold">Periksa draf pesanan</h2>
        <p x-text="storageError"></p>
        <button type="button" class="btn min-h-12 w-full" @click="location.reload()">Muat ulang</button>
        <a href="{{ route('sales.index') }}" class="btn-secondary min-h-12 w-full">Riwayat transaksi</a>
    </section>
</div>
<p role="status" x-cloak x-show="draftNotice" x-text="draftNotice"
   class="pointer-events-none fixed inset-x-0 top-20 z-[80] mx-auto w-fit rounded-full bg-emerald-800 px-5 py-3 font-semibold text-white shadow-lg"></p>

<dialog x-ref="hold" @cancel="if (busy) $event.preventDefault()" aria-labelledby="hold-title" class="m-auto w-[min(420px,94vw)] rounded-2xl bg-white p-5 text-slate-900 backdrop:bg-slate-950/50">
    <form @submit.prevent="changeOrder('hold')" class="space-y-4">
        <h2 id="hold-title" class="text-lg font-bold">Tahan pesanan</h2>
        <p class="text-sm text-slate-600">Hanya tersedia di perangkat ini selama sif yang sama. Stok belum dicadangkan.</p>
        <label class="label">Penanda (opsional)
            <input x-ref="holdLabel" class="input mt-1" placeholder="Contoh: Meja 4" maxlength="40" autocomplete="off" x-model="holdLabel">
        </label>
        <p role="alert" class="text-sm text-rose-700" x-show="held.length >= 20">Batas 20 pesanan tercapai. Lanjutkan atau hapus salah satu.</p>
        <p role="alert" class="text-sm text-rose-700" x-show="storageError" x-text="storageError"></p>
        <div class="flex flex-wrap gap-2">
            <button class="btn-secondary min-h-12" type="button" :disabled="busy" @click="$refs.hold.close()">Batal</button>
            <button class="btn min-h-12 flex-1" type="submit" :disabled="busy || !ready || held.length >= 20">Simpan pesanan</button>
        </div>
    </form>
</dialog>

<dialog x-ref="held" @cancel="if (busy) $event.preventDefault()" aria-labelledby="held-title" class="m-auto max-h-[88dvh] w-[min(480px,94vw)] rounded-2xl bg-white p-5 text-slate-900 backdrop:bg-slate-950/50">
    <header class="flex items-center justify-between">
        <h2 id="held-title" class="text-lg font-bold">Pesanan tertahan</h2>
        <button type="button" class="grid size-12 place-items-center" aria-label="Tutup" :disabled="busy" @click="$refs.held.close()"><x-icon name="x" class="size-5"/></button>
    </header>
    <p class="py-4 text-sm text-slate-600" x-show="!held.length">Belum ada pesanan tertahan di sif ini.</p>
    <p class="mb-4 text-sm text-slate-600" x-show="held.length && count">Pesanan saat ini akan ditahan saat Anda melanjutkan pesanan lain.</p>
    <p role="alert" class="text-sm text-rose-700" x-show="storageError" x-text="storageError"></p>
    <template x-for="draft in held" :key="draft.id">
        <article class="space-y-2 border-t py-3">
            <div class="flex flex-wrap justify-between gap-2 font-bold">
                <h3 class="break-all" x-text="draft.label"></h3>
                <span x-text="money(draft.total)"></span>
            </div>
            <p class="line-clamp-2 text-sm text-slate-600" x-text="draft.time + ' WIB · ' + draft.count + ' item · ' + draft.cart.map(line => line.product.name).join(', ')"></p>
            <div class="flex gap-2">
                <button type="button" class="min-h-12 px-4 font-semibold text-rose-700" :disabled="busy || !ready" @click="changeOrder('delete', draft.id)">Hapus</button>
                <button type="button" class="btn min-h-12 flex-1" :disabled="busy || !ready" @click="changeOrder('resume', draft.id)">Lanjutkan</button>
            </div>
        </article>
    </template>
</dialog>

<dialog x-ref="review" aria-labelledby="review-title" class="m-auto max-h-[88dvh] w-[min(480px,94vw)] rounded-2xl bg-white p-5 text-slate-900 backdrop:bg-slate-950/50">
    <h2 id="review-title" class="mb-4 text-lg font-bold">Perubahan katalog</h2>
    <template x-for="(line, i) in cart" :key="i">
        <article class="space-y-3 border-t py-4" x-show="line.stale">
            <strong x-text="line.product.name"></strong>
            <p class="text-sm" x-text="changeSummary(line)"></p>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="min-h-12 px-4 font-semibold text-rose-700" @click="removeChanged(i)">Hapus item</button>
                <button type="button" class="btn min-h-12 flex-1" x-show="line.stale && newPrice(line) !== null" @click="acceptPrice(line)">Terima perubahan</button>
            </div>
        </article>
    </template>
    <button type="button" class="btn-secondary min-h-12 w-full" @click="$refs.review.close()">Kembali ke pesanan</button>
</dialog>
