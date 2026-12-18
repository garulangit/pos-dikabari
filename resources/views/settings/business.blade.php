<form method="post" action="{{ route('settings.business') }}" enctype="multipart/form-data" class="space-y-5">
    @csrf
    @method('PUT')
    <div class="grid gap-5 xl:grid-cols-2">
        <section class="card space-y-4 p-5 sm:p-6">
            <h2 class="text-lg font-bold">Profil usaha</h2>
            <label class="label">Nama usaha
                <input name="name" type="text" value="{{ old('name', $merchant->name) }}" class="input mt-1" maxlength="100" required>
            </label>
            <label class="label">Nomor telepon
                <input name="phone" type="tel" value="{{ old('phone', $merchant->phone) }}" class="input mt-1" maxlength="30">
            </label>
            <label class="label">Alamat
                <textarea name="address" class="input mt-1" rows="3" maxlength="300">{{ old('address', $merchant->address) }}</textarea>
            </label>
            @if($merchant->logo)
                <div class="flex items-center gap-4">
                    <img src="{{ route('settings.logo') }}" alt="Logo usaha" class="size-16 rounded-lg border border-slate-100 object-contain">
                    <label class="flex min-h-11 items-center gap-2 text-sm">
                        <input class="size-4 accent-emerald-600" type="checkbox" name="remove_logo" value="1">
                        Hapus logo
                    </label>
                </div>
            @endif
            <label class="label">Logo usaha
                <input name="logo" type="file" accept="image/jpeg,image/png,image/webp" class="input mt-1 file:mr-2 file:font-semibold file:text-emerald-700">
            </label>
            <p class="text-xs text-slate-500">JPG, PNG, atau WebP hingga 2 MB dan 3.000 × 3.000 piksel.</p>
        </section>
        <div class="space-y-5">
            <section class="card space-y-4 p-5 sm:p-6">
                <h2 class="text-lg font-bold">Cetak struk</h2>
                <fieldset>
                    <legend class="label">Lebar kertas termal</legend>
                    <div class="mt-1 grid grid-cols-2 gap-3">
                        @foreach([58, 80] as $width)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm font-semibold has-checked:border-emerald-600 has-checked:bg-emerald-50">
                                <input name="paper_width" class="size-4 accent-emerald-600" type="radio" value="{{ $width }}" @checked(old('paper_width', $merchant->paper_width) == $width)>
                                {{ $width }} mm
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <label class="label">Pesan di akhir struk
                    <textarea name="receipt_footer" class="input mt-1" rows="3" maxlength="200" placeholder="Terima kasih sudah berbelanja.">{{ old('receipt_footer', $merchant->receipt_footer) }}</textarea>
                </label>
            </section>
            <section class="card space-y-2 p-5 sm:p-6">
                <label class="label">Batas diskon kasir (%)
                    <input type="number" class="input" name="cashier_discount" value="{{ $merchant->cashier_discount }}" min="0" max="100" required>
                </label>
                <h2 class="text-lg font-bold">Persediaan</h2>
                <label class="flex min-h-11 items-center gap-3 text-sm font-semibold">
                    <input name="prevent_negative" type="hidden" value="0">
                    <input name="prevent_negative" class="size-5 accent-emerald-600" type="checkbox" value="1" @checked(old('prevent_negative', $merchant->prevent_negative))>
                    Cegah stok negatif
                </label>
                <p class="text-sm text-slate-500">Jika aktif, kasir hanya bisa menjual sejumlah stok yang tersedia. Berlaku untuk produk yang stoknya dicatat.</p>
            </section>
        </div>
    </div>
    <button class="btn w-full sm:w-auto" type="submit"><x-icon name="check" class="size-4"/> Simpan pengaturan</button>
</form>
