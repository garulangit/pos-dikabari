<x-layout title="Atur ulang kata sandi" public>
    <div class="mx-auto w-full max-w-md px-4 py-8 sm:py-16">
        <section class="card p-6 sm:p-8">
            <h1 class="mb-5 text-2xl font-bold tracking-tight">Atur ulang kata sandi</h1>
            <form action="{{ route('password.update') }}" method="post" class="space-y-4">
                @csrf
                <input name="token" type="hidden" value="{{ $token }}">
                <label class="label">Email akun Anda
                    <input class="input mt-1" type="email" name="email" required value="{{ old('email') }}" autocomplete="username" maxlength="254">
                </label>
                @include('auth.password-fields')
                <button class="btn w-full" type="submit">Simpan kata sandi</button>
                <a href="{{ route('password.request') }}" class="btn-secondary w-full">Minta tautan baru</a>
            </form>
        </section>
    </div>
</x-layout>
