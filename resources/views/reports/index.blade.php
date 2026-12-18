<x-layout title="Laporan">
    <div class="space-y-4 sm:space-y-5">
        @include('reports.header')

        <div class="grid items-start gap-4 sm:gap-5 md:grid-cols-[minmax(0,1.45fr)_minmax(16rem,1fr)]">
            <div class="min-w-0 space-y-4 sm:space-y-5">
                <section class="card p-4 sm:p-5">
                    <h2 class="font-bold">Perhitungan laba kotor</h2>
                    <dl class="mt-4 space-y-3 text-sm tabular-nums">
                        @foreach ([
                            ['Penjualan sebelum diskon', $totals->subtotal],
                            ['Diskon', -$totals->discounts],
                            ['Pembatalan', -$totals->cancellations],
                            ['Pengembalian dana', -$totals->refunds],
                            ['Omzet', $totals->revenue],
                            ['Harga pokok penjualan (HPP)', -$totals->cost],
                            ['Laba kotor', $totals->profit],
                        ] as [$label, $value])
                            <div @class([
                                'flex items-baseline justify-between gap-3',
                                'border-t border-slate-200 pt-3 font-bold' => in_array($label, ['Omzet', 'Laba kotor']),
                                'text-emerald-700' => $loop->last && $value >= 0,
                                'text-red-700' => $loop->last && $value < 0,
                            ])>
                                <dt>{{ $label }}</dt>
                                <dd>{{ $value < 0 ? '−' : '' }}{{ rp(abs($value)) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <div class="mt-4 space-y-2 rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-600">
                        <p>Laba kotor belum memperhitungkan biaya operasional seperti gaji dan sewa.</p>
                        <p>Pembatalan dan pengembalian dana mengurangi omzet sesuai tanggal penjualan awal. HPP hanya mencakup transaksi selesai.</p>
                    </div>
                </section>

                <section class="card overflow-hidden">
                    <h2 class="px-4 pt-4 font-bold sm:px-5 sm:pt-5">Penjualan per kasir</h2>
                    <p class="mt-1 px-4 text-xs text-slate-500 sm:px-5">Nama kasir saat transaksi selesai</p>
                    @if ($cashiers->isNotEmpty())
                        <div class="mt-4 overflow-x-auto">
                            <table class="table w-full tabular-nums">
                                <thead>
                                    <tr>
                                        <th class="text-left">Kasir</th>
                                        <th class="text-right">Transaksi</th>
                                        <th class="text-right">Omzet</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cashiers as $cashier)
                                        <tr>
                                            <td>{{ $cashier->cashier_name }}</td>
                                            <td class="text-right">{{ number_format($cashier->transactions, 0, ',', '.') }}</td>
                                            <td class="text-right font-semibold">{{ rp($cashier->revenue) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="p-6 text-center text-sm text-slate-500">Belum ada transaksi selesai.</p>
                    @endif
                </section>
            </div>

            <div class="min-w-0 space-y-4 sm:space-y-5">
                <section class="card p-4 sm:p-5">
                    <h2 class="font-bold">Arus pembayaran</h2>
                    <p class="text-xs text-slate-500">Berdasarkan waktu penerimaan atau pengembalian dana.</p>
                    @foreach($flows as $method => $entries)
                        <h3 class="mt-3 font-semibold">{{ $methods[$method] }}</h3>
                        <dl class="text-sm">
                            @foreach($entries as $label => $amount)
                                <div class="flex flex-wrap justify-between gap-1"><dt>{{ $label }}</dt><dd>{{ rp($amount) }}</dd></div>
                            @endforeach
                        </dl>
                    @endforeach
                </section>
                <section class="card p-4 sm:p-5">
                    <h2 class="font-bold">Metode pembayaran</h2>
                    <p class="mt-1 text-xs text-slate-500">Porsi omzet per metode. Transaksi dengan uang muka dan pelunasan berbeda metode muncul di kedua kelompok.</p>
                    @if ($totals->revenue > 0)
                        <div class="my-5 flex h-3 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                            @foreach ($methods as $key => $method)
                                <div class="{{ $key === 'cash' ? 'bg-emerald-600' : 'bg-sky-600' }}"
                                     style="width: {{ 100 * ($payments[$key]->revenue ?? 0) / $totals->revenue }}%"></div>
                            @endforeach
                        </div>
                    @endif
                    <dl class="mt-4 space-y-3 text-sm tabular-nums">
                        @foreach ($methods as $key => $method)
                            <div class="flex flex-wrap items-center justify-between gap-1">
                                <dt class="flex items-center gap-2">
                                    <span class="size-2.5 rounded-full {{ $key === 'cash' ? 'bg-emerald-600' : 'bg-sky-600' }}"></span>
                                    <div>
                                        {{ $method }}
                                        <p class="text-xs text-slate-500">{{ number_format($payments[$key]->transactions ?? 0, 0, ',', '.') }} transaksi</p>
                                    </div>
                                </dt>
                                <dd class="font-semibold">{{ rp($payments[$key]->revenue ?? 0) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
                @include('reports.best')
            </div>
        </div>
    </div>
</x-layout>
