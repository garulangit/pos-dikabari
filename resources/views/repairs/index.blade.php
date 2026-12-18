<x-layout title="Servis">
    @php
        $cards = [
            'queue'=>['Antrean','clock-3','bg-sky-50 text-sky-700'],
            'work'=>['Dikerjakan','wrench','bg-indigo-50 text-indigo-700'],
            'response'=>['Penawaran','file-text','bg-amber-50 text-amber-800'],
            'pickup'=>['Siap diambil','package-check','bg-emerald-50 text-emerald-700'],
            'late'=>['Terlambat','alarm-clock','bg-rose-50 text-rose-700'],
            'done'=>['Selesai','circle-check','bg-slate-100 text-slate-700'],
        ];
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
        <div>
            <h2 class="text-2xl font-extrabold">Ringkasan servis</h2>
            <a class="mt-1 inline-flex items-center gap-1.5 font-semibold text-emerald-700 hover:underline" href="{{ route('tracking.index',$merchant->repair_slug) }}" target="_blank" rel="noopener">
                Halaman pelacakan pelanggan <x-icon name="external-link" class="size-4"/>
            </a>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($income)
                <a href="{{ route('repairs.settings') }}" class="btn-secondary" aria-label="Pengaturan servis"><x-icon name="settings" class="size-4"/></a>
            @endif
            <a class="btn-secondary" href="{{ route('repairs.customers') }}"><x-icon name="users" class="size-4"/> Pelanggan</a>
            <a class="btn" href="{{ route('repairs.create') }}"><x-icon name="plus" class="size-4"/> Terima servis</a>
        </div>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3">
        @foreach($cards as $key=>[$title,$icon,$color])
            <a href="{{ route('repairs.index',['group'=>$key]) }}" @class(['card p-4 hover:border-emerald-500','ring-2 ring-emerald-600'=>$key===$group])>
                <div class="flex items-center justify-between gap-1">
                    <span class="text-2xl font-extrabold tabular-nums">{{ $totals[$key] }}</span>
                    <span class="rounded-xl p-2 {{ $color }}"><x-icon :name="$icon" class="size-5"/></span>
                </div>
                <div class="mt-2 text-sm font-semibold text-slate-600">{{ $title }}</div>
            </a>
        @endforeach
    </div>
    @if($income)
        <dl class="mt-4 grid grid-cols-2 gap-4 rounded-2xl bg-emerald-950 p-5 text-white lg:grid-cols-4">
            @foreach(['service'=>'Jasa bulan ini','part'=>'Suku cadang bulan ini','deposit'=>'Uang muka aktif','due'=>'Sisa tagihan disetujui'] as $key=>$label)
                <div class="min-w-0 wrap-anywhere">
                    <dt class="text-xs text-emerald-100">{{ $label }}</dt>
                    <dd class="mt-1 text-base font-bold sm:text-lg">{{ rp($income[$key] ?? 0) }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-2 text-xs text-slate-500">Pendapatan dari tiket yang sudah lunas. Uang muka dan tagihan mencakup semua tiket terbuka.</p>
    @endif
    <section class="mt-7">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div class="flex gap-2 items-center">
                <h2 class="text-lg font-bold">{{ $cards[$group][0] ?? ($group==='open'?'Tiket terbuka':'Semua tiket') }}</h2>
                <span class="badge bg-slate-200">{{ $tickets->total() }}</span>
            </div>
            <div class="flex gap-4 font-semibold text-emerald-700">
                <a href="{{ route('repairs.index',['group'=>'open']) }}">Tiket terbuka</a>
                <a href="{{ route('repairs.index') }}">Semua tiket</a>
            </div>
        </div>
        <div class="card overflow-hidden">
            <form class="grid grid-cols-2 gap-2 p-4 lg:grid-cols-[2fr_1fr_1fr_auto]" action="{{ route('repairs.index') }}">
                <input type="hidden" name="group" value="{{ $group }}">
                <input class="input col-span-2 lg:col-span-1" type="search" name="q" aria-label="Cari tiket" placeholder="No. tiket, pelanggan, barang, seri…" value="{{ $filters['q'] ?? '' }}">
                <select name="status" class="input" aria-label="Status">
                    <option value="">Semua status</option>
                    @foreach($statuses as $value=>$label)<option value="{{ $value }}" @selected(($filters['status']??null)===$value)>{{ $label }}</option>@endforeach
                </select>
                <select name="technician" class="input" aria-label="Teknisi">
                    <option value="">Semua teknisi</option>
                    @foreach($technicians as $person)<option value="{{ $person->id }}" @selected(($filters['technician']??null)==$person->id)>{{ $person->name }}</option>@endforeach
                </select>
                <button class="btn-secondary col-span-2 lg:col-span-1"><x-icon name="search" class="size-4"/> Cari</button>
            </form>
            @forelse($tickets as $ticket)
                <a href="{{ route('repairs.show',$ticket) }}" class="grid items-center gap-3 border-t p-4 hover:bg-slate-50 md:grid-cols-[1.3fr_1fr_1fr_auto] wrap-anywhere">
                    <div>
                        <span class="font-bold text-emerald-700">{{ $ticket->number }}</span>
                        @if($ticket->priority && !$ticket->terminal())<span class="badge bg-amber-100 text-amber-900">Prioritas</span>@endif
                        <p class="mt-1 font-semibold">{{ $ticket->device }} {{ $ticket->brand }} {{ $ticket->model }}</p>
                    </div>
                    <div>
                        {{ $ticket->customer->name }}
                        <p class="mt-1 text-xs text-slate-500">{{ $ticket->technician?->name ?? 'Belum ditugaskan' }}</p>
                    </div>
                    <div>
                        @include('repairs.badge')
                        @if($ticket->expected_date && !$ticket->terminal() && $ticket->status!=='ready')
                            <p @class(['mt-1 text-xs','text-rose-700'=>$ticket->expected_date->isBefore(today()),'text-slate-500'=>!$ticket->expected_date->isBefore(today())])>
                                Target {{ $ticket->expected_date->format('d/m/Y') }}
                            </p>
                        @endif
                    </div>
                    <x-icon name="chevron-right" class="hidden md:block size-4 text-slate-400"/>
                </a>
            @empty
                <div class="border-t px-4 py-12 text-center">
                    <x-icon name="clipboard-list" class="mx-auto size-9 text-emerald-700"/>
                    <h3 class="mt-3 font-bold">Belum ada tiket di sini</h3>
                    <p class="mt-2 text-slate-600">Ubah filter atau terima barang untuk membuat tiket baru.</p>
                    <a class="mt-4 btn" href="{{ route('repairs.create') }}">Terima servis</a>
                </div>
            @endforelse
        </div>
        {{ $tickets->links() }}
    </section>
</x-layout>
