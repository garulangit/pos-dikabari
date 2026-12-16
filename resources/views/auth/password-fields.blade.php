<div>
    <label class="label">
        {{ $passwordLabel ?? 'Kata sandi baru' }}
        <input class="input mt-1" type="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password">
    </label>
    <p class="mt-1 text-xs text-slate-500">{{ \App\Rules\AccountPassword::HINT }}</p>
</div>
<label class="label">
    Ulangi kata sandi
    <input class="input mt-1" type="password" name="password_confirmation" required minlength="10" maxlength="72" autocomplete="new-password">
</label>
