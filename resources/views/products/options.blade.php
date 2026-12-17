@php
    // Retain well-formed parts of the input after validation errors.
    $rows = static fn ($input) => is_array($input) ? array_values(array_filter($input, 'is_array')) : [];
    $name = static fn ($item) => is_string($item['name'] ?? null) ? $item['name'] : '';
    $choice = static fn ($item) => ['name' => $name($item), 'price' => is_numeric($item['price'] ?? null) ? $item['price'] : 0];
    $choices = static fn ($input) => array_map($choice, $rows($input));
    $submitted = session()->hasOldInput('name');
    $variants = $choices($submitted ? old('variants') : $product->variants);
    $groups = array_map(static fn ($group) => [
        'name' => $name($group),
        'multiple' => (bool) ($group['multiple'] ?? false),
        'options' => $choices($group['options'] ?? []),
    ], $rows($submitted ? old('modifiers') : $product->modifiers));
@endphp
<section class="card space-y-4 p-5 sm:p-6" x-data="{
    variants: {{ Js::from($variants) }},
    groups: {{ Js::from($groups) }},
    choice(name = '') { return { name, price: 0 } },
    add(name = '', options = [''], multiple = false) {
        this.groups.push({ name, multiple, options: options.map(item => this.choice(item)) })
    }
}">
    <div>
        <h2 class="text-lg font-bold">Varian dan pilihan tambahan</h2>
        <p class="mt-1 text-sm text-slate-500">Harga di bawah ini ditambahkan ke harga jual. Isi 0 jika tidak ada biaya tambahan. Semua pilihan memakai harga modal yang sama.</p>
        @if(auth()->user()->merchant->repairs_enabled)
            <p class="mt-2 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Untuk penawaran di tiket servis, kosongkan varian dan pilihan tambahan. Buat item terpisah bila harganya berbeda.</p>
        @endif
    </div>
    <div>
        <h3 class="font-semibold">Varian</h3>
        <p class="mt-1 text-sm text-slate-500">Jika ada varian, kasir wajib memilih satu.</p>
    </div>
    <div class="space-y-2" x-show="variants.length">
        <div class="grid grid-cols-[minmax(0,1fr)_minmax(6rem,35%)_2.5rem] gap-2 text-xs font-semibold text-slate-500">
            <span>Nama varian</span><span>Tambahan (Rp)</span>
        </div>
        <template x-for="(item, i) in variants" :key="i">
            <div class="grid grid-cols-[minmax(0,1fr)_minmax(6rem,35%)_2.5rem] gap-2">
                <input class="input" aria-label="Nama varian" required maxlength="40" :placeholder="kind === 'service' ? 'Ekspres' : 'Besar'" :name="'variants[' + i + '][name]'" x-model="item.name">
                <input class="input" aria-label="Tambahan harga varian" type="number" inputmode="numeric" required min="0" max="9999999" :name="'variants[' + i + '][price]'" x-model="item.price">
                <button type="button" class="grid place-items-center rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-700" aria-label="Hapus varian" @click="variants.splice(i, 1)"><x-icon name="x" class="size-5"/></button>
            </div>
        </template>
    </div>
    <div class="flex flex-wrap gap-2" x-show="variants.length < 12">
        <button type="button" class="btn-secondary" @click="variants.push(choice())">+ Varian</button>
        <button type="button" class="btn-secondary" x-show="!variants.length && kind !== 'service'" @click="variants = [choice('Reguler'), choice('Besar')]">+ Ukuran</button>
        <button type="button" class="btn-secondary" x-show="!variants.length && kind === 'service'" @click="variants = [choice('Reguler'), choice('Ekspres')]">+ Kecepatan layanan</button>
    </div>
    <div class="border-t border-slate-100 pt-4">
        <h3 class="font-semibold">Grup pilihan</h3>
        <p class="mt-1 text-sm text-slate-500">Kasir bisa melewati pilihan tambahan. Gunakan contoh berikut atau buat grup sendiri.</p>
    </div>
    <template x-for="(group, g) in groups" :key="g">
        <fieldset class="min-w-0 space-y-3 rounded-xl bg-slate-50 p-3">
            <div class="flex items-center gap-2">
                <input class="input min-w-0" aria-label="Nama grup" required placeholder="Nama grup" maxlength="40" :name="'modifiers[' + g + '][name]'" x-model="group.name">
                <button type="button" class="flex h-11 shrink-0 items-center gap-2 px-2 text-sm font-semibold text-rose-700" @click="groups.splice(g, 1)" aria-label="Hapus grup"><x-icon name="trash-2" class="size-4"/><span class="hidden sm:inline">Hapus grup</span></button>
            </div>
            <label class="flex cursor-pointer items-center gap-2 text-sm">
                <input type="hidden" :name="'modifiers[' + g + '][multiple]'" :value="group.multiple ? '1' : '0'">
                <input type="checkbox" class="size-5 accent-emerald-600" x-model="group.multiple"> Boleh pilih lebih dari satu
            </label>
            <div class="grid grid-cols-[minmax(0,1fr)_minmax(6rem,35%)_2.5rem] gap-2 text-xs font-semibold text-slate-500">
                <span>Nama pilihan</span><span>Tambahan (Rp)</span>
            </div>
            <template x-for="(item, i) in group.options" :key="i">
                <div class="grid grid-cols-[minmax(0,1fr)_minmax(6rem,35%)_2.5rem] gap-2">
                    <input class="input" required maxlength="40" aria-label="Nama pilihan" :placeholder="kind === 'product' ? 'Boba' : 'Pemasangan'" :name="'modifiers[' + g + '][options][' + i + '][name]'" x-model="item.name">
                    <input class="input" required type="number" inputmode="numeric" min="0" max="9999999" aria-label="Tambahan harga pilihan" :name="'modifiers[' + g + '][options][' + i + '][price]'" x-model="item.price">
                    <button type="button" x-show="group.options.length > 1" class="grid place-items-center rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-700" aria-label="Hapus pilihan" @click="group.options.splice(i, 1)"><x-icon name="x" class="size-5"/></button>
                </div>
            </template>
            <button type="button" class="py-2 text-sm font-semibold text-emerald-700" x-show="group.options.length < 12" @click="group.options.push(choice())">+ Pilihan</button>
        </fieldset>
    </template>
    <div class="flex flex-wrap gap-2" x-show="groups.length < 8">
        <button type="button" class="btn-secondary" @click="add('Gula', ['Normal', 'Sedikit', 'Tanpa gula'])" x-show="kind === 'product' && !groups.some(g => g.name === 'Gula')">+ Gula</button>
        <button type="button" class="btn-secondary" @click="add('Es', ['Normal', 'Sedikit', 'Tanpa es'])" x-show="kind === 'product' && !groups.some(g => g.name === 'Es')">+ Es</button>
        <button type="button" class="btn-secondary" @click="add('Topping', ['Boba', 'Jeli'], true)" x-show="kind === 'product' && !groups.some(g => g.name === 'Topping')">+ Topping</button>
        <button type="button" class="btn-secondary" @click="add('Layanan', ['Antar', 'Jemput'], true)" x-show="kind !== 'product' && !groups.some(g => g.name === 'Layanan')">+ Layanan</button>
        <button type="button" class="btn-secondary" @click="add()">+ Grup baru</button>
    </div>
</section>
