<x-layout title="Lupa kata sandi" public>
    <div class="mx-auto w-full max-w-md px-4 py-8 sm:py-16">
        <section class="card p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight">Lupa kata sandi?</h1>
            <p class="mt-2 mb-5 text-sm text-slate-600">Tanpa email, hubungi admin untuk verifikasi identitas pemilik atau minta pemilik mengatur ulang sandi kasir. Untuk akun lama, masukkan email berikut.</p>
            <form action="{{ route('password.email') }}" method="post" class="space-y-4">
                @csrf
                <label class="label">Email
                    <input class="input mt-1" type="email" name="email" required value="{{ old('email') }}" autocomplete="username" maxlength="254">
                </label>
                <button type="submit" class="btn w-full">Kirim tautan pemulihan</button>
                <a class="btn-secondary w-full" href="{{ route('login') }}">Kembali ke halaman masuk</a>
            </form>
        </section>
    </div>
</x-layout>
