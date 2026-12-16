<x-layout title="Transaksi">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-bold">Riwayat transaksi</h2>
        <a href="{{ route('pos') }}" class="btn"><x-icon name="plus" class="size-4"/> Transaksi baru</a>
    </div>
    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-wrap items-end gap-3 p-4">
            <label class="min-w-0 flex-1 basis-48">
                <span class="label">Nomor transaksi</span>
                <input class="input" name="number" placeholder="Cari nomor" maxlength="40" value="{{ request('number') }}">
            </label>
            <label class="min-w-0 grow">
                <span class="label">Tanggal</span>
                <input class="input min-w-0" type="date" name="date" value="{{ request('date') }}">
            </label>
            <label class="min-w-0 grow">
                <span class="label">Pembayaran</span>
                <select name="method" class="input">
                    <option value="">Semua metode</option>
                    <option value="cash" @selected(request('method') === 'cash')>Tunai</option>
                    <option value="qris" @selected(request('method') === 'qris')>QRIS</option>
                </select>
            </label>
            <button class="btn-secondary">Terapkan</button>
            @if(request()->anyFilled(['number','date','method']))
                <a class="btn-secondary" href="{{ route('sales.index') }}">Atur ulang</a>
            @endif
        </form>
        @include('sales.table')
    </div>
</x-layout>
