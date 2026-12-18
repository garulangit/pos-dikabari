<div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
    <section class="card min-w-0 p-5 sm:p-6">
        <h2 class="text-lg font-bold">Daftar kasir <span class="text-sm text-slate-500">({{ $cashiers->total() }})</span></h2>
        <p class="mt-1 text-sm text-slate-600">Kasir dapat menggunakan mesin kasir, mengelola shift, dan melihat transaksi sesuai hak aksesnya.</p>
        <div class="mt-4 divide-y divide-slate-100">
            @forelse($cashiers as $cashier)
                <details class="group py-3">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center gap-2 py-1">
                        <span class="min-w-0 flex-1">
                            <span class="block break-words font-semibold">{{ $cashier->name }}</span>
                            <span class="block text-sm break-words text-slate-500">{{ $cashier->username ?? $cashier->email }}</span>
                        </span>
                        <span @class(['badge', 'bg-emerald-50 text-emerald-800' => $cashier->active, 'bg-slate-100 text-slate-600' => !$cashier->active])>{{ $cashier->active ? 'Aktif' : 'Nonaktif' }}</span>
                        <x-icon name="chevron-down" class="size-5 text-slate-500 group-open:rotate-180"/>
                    </summary>
                    <form action="{{ route('settings.cashiers.update', $cashier->id) }}" method="post" class="my-4 space-y-3">
                        @csrf @method('PUT')
                        <label class="label">Nama kasir
                            <input name="name" required maxlength="80" class="input mt-1" value="{{ $cashier->name }}">
                        </label>
                        <label class="flex min-h-11 items-center gap-2 text-sm font-semibold">
                            <input type="hidden" name="active" value="0">
                            <input class="size-5 accent-emerald-600" type="checkbox" name="active" value="1" @checked($cashier->active)> Akun aktif
                        </label>
                        <button class="btn-secondary" type="submit">Simpan perubahan</button>
                    </form>
                    <details class="rounded-xl bg-slate-50 px-4 py-3">
                        <summary class="cursor-pointer text-sm font-semibold text-emerald-700">Atur ulang kata sandi kasir</summary>
                        <form action="{{ route('settings.cashiers.password', $cashier->id) }}" method="post" class="mt-4 space-y-3">
                            @csrf @method('PUT')
                            <label class="label">Kata sandi pemilik untuk konfirmasi
                                <input name="current_password" required type="password" class="input mt-1" autocomplete="current-password">
                            </label>
                            @include('auth.password-fields', ['passwordLabel' => 'Kata sandi baru kasir'])
                            <button class="btn" type="submit">Atur ulang kata sandi</button>
                        </form>
                    </details>
                </details>
            @empty
                <div class="flex flex-col items-center gap-2 py-10 text-center">
                    <x-icon name="users" class="size-9 text-emerald-700"/>
                    <p class="font-semibold">Belum ada kasir</p>
                    <p class="text-sm text-slate-500">Tambahkan akun untuk setiap karyawan yang bertugas.</p>
                </div>
            @endforelse
        </div>
        {{ $cashiers->links() }}
    </section>
    <section class="card min-w-0 p-5 sm:p-6">
        <h2 class="mb-4 text-lg font-bold">Tambah kasir</h2>
        <form action="{{ route('settings.cashiers.store') }}" method="post" class="space-y-4">
            @csrf
            <label class="label">Nama kasir
                <input class="input mt-1" name="name" maxlength="80" required value="{{ old('username') ? old('name') : '' }}">
            </label>
            <label class="label">Username kasir
                <input name="username" pattern="[a-zA-Z0-9_]{4,40}" class="input mt-1" required maxlength="254" value="{{ old('username') }}" autocomplete="off">
            </label>
            @include('auth.password-fields', ['passwordLabel' => 'Kata sandi awal'])
            <label class="label">Konfirmasi kata sandi pemilik<input name="current_password" class="input" required type="password" autocomplete="current-password"></label>
            <button class="btn w-full" type="submit"><x-icon name="plus" class="size-4"/> Tambah kasir</button>
        </form>
    </section>
</div>
