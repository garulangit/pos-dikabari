<x-layout title="Detail transaksi">
    <style>
        @media print {
            @page { margin: 0; }
            html, body { margin: 0 !important; padding: 0 !important; background: white !important; }
            body *:has(#receipt) { display: contents !important; }
            body *:not(:has(#receipt), #receipt, #receipt *) { display: none !important; }
            #receipt { max-width: 100%; color: black; padding: 2mm 3mm; margin: 0; }
            #receipt * { break-inside: avoid; }
        }
    </style>
    <div class="mx-auto grid max-w-4xl items-start gap-5 md:grid-cols-2" x-data="{ width: {{ (int) $merchant->paper_width }} }">
        <section class="space-y-5">
            <a class="inline-flex items-center gap-1 text-sm font-semibold text-emerald-700" href="{{ route('sales.index') }}">
                <x-icon name="arrow-left" class="size-4"/> Semua transaksi
            </a>
            <div class="card space-y-4 p-5">
                <div class="flex items-center gap-3">
                    @if($sale->status === 'completed')
                        <span class="grid size-12 place-items-center rounded-full bg-emerald-50 text-emerald-700"><x-icon name="check" class="size-7"/></span>
                    @endif
                    <div>
                        <h2 class="text-lg font-bold">{{ $sale->status === 'completed' ? 'Pembayaran berhasil' : $status }}</h2>
                        <p class="text-sm text-slate-600">{{ $sale->number }}</p>
                    </div>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <div class="flex flex-wrap justify-between gap-2"><span>Total {{ $method }}</span><strong>{{ rp($sale->total) }}</strong></div>
                    @if($sale->payment_method === 'cash' && $sale->status === 'completed')
                        <div class="mt-2 flex flex-wrap justify-between gap-2 text-lg font-bold text-emerald-800"><span>Kembalian</span><span>{{ rp($sale->change) }}</span></div>
                    @endif
                    @if($sale->status !== 'completed')
                        <div class="mt-3 text-sm wrap-anywhere">
                            <p>{{ $sale->refunded_at->format('d/m/Y H:i') }} · {{ $reversedBy }}</p>
                            <p>{{ $sale->refund_reason }}</p>
                        </div>
                    @endif
                </div>
                @if($ticketId)
                    <a class="btn w-full" href="{{ route('repairs.show', $ticketId) }}">Kembali ke tiket <x-icon name="arrow-right" class="size-4"/></a>
                @else
                    <a class="btn w-full" href="{{ route('pos') }}">Transaksi baru <x-icon name="arrow-right" class="size-4"/></a>
                @endif
                <a class="btn-secondary w-full" href="https://wa.me/?text={{ rawurlencode($message) }}" target="_blank" rel="noopener noreferrer">
                    <x-icon name="share-2" class="size-4"/> Bagikan via WhatsApp
                </a>
            </div>

            @if($sale->status === 'completed' && auth()->user()->role === 'owner')
                <details class="card p-4 text-sm" @if($errors->any()) open @endif>
                    <summary class="cursor-pointer font-semibold text-rose-700">Batalkan atau kembalikan dana</summary>
                    @if($shift)
                        <form class="mt-4 space-y-4" method="POST" action="{{ route('sales.reverse', $sale->id) }}"
                              @submit="if (!confirm('Catat pengembalian penuh? Tindakan ini tidak dapat diurungkan.')) $event.preventDefault()">
                            @csrf
                            <input type="hidden" name="shift_id" value="{{ $shift->id }}">
                            <label class="block">
                                <span class="label">Tindakan</span>
                                <select class="input" name="status">
                                    <option value="refunded">Kembalikan seluruh dana</option>
                                    <option value="cancelled">Batalkan transaksi</option>
                                </select>
                            </label>
                            <label class="block">
                                <span class="label">Alasan</span>
                                <textarea class="input" minlength="3" maxlength="200" name="reason" required>{{ old('reason') }}</textarea>
                            </label>
                            <p class="text-slate-600">Kedua tindakan mengembalikan stok yang dilacak saat penjualan. Dana harus dikembalikan secara manual.
                                @if($sale->repair_reference)
                                    Tindakan ini juga membatalkan tiket beserta garansinya. Jumlah di bawah sudah termasuk uang muka.
                                @endif
                                @if($sale->cashAmount())
                                    Saldo tunai sif Anda akan berkurang {{ rp($sale->cashAmount()) }}.
                                @endif
                                @if($sale->cashAmount() < $sale->total)
                                    Kembalikan {{ rp($sale->total - $sale->cashAmount()) }} melalui penyedia QRIS Anda.
                                @endif
                            </p>
                            <label class="flex items-start gap-2">
                                <input type="checkbox" name="confirmed" required class="size-5 shrink-0 accent-rose-700">
                                Saya sudah mengembalikan {{ rp($sale->total) }} kepada pelanggan.
                            </label>
                            <button class="btn-danger w-full">Catat pengembalian</button>
                        </form>
                    @else
                        <p class="mt-3"><a href="{{ route('shifts.index') }}" class="font-bold text-emerald-700">Buka sif Anda</a> untuk mencatat pengembalian dana.</p>
                    @endif
                </details>
            @endif
        </section>
        <section class="card min-w-0 p-4">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
                <select x-model.number="width" class="input w-auto!" aria-label="Lebar kertas">
                    <option value="58">58 mm</option>
                    <option value="80">80 mm</option>
                </select>
                <button class="btn-secondary" @click="window.print()"><x-icon name="printer" class="size-4"/> Cetak struk</button>
            </div>
            <article id="receipt" class="mx-auto max-w-full space-y-2 font-mono text-[11px] leading-snug wrap-anywhere text-slate-950"
                     style="width: {{ (int) $merchant->paper_width }}mm" :style="{ width: width + 'mm' }">
                <div class="text-center">
                    @if($merchant->logo)<img alt="" class="mx-auto mb-1 max-h-12 max-w-20" src="{{ route('settings.logo') }}">@endif
                    <strong class="text-sm">{{ $merchant->name }}</strong>
                    <p>{{ $merchant->address }}</p>
                    <p>{{ $merchant->phone }}</p>
                </div>
                <div class="border-t border-dashed border-current pt-2">
                    <p>{{ $sale->number }}</p>
                    <p>{{ $sale->created_at->format('d/m/Y H:i') }}</p>
                    <p>Kasir: {{ $sale->cashier_name }}</p>
                    <p>{{ $orderType }}</p>
                </div>
                <div class="border-t border-dashed border-current"></div>
                @foreach($sale->items as $item)
                    <div>
                        <strong>{{ $item->name }}</strong>
                        @if($item->options)<p>{{ implode(', ', $item->options) }}</p>@endif
                        @if($item->note)<p>{{ $item->note }}</p>@endif
                        <div class="flex flex-wrap justify-between"><span>{{ $item->quantity }} × {{ rp($item->price) }}</span><span>{{ rp($item->quantity * $item->price) }}</span></div>
                    </div>
                @endforeach
                <div class="border-t border-dashed border-current pt-2">
                    @if($sale->discount > 0)
                        <div class="flex justify-between"><span>Subtotal</span><span>{{ rp($sale->subtotal) }}</span></div>
                        <div class="flex justify-between"><span>Diskon</span><span>−{{ rp($sale->discount) }}</span></div>
                    @endif
                    <div class="flex justify-between font-bold"><span>Total</span><span>{{ rp($sale->total) }}</span></div>
                    @if($sale->deposit)
                        <div class="flex flex-wrap justify-between"><span>Uang muka {{ $sale->deposit_method === 'cash' ? 'tunai' : 'QRIS' }}</span><span>{{ rp($sale->deposit) }}</span></div>
                        <div class="flex flex-wrap justify-between"><span>Pelunasan</span><span>{{ rp($sale->total - $sale->deposit) }}</span></div>
                    @endif
                    <div class="flex flex-wrap justify-between"><span>{{ $sale->deposit === $sale->total ? 'Lunas dari uang muka' : ($sale->payment_method === 'cash' ? 'Tunai' : 'QRIS') }}</span><span>{{ rp($sale->deposit === $sale->total ? $sale->total : $sale->paid) }}</span></div>
                    @if($sale->payment_method === 'cash')
                        <div class="flex justify-between"><span>Kembali</span><span>{{ rp($sale->change) }}</span></div>
                    @endif
                </div>
                <div class="border-t border-dashed border-current pt-2 text-center">
                    <strong class="uppercase">{{ $status }}</strong>
                    <p class="mt-1 whitespace-pre-line">{{ $merchant->receipt_footer }}</p>
                </div>
            </article>
        </section>
    </div>
</x-layout>
