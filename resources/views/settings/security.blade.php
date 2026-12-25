<section class="card max-w-xl space-y-5 p-5 sm:p-6">
    <div>
        <h2 class="text-lg font-bold">Ubah kata sandi</h2>
        <p class="mt-1 text-sm break-words text-slate-600">{{ $user->name }} · {{ $user->username ?? $user->email }}</p>
    </div>
    <form action="{{ route('settings.password') }}" method="post" class="space-y-4">
        @csrf
        @method('PUT')
        <label class="label">Kata sandi sekarang
            <input type="password" name="current_password" required autocomplete="current-password" class="input mt-1">
        </label>
        @include('auth.password-fields')
        <p class="text-sm text-slate-500">Setelah kata sandi diubah, Anda perlu masuk kembali di perangkat lain.</p>
        <button class="btn w-full sm:w-auto" type="submit">Ubah kata sandi</button>
    </form>
</section>
<div class="max-w-xl"><x-pwa-install /></div>
