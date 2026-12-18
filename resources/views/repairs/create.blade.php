<x-layout title="Terima servis">
    @php
        $value = fn ($field, $fallback = null) => is_scalar($input = old($field, $fallback)) ? $input : null;
    @endphp
    <a class="mb-5 inline-flex items-center gap-2 font-semibold text-emerald-700 hover:underline" href="{{ route('repairs.index') }}">
        <x-icon name="arrow-left" class="size-4"/> Daftar servis
    </a>
    <form method="post" action="{{ route('repairs.store') }}" enctype="multipart/form-data" autocomplete="off"
          class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_23rem]">
        @csrf
        <input type="hidden" name="intake_key" value="{{ $value('intake_key') ?: Str::uuid() }}">
        <div class="min-w-0 space-y-5">
            <section class="card space-y-4 p-5 sm:p-6" x-data="{ reuse: false }">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="flex items-center gap-2 text-lg font-bold"><x-icon name="circle-user-round" class="size-5 text-emerald-700"/> Pelanggan</h2>
                    <a href="{{ route('repairs.customers') }}" class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-emerald-700 hover:underline">
                        <x-icon name="user-round-search" class="size-4"/> {{ $customer ? 'Ganti pelanggan' : 'Cari pelanggan lama' }}
                    </a>
                </div>
                @if($customer)
                    <input type="hidden" name="customer_id" value="{{ $customer->id }}">
                    <div class="rounded-xl bg-slate-50 p-4 leading-relaxed wrap-anywhere">
                        <strong>{{ $customer->name }}</strong>
                        <p>+{{ $customer->phone }}</p>
                        @if($customer->address)<p class="text-slate-600">{{ $customer->address }}</p>@endif
                    </div>
                @else
                    @if($match)
                        <label class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">
                            <input type="checkbox" class="mt-0.5 shrink-0" name="customer_id" value="{{ $match->id }}" x-model="reuse">
                            <span class="wrap-anywhere">Gunakan data <strong>{{ $match->name }}</strong> (+{{ $match->phone }}) yang sudah terdaftar.</span>
                        </label>
                    @endif
                    <fieldset class="grid min-w-0 gap-4 sm:grid-cols-2" :disabled="reuse" x-show="!reuse">
                        <div>
                            <label class="label" for="name">Nama pelanggan</label>
                            <input class="input" name="name" id="name" maxlength="100" required value="{{ $value('name') }}" placeholder="Nama lengkap">
                        </div>
                        <div>
                            <label class="label" for="phone">Nomor WhatsApp</label>
                            <input class="input" name="phone" id="phone" type="tel" maxlength="22" required value="{{ $value('phone') }}" placeholder="081234567890">
                            <p class="mt-1.5 text-xs text-slate-500">Empat angka terakhir untuk cek status.</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="address">Alamat <span class="font-normal text-slate-500">(opsional)</span></label>
                            <textarea class="input" name="address" id="address" maxlength="500" rows="2">{{ $value('address') }}</textarea>
                        </div>
                    </fieldset>
                @endif
            </section>
            <section class="card space-y-4 p-5 sm:p-6">
                <h2 class="flex items-center gap-2 text-lg font-bold"><x-icon name="package-open" class="size-5 text-emerald-700"/> Barang yang diterima</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="device">Jenis barang</label>
                        <input class="input" name="device" id="device" required list="categories" maxlength="80" value="{{ $value('device') }}" placeholder="Contoh TV LED">
                        <datalist id="categories">
                            @foreach($merchant->repair_categories ?? [] as $category)
                                <option value="{{ $category }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="label" for="brand">Merek</label>
                        <input class="input" name="brand" id="brand" maxlength="80" value="{{ $value('brand') }}" placeholder="Contoh Samsung">
                    </div>
                    <div>
                        <label class="label" for="model">Model</label>
                        <input class="input" name="model" id="model" maxlength="100" value="{{ $value('model') }}">
                    </div>
                    <div>
                        <label class="label" for="serial">Nomor seri atau IMEI</label>
                        <input class="input" name="serial" id="serial" maxlength="100" value="{{ $value('serial') }}">
                    </div>
                    @foreach($merchant->repair_fields ?? [] as $field)
                        <div>
                            <label class="label wrap-anywhere" for="detail-{{ $loop->index }}">{{ $field }}</label>
                            <input class="input" name="extra[{{ $field }}]" id="detail-{{ $loop->index }}" maxlength="200" value="{{ $value('extra.'.$field) }}">
                        </div>
                    @endforeach
                </div>
                <div>
                    <label class="label" for="complaint">Keluhan pelanggan</label>
                    <textarea class="input" name="complaint" id="complaint" required maxlength="1000" rows="3" placeholder="Contoh layar gelap, suara masih terdengar">{{ $value('complaint') }}</textarea>
                </div>
                <div>
                    <label class="label" for="condition">Kondisi saat diterima</label>
                    <input class="input" name="condition" id="condition" maxlength="500" value="{{ $value('condition') }}" placeholder="Contoh goresan di sudut kanan">
                </div>
                <div>
                    <label class="label" for="accessories">Kelengkapan</label>
                    <input class="input" name="accessories" id="accessories" maxlength="500" value="{{ $value('accessories') }}" placeholder="Contoh unit TV, remote, kabel daya">
                </div>
                <div>
                    <label class="label" for="image">Foto kondisi awal</label>
                    <input type="file" name="image" id="image" accept="image/jpeg,image/png,image/webp"
                           class="block w-full cursor-pointer overflow-hidden rounded-xl border border-dashed border-slate-300 p-3 text-slate-500 file:mr-2 file:cursor-pointer file:rounded-lg file:bg-emerald-50 file:p-2 file:font-semibold file:text-emerald-700">
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-500">Foto privat untuk petugas toko. JPG, PNG, atau WebP hingga 2 MB dan 3.000 × 3.000 piksel.</p>
                    @if($errors->any())<p class="mt-1 text-xs text-amber-700">Jika ada foto, pilih ulang sebelum menyimpan.</p>@endif
                </div>
            </section>
        </div>
        <div class="min-w-0 space-y-5">
            <section class="card space-y-4 p-5 sm:p-6">
                <h2 class="flex items-center gap-2 text-lg font-bold"><x-icon name="clipboard-list" class="size-5 text-emerald-700"/> Rencana servis</h2>
                <div>
                    <label class="label" for="technician_id">Teknisi</label>
                    <select class="input" name="technician_id" id="technician_id">
                        <option value="">Tentukan nanti</option>
                        @foreach($technicians as $technician)
                            <option value="{{ $technician->id }}" @selected($value('technician_id') == $technician->id)>{{ $technician->name }}</option>
                        @endforeach
                    </select>
                    @if($technicians->isEmpty() && auth()->user()->role === 'owner')
                        <a class="mt-1.5 inline-block text-xs font-semibold text-emerald-700 hover:underline" href="{{ route('repairs.settings') }}">Tambah teknisi di pengaturan</a>
                    @endif
                </div>
                <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl bg-amber-50 px-3 font-semibold text-amber-900">
                    <input type="checkbox" name="priority" value="1" @checked($value('priority'))> Prioritas mendesak
                </label>
                <div>
                    <label class="label" for="expected_date">Estimasi selesai</label>
                    <input class="input" name="expected_date" id="expected_date" type="date" min="{{ now()->toDateString() }}" value="{{ $value('expected_date') }}">
                </div>
                <div>
                    <label class="label" for="warranty_days">Garansi (hari)</label>
                    <input class="input" name="warranty_days" id="warranty_days" type="number" min="0" max="3650" value="{{ $value('warranty_days', $merchant->repair_warranty_days ?? 0) }}">
                    <p class="mt-1.5 text-xs text-slate-500">Isi 0 untuk servis tanpa garansi.</p>
                </div>
                <div>
                    <label class="label" for="internal_note">Catatan internal</label>
                    <textarea class="input" name="internal_note" id="internal_note" rows="2" maxlength="1000" placeholder="Khusus petugas toko">{{ $value('internal_note') }}</textarea>
                </div>
                <div>
                    <label class="label" for="public_note">Pesan untuk pelanggan</label>
                    <textarea class="input" name="public_note" id="public_note" rows="2" maxlength="500">{{ $value('public_note') }}</textarea>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-500">Tampil di halaman cek status. Hindari nomor seri dan data pribadi.</p>
                </div>
            </section>
            <section class="card space-y-3 p-5 sm:p-6">
                <p class="text-sm leading-relaxed text-slate-600">Setelah tiket dibuat, masukkan biaya pemeriksaan di penawaran dan catat uang muka di halaman tiket.</p>
                <button class="btn w-full" name="intent" value="save" :disabled="!connected"><x-icon name="check" class="size-4"/> Simpan tiket</button>
                <button class="btn-secondary w-full" name="intent" value="print" :disabled="!connected"><x-icon name="printer" class="size-4"/> Simpan dan cetak nota</button>
                <button class="btn-secondary w-full" name="intent" value="share" :disabled="!connected"><x-icon name="message-circle" class="size-4"/> Simpan dan siapkan pesan</button>
            </section>
        </div>
    </form>
</x-layout>
