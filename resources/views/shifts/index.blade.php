<x-layout title="Sif kasir">
    <section class="card mb-6 p-5 sm:p-6">
        @if($current)
            <div class="flex flex-wrap items-center justify-between gap-5">
                <div>
                    <span class="badge bg-emerald-50 text-emerald-800"><span class="size-2 rounded-full bg-emerald-500"></span>Sif Anda aktif</span>
                    <h2 class="mt-3 text-2xl font-extrabold">{{ rp($balance['expected']) }}</h2>
                    <p class="mt-1 text-slate-600">Saldo tunai sejak {{ $current->opened_at->format('d/m/Y H:i') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('shifts.show', $current->id) }}" class="btn-secondary">Periksa dan tutup sif</a>
                    <a href="{{ route('pos') }}" class="btn">Ke kasir <x-icon name="arrow-right" class="size-4"/></a>
                </div>
            </div>
        @else
            <div class="max-w-xl">
                <h2 class="text-lg font-bold">Buka sif baru</h2>
                <p class="mt-1 text-slate-600">Hitung uang tunai di laci sebelum mulai berjualan.</p>
                @include('shifts.open')
            </div>
        @endif
    </section>
    <section class="card overflow-hidden">
        <h2 class="p-5 text-lg font-bold">Riwayat sif</h2>
        @if($shifts->count())
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kasir</th><th>Mulai</th><th>Selesai</th>
                            <th class="text-right!">Saldo awal</th><th class="text-right!">Saldo akhir</th>
                            <th class="text-right!">Selisih</th><th aria-label="Tindakan"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($shifts as $shift)
                            <tr>
                                <td><a class="font-bold text-emerald-700 hover:underline" href="{{ route('shifts.show', $shift->id) }}">{{ $shift->user->name }}</a></td>
                                <td>{{ $shift->opened_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($shift->closed_at)
                                        {{ $shift->closed_at->format('d/m/Y H:i') }}
                                    @else
                                        <span class="badge bg-emerald-50 text-emerald-800">Aktif</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ rp($shift->opening_cash) }}</td>
                                <td class="text-right">{{ $shift->closed_at ? rp($shift->actual_cash) : '—' }}</td>
                                <td @class(['text-right font-bold','text-amber-800'=>$shift->discrepancy !== null && $shift->discrepancy !== 0])>{{ $shift->closed_at ? rp($shift->discrepancy) : '—' }}</td>
                                <td><a href="{{ route('shifts.show', $shift->id) }}" class="font-bold text-emerald-700 hover:underline">Lihat sif</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($shifts->hasPages())<div class="p-4">{{ $shifts->links() }}</div>@endif
        @else
            <p class="px-4 pb-8 text-center text-slate-500">Belum ada sif yang tercatat.</p>
        @endif
    </section>
</x-layout>
