@php
    $value = fn ($field, $fallback = null) => is_scalar($input = old($field, $fallback)) ? $input : null;
    $presets = [
        'Elektronik' => ["TV\nKulkas\nMesin cuci\nKipas angin", "Ukuran\nDaya listrik"],
        'HP dan laptop' => ["HP\nTablet\nLaptop\nKomputer", "Warna\nKapasitas penyimpanan"],
        'Bengkel motor' => ["Motor matik\nMotor bebek\nMotor sport", "Nomor polisi\nKilometer"],
        'Servis AC' => ["AC split\nAC portabel\nAC sentral", "Kapasitas AC\nLokasi unit"],
        'Reparasi jam' => ["Jam tangan\nJam dinding", "Jenis mesin\nBahan tali"],
        'Laundry' => ["Pakaian\nSepatu\nSelimut", "Berat\nJumlah potong"],
        'Jahit pakaian' => ["Kemeja\nCelana\nGaun", "Bahan\nUkuran"],
        'Jasa umum' => ["Barang\nLayanan", "Jumlah"],
    ];
    $slug = $merchant->repair_slug ?? trim(substr(Str::slug($merchant->name), 0, 48), '-');
@endphp
<form method="post" action="{{ route('settings.repairs') }}" class="space-y-5">
    @csrf @method('PUT')
    <section class="card flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
        <div class="min-w-0 flex-1 basis-64">
            <h2 class="text-lg font-bold">Modul servis</h2>
            <p class="mt-1 text-sm text-slate-600">Terima barang, kelola pekerjaan teknisi dan bagikan perkembangan servis kepada pelanggan.</p>
            @if($merchant->repairs_enabled)
                <a href="{{ route('tracking.index', $merchant->repair_slug) }}" class="mt-3 inline-flex max-w-full items-center gap-2 font-semibold text-emerald-700">
                    <x-icon name="external-link" class="size-4"/>
                    <span class="break-all">{{ route('tracking.index', $merchant->repair_slug) }}</span>
                </a>
            @endif
        </div>
        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border p-3 font-semibold has-checked:border-emerald-600 has-checked:bg-emerald-50">
            <input name="repairs_enabled" type="hidden" value="0">
            <input name="repairs_enabled" type="checkbox" value="1" @checked($value('repairs_enabled', $merchant->repairs_enabled))>
            Aktifkan servis
        </label>
        @if($merchant->repairs_enabled)
            <p class="w-full text-xs text-slate-500">Selesaikan semua tiket sebelum mematikan servis. Saat modul nonaktif, halaman pelacakan pelanggan juga tidak tersedia.</p>
        @endif
    </section>
    <div class="grid items-start gap-5 xl:grid-cols-2">
        <div class="min-w-0 space-y-5">
            <section class="card space-y-4 p-5 sm:p-6">
                <h2 class="flex items-center gap-2 text-base font-bold"><x-icon name="globe" class="size-5 text-emerald-700"/> Halaman pelacakan</h2>
                <div>
                    <label class="label" for="repair-slug">Alamat toko</label>
                    <div class="flex items-center gap-2">
                        <span class="text-slate-500">/cek/</span>
                        <input id="repair-slug" name="repair_slug" class="input lowercase read-only:bg-slate-50" value="{{ $repairHasTickets ? $slug : $value('repair_slug', $slug) }}" minlength="3" maxlength="48" placeholder="jaya-elektronik" @readonly($repairHasTickets) required>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">{{ $repairHasTickets ? 'Alamat dikunci agar kode QR di nota lama tetap berlaku.' : 'Gunakan 3–48 huruf, angka atau tanda hubung. Alamat dikunci setelah tiket pertama dibuat.' }}</p>
                </div>
                <label class="label">WhatsApp toko
                    <input type="tel" class="input mt-1" name="repair_phone" value="{{ $value('repair_phone', $merchant->repair_phone) }}" placeholder="081234567890" maxlength="16">
                </label>
                <p class="text-xs text-slate-500">Nama toko dapat dilihat publik. Kosongkan nomor untuk menyembunyikan tombol WhatsApp.</p>
                <label class="flex min-h-11 items-center gap-3 font-semibold">
                    <input name="repair_show_logo" type="hidden" value="0">
                    <input name="repair_show_logo" type="checkbox" value="1" @checked($value('repair_show_logo', $merchant->repair_show_logo))>
                    Tampilkan logo usaha di halaman publik
                </label>
                <fieldset>
                    <legend class="label">Nama tahap untuk pelanggan</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach($merchant->repairLabels() as $index => $label)
                            <label class="flex items-center gap-2">
                                <span class="grid size-6 shrink-0 place-items-center rounded-full bg-emerald-50 text-xs font-bold text-emerald-800">{{ $index + 1 }}</span>
                                <input class="input" name="repair_labels[]" value="{{ $value('repair_labels.'.$index, $label) }}" aria-label="Tahap {{ $index + 1 }}" required maxlength="32">
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <label class="label">Pesan WhatsApp
                    <textarea class="input mt-1" rows="3" name="repair_message" maxlength="500">{{ $value('repair_message', $merchant->repairMessage()) }}</textarea>
                </label>
                <p class="text-xs leading-relaxed text-slate-500">Gunakan <b>{nama}</b> dan <b>{nomor}</b> untuk nama pelanggan dan nomor tiket. Sertakan <b>{tautan}</b> untuk membuka pelacakan. Kosongkan untuk memakai pesan bawaan.</p>
            </section>
        </div>
        <div class="min-w-0 space-y-5">
            <section class="card space-y-4 p-5 sm:p-6">
                <h2 class="flex items-center gap-2 text-base font-bold"><x-icon name="ticket" class="size-5 text-emerald-700"/> Nota servis</h2>
                <div class="grid grid-cols-2 gap-3">
                    <label class="label">Awalan tiket
                        <input class="input mt-1 uppercase" name="repair_prefix" value="{{ $value('repair_prefix', $merchant->repair_prefix) }}" required maxlength="8">
                    </label>
                    <label class="label">Garansi (hari)
                        <input class="input mt-1" type="number" min="0" max="3650" name="repair_warranty_days" value="{{ $value('repair_warranty_days', $merchant->repair_warranty_days) }}" required>
                    </label>
                </div>
                <p class="text-xs text-slate-500">Nilai awal untuk tiket baru. Isi 0 untuk servis tanpa garansi.</p>
                <label class="label">Ketentuan servis
                    <textarea class="input mt-1" rows="3" name="repair_terms" maxlength="1000" placeholder="Bawa nota saat mengambil barang.">{{ $value('repair_terms', $merchant->repair_terms) }}</textarea>
                </label>
            </section>
            <section class="card space-y-4 p-5 sm:p-6" x-data="{ templates: {{ Js::from($presets) }}, selected: '' }">
                <h2 class="flex items-center gap-2 text-base font-bold"><x-icon name="clipboard-list" class="size-5 text-emerald-700"/> Formulir penerimaan</h2>
                <div class="flex flex-wrap items-end gap-2">
                    <label class="min-w-0 flex-1 basis-40 text-sm font-semibold text-slate-700">Contoh bidang usaha
                        <select class="input mt-1" x-model="selected">
                            <option value="">Pilih contoh</option>
                            @foreach($presets as $name => $_)
                                <option>{{ $name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn-secondary" type="button" x-bind:disabled="!selected" @click="$refs.categories.value = templates[selected][0]; $refs.fields.value = templates[selected][1]">Isi contoh</button>
                </div>
                <p class="text-xs text-slate-500">Isi contoh mengganti kedua daftar di bawah. Sesuaikan isi sebelum menyimpan, satu nama per baris.</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="label">Jenis barang
                        <textarea class="input mt-1" rows="4" name="repair_categories" x-ref="categories" maxlength="1600" placeholder="TV&#10;Kulkas">{{ $value('repair_categories', implode("\n", $merchant->repair_categories ?? [])) }}</textarea>
                        <span class="text-xs font-normal text-slate-500">Maksimal 30 jenis</span>
                    </label>
                    <label class="label">Kolom tambahan
                        <textarea class="input mt-1" rows="4" name="repair_fields" x-ref="fields" maxlength="550" placeholder="Warna&#10;Ukuran">{{ $value('repair_fields', implode("\n", $merchant->repair_fields ?? [])) }}</textarea>
                        <span class="text-xs font-normal text-slate-500">Maksimal 10 kolom</span>
                    </label>
                </div>
            </section>
        </div>
    </div>
    <button class="btn w-full sm:w-auto" type="submit"><x-icon name="check" class="size-4"/> Simpan pengaturan servis</button>
</form>
@if($technicians)
    <section class="card min-w-0 p-5 sm:p-6" id="teknisi">
        <h2 class="text-lg font-bold">Teknisi <span class="text-sm text-slate-500">({{ $technicians->total() }})</span></h2>
        <p class="mt-1 text-sm text-slate-600">Nama teknisi aktif bisa dipilih saat menerima barang. Teknisi tidak mendapat akun masuk dari daftar ini.</p>
        <form action="{{ route('settings.technicians.store') }}" method="post" class="my-4 flex flex-wrap items-end gap-2">
            @csrf
            <label class="min-w-0 flex-1 basis-48 text-sm font-semibold text-slate-700">Nama teknisi
                <input class="input mt-1" name="name" maxlength="80" required>
            </label>
            <button class="btn-secondary" type="submit"><x-icon name="plus" class="size-4"/> Tambah teknisi</button>
        </form>
        <div class="divide-y divide-slate-100">
            @foreach($technicians as $technician)
                <details class="group py-3">
                    <summary class="flex cursor-pointer list-none items-center gap-2 py-2">
                        <span class="min-w-0 flex-1 break-words font-semibold">{{ $technician->name }}</span>
                        <span @class(['badge', 'bg-emerald-50 text-emerald-800' => $technician->active, 'bg-slate-100 text-slate-600' => !$technician->active])>{{ $technician->active ? 'Aktif' : 'Nonaktif' }}</span>
                        <x-icon name="chevron-down" class="size-5 text-slate-500 group-open:rotate-180"/>
                    </summary>
                    <form action="{{ route('settings.technicians.update', $technician->id) }}" method="post" class="mt-2 flex flex-wrap items-center gap-3">
                        @csrf @method('PUT')
                        <input class="input min-w-0 flex-1 basis-48" aria-label="Ubah nama teknisi" name="name" maxlength="80" value="{{ $technician->name }}" required>
                        <label class="flex min-h-11 items-center gap-2 font-semibold">
                            <input type="hidden" name="active" value="0">
                            <input type="checkbox" name="active" value="1" @checked($technician->active)> Aktif
                        </label>
                        <button class="btn-secondary" type="submit">Simpan perubahan</button>
                    </form>
                </details>
            @endforeach
        </div>
        {{ $technicians->links() }}
    </section>
@endif
