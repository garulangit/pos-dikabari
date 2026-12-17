<x-layout title="Pelanggan servis">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a class="inline-flex items-center gap-2 font-semibold text-emerald-700 hover:underline" href="{{ route('repairs.index') }}">
            <x-icon name="arrow-left" class="size-4"/> Daftar servis
        </a>
        <a class="btn" href="{{ route('repairs.create') }}"><x-icon name="plus" class="size-4"/> Pelanggan baru</a>
    </div>
    <section class="card overflow-hidden">
        <form action="{{ route('repairs.customers') }}" method="get" class="flex flex-wrap items-center gap-3 border-b p-4 sm:p-5">
            <div class="relative min-w-0 flex-1 basis-56">
                <x-icon name="search" class="absolute top-3 left-3 size-5 text-slate-500"/>
                <input type="search" name="q" value="{{ $query }}" maxlength="100" class="input pl-10" aria-label="Nama atau nomor WhatsApp" placeholder="Nama atau nomor WhatsApp">
            </div>
            @if($query !== '')
                <a class="font-semibold text-emerald-700 hover:underline" href="{{ route('repairs.customers') }}">Atur ulang</a>
            @endif
            <button class="btn-secondary">Cari</button>
        </form>
        <ul class="divide-y divide-slate-100">
            @forelse($customers as $customer)
                <li class="flex flex-wrap items-center justify-between gap-3 p-4 sm:px-5">
                    <a class="flex min-w-0 flex-1 basis-52 items-center gap-3 hover:text-emerald-700" href="{{ route('repairs.customer', $customer->id) }}">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-emerald-50 font-bold text-emerald-700">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                        <span class="wrap-anywhere">
                            <strong>{{ $customer->name }}</strong>
                            <span class="mt-1 block text-xs text-slate-600">+{{ $customer->phone }} · {{ $customer->tickets_count }} tiket</span>
                        </span>
                    </a>
                    <div class="flex flex-wrap items-center gap-3">
                        <a class="inline-flex min-h-11 items-center font-semibold text-emerald-700 hover:underline" href="{{ route('repairs.customer', $customer->id) }}">Riwayat</a>
                        <a class="btn-secondary" href="{{ route('repairs.create', ['customer' => $customer->id]) }}"><x-icon name="plus" class="size-4"/> Terima servis</a>
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center">
                    <x-icon name="user-round-search" class="mx-auto mb-3 size-9 text-slate-400"/>
                    <h2 class="font-bold">{{ $query !== '' ? 'Pelanggan tidak ditemukan' : 'Belum ada pelanggan' }}</h2>
                    <p class="mt-2 text-slate-600">Pelanggan baru tersimpan saat petugas menerima barang.</p>
                    <a class="mt-3 inline-flex min-h-11 items-center font-bold text-emerald-700 hover:underline" href="{{ route('repairs.create') }}">Terima servis baru</a>
                </li>
            @endforelse
        </ul>
        @if($customers->hasPages())
            <div class="border-t p-4">{{ $customers->links() }}</div>
        @endif
    </section>
</x-layout>
