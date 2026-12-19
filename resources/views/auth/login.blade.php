<x-layout title="Masuk" public>
    <div class="mx-auto w-full max-w-md px-4 py-8 sm:py-16">
        <section class="card p-6 sm:p-8">
            <div class="mb-5 grid size-11 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                <x-icon name="{{ $admin ? 'shield-check' : 'store' }}" class="size-6"/>
            </div>
            <h1 class="text-2xl font-bold tracking-tight">{{ $admin ? 'Masuk sebagai admin' : 'Selamat datang kembali' }}</h1>
            <p class="mt-1 mb-6 text-sm text-slate-600">{{ $admin ? 'Khusus pengelola platform DIKABARI POS.' : 'Masuk ke akun DIKABARI POS Anda.' }}</p>
            <form data-login action="{{ route('login.store', [], false) }}" method="post" class="space-y-4">
                @csrf
                <p data-login-error role="alert" class="text-sm text-rose-700" hidden></p>
                <label class="label">
                    Username atau email
                    <input class="input mt-1" type="text" name="email" required value="{{ old('email') }}" placeholder="Username atau email lama" autocomplete="username" maxlength="254">
                </label>
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="password" class="label">Kata sandi</label>
                        <a class="text-sm font-semibold text-emerald-700 hover:underline" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                    </div>
                    <div class="relative mt-1" x-data="{ show: false }">
                        <input id="password" class="input pr-12" name="password" required type="password" :type="show ? 'text' : 'password'" autocomplete="current-password" placeholder="Kata sandi Anda">
                        <button type="button" class="absolute inset-y-0 right-0 grid w-11 place-items-center text-slate-500 hover:text-emerald-700"
                                aria-label="Tampilkan kata sandi" :aria-pressed="show" @click="show = !show">
                            <span x-show="!show"><x-icon name="eye" class="size-5"/></span>
                            <span x-cloak x-show="show"><x-icon name="eye-off" class="size-5"/></span>
                        </button>
                    </div>
                </div>
                <button class="btn mt-2 w-full" type="submit">Masuk <x-icon name="arrow-right" class="size-4"/></button>
            </form>
            @unless($admin)
                <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-600">
                    Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-emerald-700 hover:underline">Daftar sekarang</a>
                </p>
            @endunless
        </section>
        <x-pwa-install />
    </div>
</x-layout>
