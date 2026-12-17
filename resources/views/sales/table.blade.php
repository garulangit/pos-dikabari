@if($sales->count())
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Transaksi</th>
                    <th>Kasir</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th class="text-right!">Nilai awal</th>
                    <th aria-label="Tindakan"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($sales as $sale)
                    <tr>
                        <td>
                            <a class="block font-semibold text-emerald-700 hover:underline" href="{{ route('sales.show', $sale->id) }}">{{ $sale->number }}</a>
                            <span class="text-xs text-slate-500">{{ ($returnsTable ?? false) ? $sale->refunded_at->format('d/m/Y H:i') : $sale->created_at->format('d/m/Y H:i') }}</span>
                        </td>
                        <td>{{ $sale->cashier_name }}</td>
                        <td>{{ $sale->paymentLabel() }}</td>
                        <td>
                            @if($sale->status === 'completed')
                                <span class="badge bg-emerald-50 text-emerald-800">Lunas</span>
                            @else
                                <span class="badge bg-amber-50 text-amber-800">{{ $sale->status === 'refunded' ? 'Dana dikembalikan' : 'Dibatalkan' }}</span>
                            @endif
                        </td>
                        <td class="text-right font-semibold">
                            {{ rp($sale->total) }}
                            @if($sale->deposit)
                                <div class="text-xs font-normal text-slate-500">Termasuk uang muka {{ rp($sale->deposit) }}</div>
                            @endif
                        </td>
                        <td><a class="font-semibold text-emerald-700 hover:underline" href="{{ route('sales.show', $sale->id) }}">Lihat struk</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($sales->hasPages())<div class="p-4">{{ $sales->links() }}</div>@endif
@else
    <p class="p-8 text-center text-sm text-slate-500">Belum ada transaksi untuk ditampilkan.</p>
@endif
