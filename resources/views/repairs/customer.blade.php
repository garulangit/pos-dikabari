<x-layout title="Riwayat pelanggan">
    <a class="mb-5 inline-flex items-center gap-2 font-semibold text-emerald-700 hover:underline" href="{{ route('repairs.customers') }}">
        <x-icon name="arrow-left" class="size-4"/> Pelanggan servis
    </a>
    <section class="card flex flex-wrap items-center justify-between gap-4 p-5">
        <div class="min-w-0 wrap-anywhere">
            <h2 class="text-lg font-bold">{{ $customer->name }}</h2>
            <p class="mt-1">+{{ $customer->phone }}</p>
            @if($customer->address)<p class="mt-1 whitespace-pre-line text-slate-600">{{ $customer->address }}</p>@endif
        </div>
        <a class="btn" href="{{ route('repairs.create', ['customer' => $customer->id]) }}"><x-icon name="plus" class="size-4"/> Terima servis</a>
    </section>
    <div class="mt-6 mb-3 flex items-center gap-2">
        <h2 class="text-lg font-bold">Riwayat servis</h2>
        <span class="badge bg-slate-200 text-slate-700">{{ $tickets->total() }} tiket</span>
    </div>
    <section class="card overflow-hidden">
        <ul class="divide-y divide-slate-100">
            @forelse($tickets as $ticket)
                <li>
                    <a class="flex items-center gap-3 p-4 hover:bg-slate-50 sm:p-5" href="{{ route('repairs.show', $ticket->id) }}">
                        <div class="grid min-w-0 flex-1 items-center gap-3 wrap-anywhere md:grid-cols-[1fr_auto]">
                            <div>
                                <p class="text-xs font-semibold text-slate-500">{{ $ticket->number }} · {{ $ticket->created_at->format('d/m/Y H:i') }}</p>
                                <h3 class="mt-1 font-bold">{{ $ticket->device }} {{ $ticket->brand }} {{ $ticket->model }}</h3>
                                @if($ticket->serial)<p class="mt-1 text-xs text-slate-500">Nomor seri atau IMEI {{ $ticket->serial }}</p>@endif
                                <p class="mt-1 text-slate-600">{{ Str::limit($ticket->complaint, 120) }}</p>
                            </div>
                            <div class="md:text-right">
                                <span class="badge bg-emerald-50 text-emerald-800">{{ $ticket::STATUSES[$ticket->status] }}</span>
                                @if($ticket->warranty_until)
                                    <p class="mt-2 inline-flex items-center gap-1.5 text-xs text-slate-600 md:flex md:justify-end">
                                        <x-icon name="shield-check" class="size-4"/>
                                        Garansi {{ $ticket->warranty_until->lt(today()) ? 'berakhir' : 'hingga' }} {{ $ticket->warranty_until->format('d/m/Y') }}
                                    </p>
                                @endif
                            </div>
                        </div>
                        <x-icon name="chevron-right" class="size-5 text-slate-400"/>
                    </a>
                </li>
            @empty
                <li class="p-8 text-center text-slate-600">Belum ada tiket servis untuk pelanggan ini.</li>
            @endforelse
        </ul>
        @if($tickets->hasPages())
            <div class="border-t p-4">{{ $tickets->links() }}</div>
        @endif
    </section>
</x-layout>
