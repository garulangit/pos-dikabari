<form method="POST" action="{{ route('shifts.store') }}" class="mt-5 flex flex-wrap items-end gap-3 text-left">
    @csrf
    <label class="min-w-0 grow">
        <span class="label">Saldo awal tunai (Rp)</span>
        <input class="input" type="number" name="opening_cash" min="0" max="999999999999" required inputmode="numeric"
               placeholder="0" value="{{ old('opening_cash') }}">
    </label>
    <button class="btn grow">Buka sif</button>
</form>
