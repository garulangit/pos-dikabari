<dialog x-ref="details" aria-labelledby="options-title" class="m-auto max-h-[92dvh] w-[min(460px,94vw)] rounded-2xl bg-white text-slate-900 shadow-xl backdrop:bg-slate-950/50">
    <template x-if="entry">
        <form @submit.prevent="save">
            <div class="flex items-start justify-between gap-4 px-5 pt-5">
                <h2 id="options-title" class="text-lg font-bold wrap-anywhere" x-text="entry.product.name"></h2>
                <button type="button" class="grid size-12 place-items-center" aria-label="Tutup" @click="$refs.details.close()"><x-icon name="x" class="size-5"/></button>
            </div>
            <div class="space-y-4 p-5">
                <p x-show="entry.product.description" class="text-sm wrap-anywhere text-slate-600" x-text="entry.product.description"></p>
                <template x-if="entry.product.flexible_price">
                    <div class="rounded-xl bg-emerald-50 p-3">
                        <label class="label">Harga jasa per unit (Rp)
                            <input type="number" inputmode="numeric" required min="1" max="999999999"
                                   x-model.number="entry.servicePrice" class="input mt-1" @focus="$el.select()">
                        </label>
                        <p class="mt-1 text-xs text-emerald-800">Harga acuan <span x-text="money(entry.product.price)"></span> sebelum tambahan.</p>
                    </div>
                </template>
                <fieldset x-show="entry.product.variants?.length">
                    <legend class="label">Varian</legend>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="(variant, v) in entry.product.variants ?? []" :key="v">
                            <button type="button" class="min-h-12 rounded-xl border px-3 text-sm font-medium wrap-anywhere"
                                    :class="entry.variant === v ? 'bg-emerald-50 border-emerald-600 text-emerald-800' : 'border-slate-200'"
                                    :aria-pressed="entry.variant === v" @click="entry.variant = v"
                                    x-text="variant.name + (variant.price ? ' +' + money(variant.price) : '')"></button>
                        </template>
                    </div>
                </fieldset>
                <template x-for="(group, g) in entry.product.modifiers ?? []" :key="g">
                    <fieldset>
                        <legend class="label wrap-anywhere"><span x-text="group.name"></span>
                            <span class="text-xs font-normal text-slate-500" x-text="group.multiple ? ' · Boleh lebih dari satu' : ' · Opsional'"></span>
                        </legend>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="(option, o) in group.options" :key="o">
                                <button type="button" class="min-h-12 rounded-xl border px-3 text-sm font-medium wrap-anywhere"
                                        :class="selected(g, o) ? 'bg-emerald-50 border-emerald-600 text-emerald-800' : 'border-slate-200'"
                                        :aria-pressed="selected(g, o)" @click="toggle(g, o)"
                                        x-text="option.name + (option.price ? ' +' + money(option.price) : '')"></button>
                            </template>
                        </div>
                    </fieldset>
                </template>
                <label class="label">Catatan
                    <input type="text" maxlength="150" x-model="entry.note" class="input mt-1" :placeholder="entry.product.kind === 'product' ? 'Misalnya, pisahkan saus' : 'Catatan tambahan'">
                </label>
            </div>
            <div class="sticky bottom-0 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-white p-5">
                <div class="flex items-center gap-2">
                    <button type="button" class="grid size-12 place-items-center rounded-xl border border-slate-200" aria-label="Kurangi jumlah" :disabled="entry.quantity === 1" @click="entry.quantity--"><x-icon name="minus" class="size-4"/></button>
                    <span class="min-w-7 text-center font-semibold" x-text="entry.quantity"></span>
                    <button type="button" class="grid size-12 place-items-center rounded-xl bg-emerald-50 text-emerald-800 disabled:opacity-50" aria-label="Tambah jumlah"
                            :disabled="entry.quantity >= Math.min(999, remaining(entry.product, editing))" @click="entry.quantity++"><x-icon name="plus" class="size-4"/></button>
                </div>
                <button type="submit" class="btn min-h-12! grow"><span x-text="editing === null ? 'Tambah' : 'Simpan'"></span> · <span x-text="money(price(entry) * entry.quantity)"></span></button>
            </div>
        </form>
    </template>
</dialog>
