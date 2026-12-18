@php
    $history = $ticket->deposits()->where('merchant_id', $merchant->id)->get();
    $activeDeposit = $history->firstWhere('refunded_at', null);
    $due = max(0, $ticket->total - $ticket->deposit);
    $settle = $ticket->status === 'ready' && $ticket->decision === 'approved';
@endphp
<section id="pembayaran" class="card scroll-mt-20 space-y-4 p-5">
    <h2 class="text-lg font-bold">Pembayaran</h2>
    <dl class="space-y-2 text-sm">
        <div class="flex flex-wrap justify-between gap-2"><dt>Penawaran</dt><dd>{{ $ticket->total ? rp($ticket->total) : 'Belum dibuat' }}</dd></div>
        <div class="flex flex-wrap justify-between gap-2"><dt>Uang muka</dt><dd>{{ rp($ticket->deposit) }}</dd></div>
        @if($ticket->sale_id)
            <div class="flex flex-wrap justify-between gap-2 border-t border-dashed pt-3 font-bold"><dt>Status</dt><dd>{{ $ticket->status === 'cancelled' ? 'Dana dikembalikan' : 'Lunas' }}</dd></div>
        @elseif($ticket->total && !$ticket->terminal() && $ticket->decision !== 'rejected')
            <div class="flex flex-wrap justify-between gap-2 border-t border-dashed pt-3 text-base font-bold"><dt>{{ $ticket->decision === 'approved' ? 'Sisa tagihan' : 'Sisa estimasi' }}</dt><dd>{{ rp($due) }}</dd></div>
        @endif
    </dl>
    @if($ticket->sale_id)
        @if($user->role === 'owner' || $ticket->sale->user_id === $user->id)
            <a class="btn-secondary w-full" href="{{ route('sales.show', $ticket->sale_id) }}"><x-icon name="receipt-text" class="size-4"/> Lihat struk</a>
        @endif
    @elseif(!$ticket->terminal() || $activeDeposit)
        @if(!$shift)
            <p class="text-sm text-slate-600"><a href="{{ route('shifts.index') }}" class="font-bold text-emerald-700">Buka sif</a> untuk mencatat pembayaran.</p>
        @else
            @if($settle)
                <form id="repair-checkout" class="space-y-3" method="POST" action="{{ route('repairs.checkout', $ticket->id) }}"
                      x-data="{method:'cash', paid:{{ $due }}}">
                    <input type="hidden" name="deposit_id" value="{{ $activeDeposit?->id ?? 0 }}">
                    @include('repairs.payment-method', ['isCheckout'=>true])
                    <button class="btn w-full" :disabled="!connected">Selesaikan pembayaran</button>
                </form>
            @elseif(!$activeDeposit && $ticket->decision !== 'rejected')
                <form id="repair-deposit" class="space-y-3" method="POST" action="{{ route('repairs.deposit', $ticket->id) }}" x-data="{method:'cash'}">
                    <label class="block">
                        <span class="label">Uang muka diterima (Rp)</span>
                        <input class="input" type="number" inputmode="numeric" name="amount" min="1" max="{{ $ticket->total ?: 999999999999 }}" required>
                    </label>
                    @include('repairs.payment-method', ['isCheckout'=>false])
                    <button class="btn-secondary w-full" :disabled="!connected">Catat uang muka</button>
                </form>
            @endif
            @if($activeDeposit && $user->role === 'owner')
                <details class="text-sm">
                    <summary class="cursor-pointer font-semibold text-rose-700">Kembalikan uang muka</summary>
                    <form class="mt-3 space-y-3" method="POST" action="{{ route('repairs.return-deposit', $ticket->id) }}">
                        @csrf
                        <input type="hidden" name="shift_id" value="{{ $shift->id }}">
                        <input type="hidden" name="deposit_id" value="{{ $activeDeposit->id }}">
                        <label class="block">
                            <span class="label">Alasan pengembalian</span>
                            <textarea class="input" minlength="3" maxlength="200" name="reason" required></textarea>
                        </label>
                        <label class="flex items-start gap-3">
                            <input type="checkbox" name="confirmed" required class="size-5 shrink-0 accent-rose-700">
                            Saya sudah mengembalikan {{ rp($activeDeposit->amount) }} {{ $activeDeposit->payment_method === 'cash' ? 'secara tunai' : 'melalui penyedia QRIS' }} kepada pelanggan.
                        </label>
                        <button class="btn-danger w-full" :disabled="!connected">Catat pengembalian</button>
                    </form>
                </details>
            @endif
        @endif
        @if(!$settle)
            <p class="text-sm text-slate-600">Pelunasan tersedia setelah penawaran disetujui dan barang siap diambil. Uang muka masuk omzet saat pelunasan.</p>
        @endif
    @endif
    @if($history->isNotEmpty())
        <div class="space-y-2 border-t pt-3 text-xs text-slate-600">
            <h3 class="font-bold text-slate-900">Riwayat uang muka</h3>
            @foreach($history as $entry)
                <p>{{ $entry->created_at->format('d/m/Y H:i') }} · {{ $entry->payment_method === 'cash' ? 'Tunai' : 'QRIS' }} {{ rp($entry->amount) }}
                    @if($entry->refunded_at)
                        <span class="mt-1 block text-rose-700">Dikembalikan {{ $entry->refunded_at->format('d/m/Y H:i') }}</span>
                    @endif
                </p>
            @endforeach
        </div>
    @endif
</section>
