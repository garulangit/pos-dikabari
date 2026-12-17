@csrf
<input type="hidden" name="shift_id" value="{{ $shift->id }}">
<input type="hidden" name="idempotency_key" value="{{ (string) Str::uuid() }}">
<input type="hidden" name="quote_version" value="{{ $ticket->quote_version }}">
@if($isCheckout && !$due)
    <input type="hidden" name="payment_method" value="{{ $activeDeposit->payment_method }}">
    <p class="text-sm text-slate-600">Uang muka sudah menutup seluruh biaya. Selesaikan pembayaran untuk mencatat penjualan dan stok.</p>
@else
    <label class="block">
        <span class="label">Metode {{ $isCheckout ? 'pelunasan' : 'uang muka' }}</span>
        <select class="input" x-model="method" name="payment_method">
            <option value="cash">Tunai</option>
            <option value="qris">QRIS</option>
        </select>
    </label>
    <label class="flex items-start gap-3 rounded-xl bg-amber-50 p-3 text-sm font-semibold text-amber-900" x-cloak x-show="method==='qris'">
        <input type="checkbox" name="qris_confirmed" value="1" :required="method==='qris'" :disabled="method!=='qris'" class="size-5 shrink-0 accent-emerald-700">
        Saya sudah memastikan dana masuk di aplikasi QRIS.
    </label>
    @if($isCheckout)
        <div x-show="method==='cash'">
            <label class="block">
                <span class="label">Tunai diterima (Rp)</span>
                <input class="input" type="number" inputmode="numeric" min="{{ $due }}" max="999999999999" name="paid" x-model.number="paid" :required="method==='cash'" :disabled="method!=='cash'">
            </label>
            <p class="mt-2 text-sm font-semibold text-emerald-700" x-cloak x-show="paid >= {{ $due }}" aria-live="polite">
                Kembalian <span x-text="'Rp' + (paid - {{ $due }}).toLocaleString('id-ID')"></span>
            </p>
        </div>
    @endif
@endif
