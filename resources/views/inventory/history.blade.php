<section class="card" id="riwayat">
    <h2 class="p-5 text-lg font-bold">Riwayat stok{{ $all ? ' semua produk' : '' }}</h2>
    <ul class="divide-y divide-slate-100 border-t border-slate-100">
        @forelse($movements as $movement)
            <li class="flex items-start justify-between gap-4 p-4 text-sm sm:px-5">
                <div class="min-w-0 space-y-1 wrap-anywhere">
                    @if($all)
                        <p class="font-bold text-slate-900">{{ $movement->product?->name }}</p>
                    @endif
                    <p class="font-semibold">
                        {{ match ($movement->type) {
                            'initial' => 'Stok awal',
                            'restock' => 'Stok masuk',
                            'sale' => 'Penjualan',
                            'refund' => 'Pengembalian dana',
                            'cancel' => 'Pembatalan transaksi',
                            default => 'Penyesuaian',
                        } }}
                    </p>
                    @if($movement->note && $movement->type !== 'initial')
                        <p class="text-slate-600">{{ $movement->note }}</p>
                    @endif
                    <p class="text-xs text-slate-500">{{ $movement->created_at->format('d/m/Y H:i') }} · {{ $movement->user?->name }}</p>
                </div>
                <div class="shrink-0 text-right">
                    <p @class(['font-bold', 'text-emerald-700'=>$movement->quantity > 0, 'text-rose-700'=>$movement->quantity < 0])>{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</p>
                    <p class="mt-1 text-xs text-slate-500">Sisa {{ $movement->balance }}</p>
                </div>
            </li>
        @empty
            <li class="p-7 text-center text-sm text-slate-500">Belum ada perubahan stok.</li>
        @endforelse
    </ul>
    @if($movements->hasPages())
        <div class="border-t border-slate-100 p-4">{{ $movements->fragment('riwayat')->links() }}</div>
    @endif
</section>
