<div class="mb-5 rounded-xl bg-slate-50 p-4">
    <label class="label" for="renewal-months">Durasi perpanjangan</label>
    <select class="input" id="renewal-months" wire:model.live="months">
        @foreach(range(1,12) as $term)
            <option value="{{ $term }}">{{ $term }} bulan</option>
        @endforeach
    </select>
    <p class="mt-3 flex flex-wrap justify-between gap-2">
        <span>Perkiraan biaya</span>
        <strong aria-live="polite" wire:loading.remove>{{ rp($amount) }}</strong>
        <span wire:loading>Menghitung…</span>
    </p>
    <p class="mt-2 text-xs text-slate-500">Memilih durasi di sini tidak mengubah masa aktif.</p>
</div>
