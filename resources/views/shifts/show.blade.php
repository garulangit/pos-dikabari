<x-layout title="Detail sif">
    <a class="mb-4 inline-flex items-center gap-1 font-semibold text-emerald-700" href="{{ route('shifts.index') }}">
        <x-icon name="arrow-left" class="size-4"/> Semua sif
    </a>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold wrap-anywhere">{{ $shift->user->name }}</h2>
            <p class="mt-1 text-slate-600">
                {{ $shift->opened_at->format('d/m/Y H:i') }} – {{ $shift->closed_at?->format('d/m/Y H:i') ?? 'sekarang' }}
            </p>
        </div>
        @if(!$shift->closed_at && $shift->user_id === auth()->id())
            <a href="{{ route('pos') }}" class="btn-secondary">Ke kasir <x-icon name="arrow-right" class="size-4"/></a>
        @endif
    </div>
    <div class="grid gap-5 md:grid-cols-2">
        <section class="card min-w-0 p-5">
            <h2 class="mb-4 text-lg font-bold">Ringkasan kas</h2>
            <dl class="space-y-3 text-slate-600">
                <div class="flex flex-wrap justify-between gap-2"><dt>Saldo awal</dt><dd>{{ rp($shift->opening_cash) }}</dd></div>
                <div class="flex flex-wrap justify-between gap-2"><dt>Penjualan tunai</dt><dd>{{ rp($balance['received']) }}</dd></div>
                <div class="flex flex-wrap justify-between gap-2"><dt>Pengembalian tunai</dt><dd>{{ rp(-$balance['returned']) }}</dd></div>
                <div class="flex flex-wrap justify-between gap-2 border-t border-dashed pt-3 text-base font-bold text-slate-900">
                    <dt>Saldo seharusnya</dt><dd>{{ rp($shift->expected_cash ?? $balance['expected']) }}</dd>
                </div>
            </dl>
            <p class="mt-4 text-xs leading-relaxed text-slate-500">QRIS tidak memengaruhi kas. Pengembalian tunai mengurangi saldo sif saat dana dikembalikan.</p>
        </section>
        @if($shift->closed_at)
            <section class="card min-w-0 p-5">
                <span class="badge bg-slate-100 text-slate-700">Sif selesai</span>
                <h2 class="mt-4 font-semibold text-slate-600">Saldo akhir di laci</h2>
                <p class="mt-1 text-2xl font-extrabold">{{ rp($shift->actual_cash) }}</p>
                <p @class(['mt-4 rounded-xl p-3 font-semibold','bg-amber-50 text-amber-800'=>$shift->discrepancy !== 0,'bg-emerald-50 text-emerald-800'=>$shift->discrepancy === 0])>
                    {{ $shift->discrepancy === 0 ? 'Saldo sesuai' : ($shift->discrepancy < 0 ? 'Kurang ' : 'Lebih ').rp(abs($shift->discrepancy)) }}
                </p>
            </section>
        @else
            <section class="card min-w-0 p-5">
                <h2 class="text-lg font-bold">Tutup sif</h2>
                <p class="mt-1 text-slate-600">Hitung kembali uang tunai di laci. Sif yang sudah ditutup tidak bisa diubah.</p>
                <form method="POST" action="{{ route('shifts.close', $shift->id) }}" class="mt-4"
                      x-data="{ actual:'', expected:{{ (int) $balance['expected'] }} }"
                      @submit="if (!confirm('Tutup sif dan simpan saldo akhir?')) $event.preventDefault()">
                    @csrf
                    <input type="hidden" name="expected_cash" value="{{ $balance['expected'] }}">
                    <label class="block">
                        <span class="label">Saldo akhir di laci (Rp)</span>
                        <input class="input" name="actual_cash" type="number" min="0" max="999999999999999" placeholder="0" inputmode="numeric" x-model="actual" required>
                    </label>
                    <p class="mt-2 text-sm font-semibold" aria-live="polite" x-cloak x-show="actual !== ''"
                       :class="Number(actual) === expected ? 'text-emerald-700' : 'text-amber-800'"
                       x-text="Number(actual) === expected ? 'Saldo sesuai' : (actual < expected ? 'Kurang Rp' : 'Lebih Rp') + Math.abs(actual-expected).toLocaleString('id-ID')"></p>
                    <button class="btn mt-4 w-full">Tutup sif</button>
                </form>
            </section>
        @endif
    </div>
    <section class="card mt-5 overflow-hidden">
        <h2 class="p-5 text-lg font-bold">Transaksi pada sif ini ({{ $sales->total() }})</h2>
        @include('sales.table')
    </section>
    @if($returns->total())
        <section class="card mt-5 overflow-hidden">
            <h2 class="p-5 text-lg font-bold">Pengembalian pada sif ini ({{ $returns->total() }})</h2>
            @include('sales.table', ['sales'=>$returns, 'returnsTable'=>true])
        </section>
    @endif
</x-layout>
