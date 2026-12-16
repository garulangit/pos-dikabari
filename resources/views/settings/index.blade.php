<x-layout title="Pengaturan">
    <div class="max-w-5xl space-y-5">
        @if(! $active)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
                <p class="font-bold">{{ $merchant->status() === 'suspended' ? 'Usaha ini sedang ditangguhkan.' : 'Masa aktif usaha sudah berakhir.' }}</p>
                {{ $user->role === 'owner' ? 'Hubungi pengelola DIKABARI untuk mengaktifkan kembali akses.' : 'Hubungi pemilik usaha untuk mengaktifkan kembali akses.' }}
            </div>
        @endif
        @if(count($tabs) > 1)
            <nav aria-label="Bagian pengaturan" class="flex flex-wrap gap-1 border-b border-slate-200">
                @foreach($tabs as $key => $label)
                    <a href="{{ route('settings.index', ['tab' => $key]) }}"
                       @if($tab === $key) aria-current="page" @endif
                       @class(['border-b-2 py-3 px-2 sm:px-5 text-sm font-semibold',
                        'border-emerald-600 text-emerald-700' => $tab === $key,
                        'border-transparent text-slate-500 hover:text-emerald-700' => $tab !== $key])>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        @endif
        @include('settings.'.$tab)
    </div>
</x-layout>
