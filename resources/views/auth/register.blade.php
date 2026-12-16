<x-layout title="Daftar usaha" public>
    <div class="mx-auto w-full max-w-lg px-4 py-6 sm:py-10">
        <section class="card p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight">Daftarkan usaha Anda</h1>
            <p class="mt-1 mb-5 text-sm text-slate-600">
                @if($platform->trial_days)
                    Coba gratis selama {{ $platform->trial_days }} hari, lalu {{ rp($platform->monthly_price) }} per bulan.
                @else
                    {{ rp($platform->monthly_price) }} per bulan. Hubungi admin untuk aktivasi setelah mendaftar.
                @endif
            </p>
            <form action="{{ route('register.store') }}" method="post" class="space-y-3">
                @csrf
                <label class="label">Nama usaha
                    <input class="input mt-1" name="business_name" required maxlength="100" value="{{ old('business_name') }}" placeholder="Contoh: Kedai Pagi" autocomplete="organization">
                </label>
                <label class="label">Nama pemilik
                    <input class="input mt-1" name="name" required maxlength="80" value="{{ old('name') }}" autocomplete="name">
                </label>
                <label class="label">Email
                    <input class="input mt-1" type="email" required name="email" maxlength="254" value="{{ old('email') }}" autocomplete="username">
                </label>
                @include('auth.password-fields', ['passwordLabel' => 'Kata sandi'])
                <p class="text-xs leading-5 text-slate-600">
                    Dengan mendaftar, Anda menyetujui <a class="font-semibold text-emerald-700 hover:underline" href="{{ route('terms') }}">ketentuan layanan</a> dan
                    <a class="font-semibold text-emerald-700 hover:underline" href="{{ route('privacy') }}">kebijakan privasi</a>.
                </p>
                <button class="btn w-full" type="submit">Daftar usaha <x-icon name="arrow-right" class="size-4"/></button>
            </form>
            <p class="mt-5 text-center text-sm text-slate-600">Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-emerald-700 hover:underline">Masuk</a></p>
        </section>
    </div>
</x-layout>
