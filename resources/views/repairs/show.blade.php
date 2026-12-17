<x-layout title="Detail servis">
    <div class="mb-5 flex flex-wrap justify-between items-center gap-2">
        <a class="inline-flex min-h-11 items-center gap-2 font-semibold text-emerald-700" href="{{ route('repairs.index') }}"><x-icon name="arrow-left" class="size-4"/> Daftar servis</a>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('repairs.print',$ticket) }}" class="btn-secondary"><x-icon name="printer" class="size-4"/> Cetak nota</a>
            <a href="{{ $ticket->whatsappUrl() }}" target="_blank" rel="noreferrer" class="btn"><x-icon name="message-circle" class="size-4"/> Bagikan via WhatsApp</a>
        </div>
    </div>
    @if(request()->boolean('share'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-950 wrap-anywhere">
            Pesan untuk <strong>{{ $ticket->customer->name }}</strong> (+{{ $ticket->customer->phone }}) siap dibagikan.
            Periksa nomor lalu pilih <strong>Bagikan via WhatsApp</strong>. Toko perlu mengirim sendiri pesan tersebut.
        </div>
    @endif
    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_23rem] wrap-anywhere">
        <div class="min-w-0 space-y-5">
            <section class="card p-5 sm:p-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span id="ticket-number" class="font-bold text-emerald-700">{{ $ticket->number }}</span>
                    @include('repairs.badge')
                    @if($ticket->priority)<span class="badge bg-amber-100 text-amber-900">Prioritas</span>@endif
                </div>
                <h2 class="mt-2 text-xl font-extrabold">{{ $ticket->device }} {{ $ticket->brand }} {{ $ticket->model }}</h2>
                <p class="mt-1 text-xs text-slate-500">Diterima {{ $ticket->created_at->format('d/m/Y H:i') }} WIB</p>
                <div class="mt-5 flex flex-wrap gap-4 border-y py-4">
                    @if($ticket->photo)
                        <a href="{{ route('repairs.photo',$ticket) }}" target="_blank" rel="noreferrer">
                            <img alt="Kondisi saat diterima" src="{{ route('repairs.photo',$ticket) }}" class="size-20 rounded-xl object-cover">
                        </a>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="label">Keluhan</p>
                        <p class="whitespace-pre-line">{{ $ticket->complaint }}</p>
                    </div>
                </div>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-slate-500">Pelanggan</dt>
                        <dd class="mt-1">
                            <a href="{{ route('repairs.customer',$ticket->customer_id) }}" class="font-bold text-emerald-700 hover:underline">{{ $ticket->customer->name }}</a>
                            <span class="block">+{{ $ticket->customer->phone }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Garansi servis</dt>
                        <dd class="mt-1 font-semibold">
                            @if($ticket->warranty_until) Sampai {{ $ticket->warranty_until->format('d/m/Y') }}
                            @elseif($ticket->warranty_days && !$ticket->terminal()) {{ $ticket->warranty_days }} hari sejak penyerahan
                            @else Tanpa garansi @endif
                        </dd>
                    </div>
                    @foreach(['Nomor seri'=>$ticket->serial,'Kondisi awal'=>$ticket->condition,'Kelengkapan'=>$ticket->accessories] as $key=>$detail)
                        @if(filled($detail))<div><dt class="text-xs text-slate-500">{{ $key }}</dt><dd class="mt-1">{{ $detail }}</dd></div>@endif
                    @endforeach
                    @foreach($ticket->extra ?? [] as $key=>$detail)
                        <div><dt class="text-xs text-slate-500">{{ $key }}</dt><dd class="mt-1">{{ $detail }}</dd></div>
                    @endforeach
                </dl>
            </section>

            @if(!$ticket->terminal())
                <form action="{{ route('repairs.progress',$ticket) }}" method="post" id="progres" class="card space-y-4 p-5 sm:p-6">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $revision }}">
                    <h2 class="text-lg font-bold">Progres pekerjaan</h2>
                    @if($ticket->sale_id)
                        <p class="rounded-xl bg-emerald-50 p-3 text-emerald-900">Pembayaran lunas. Pilih <b>Selesai</b> setelah menyerahkan barang.</p>
                    @elseif($ticket->status === 'ready')
                        <a href="#pembayaran" class="block font-semibold text-emerald-700">Catat pelunasan sebelum menyerahkan barang →</a>
                    @elseif($ticket->decision === 'pending')
                        <p class="text-slate-600">Menunggu jawaban pelanggan. <a class="font-semibold text-emerald-700" href="{{ route('repairs.show',$ticket) }}">Periksa kembali</a></p>
                    @elseif($ticket->decision !== 'approved')
                        <p class="text-slate-600">Minta <a href="#biaya" class="font-semibold text-emerald-700">persetujuan biaya</a> untuk memulai perbaikan.</p>
                    @endif
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label><span class="label">Status pekerjaan</span>
                            <select class="input" name="status">
                                @foreach([$ticket->status,...$next] as $code)<option value="{{ $code }}">{{ $statuses[$code] }}</option>@endforeach
                            </select>
                        </label>
                        <label><span class="label">Teknisi</span>
                            <select name="technician_id" class="input">
                                <option value="">Belum ditugaskan</option>
                                @if($ticket->technician && !$ticket->technician->active)<option selected value="{{ $ticket->technician_id }}">{{ $ticket->technician->name }} (nonaktif)</option>@endif
                                @foreach($technicians as $person)<option value="{{ $person->id }}" @selected($person->id===$ticket->technician_id)>{{ $person->name }}</option>@endforeach
                            </select>
                        </label>
                        <label class="min-w-0"><span class="label">Perkiraan selesai</span>
                            <input class="input" type="date" name="expected_date" value="{{ $ticket->expected_date?->format('Y-m-d') }}">
                        </label>
                    </div>
                    <label class="block"><span class="label">Kabar untuk pelanggan</span>
                        <textarea name="public_note" maxlength="500" class="input" rows="2" placeholder="Hindari menulis data pribadi di sini">{{ $ticket->public_note }}</textarea>
                    </label>
                    <label class="block"><span class="label">Catatan internal</span>
                        <textarea name="internal_note" maxlength="2000" class="input" rows="2" placeholder="Hanya terlihat oleh staf toko">{{ $ticket->internal_note }}</textarea>
                    </label>
                    @if($ticket->deposit && !$ticket->sale_id)<p class="text-xs text-slate-500">Pemilik harus mengembalikan uang muka sebelum membatalkan pekerjaan.</p>@endif
                    <button class="btn" :disabled="!connected">Simpan progres</button>
                </form>
            @else
                <section class="card p-5 space-y-3">
                    <h2 class="font-bold">Tiket ditutup</h2>
                    <p>{{ $statuses[$ticket->status] }} · {{ $ticket->technician?->name ?? 'Tanpa teknisi' }}</p>
                    @if($ticket->public_note)<p><b>Kabar untuk pelanggan</b><br>{{ $ticket->public_note }}</p>@endif
                    @if($ticket->internal_note)<p><b>Catatan internal</b><br>{{ $ticket->internal_note }}</p>@endif
                </section>
            @endif
            @include('repairs.quote')
        </div>
        <div class="min-w-0 space-y-5">
            @include('repairs.payments')
            <section class="card space-y-3 p-5">
                <h2 class="text-lg font-bold">Pelacakan pelanggan</h2>
                <p class="text-slate-600">Bagikan hanya kepada pemilik barang. Pelanggan juga bisa memindai kode QR pada nota.</p>
                <input readonly class="input" id="tracking-link" aria-label="Tautan pelacakan" @click="$el.select()" value="{{ $ticket->trackingUrl() }}">
                <a class="btn-secondary w-full" target="_blank" rel="noreferrer" href="{{ $ticket->trackingUrl() }}">Lihat tampilan pelanggan</a>
            </section>
            <section class="card p-5">
                <h2 class="text-lg font-bold">Riwayat tiket</h2>
                <ol class="mt-5">
                    @foreach($ticket->events->reverse() as $event)
                        <li class="relative ml-1 border-l pl-5 pb-5 last:pb-0">
                            <span @class(['absolute -left-1.5 top-1 size-3 rounded-full ring-4 ring-white','bg-emerald-600'=>$loop->first,'bg-slate-300'=>!$loop->first])></span>
                            <p class="font-bold">{{ $statuses[$event->status] }}</p>
                            <time class="text-xs text-slate-500">{{ $event->created_at->format('d/m/Y H:i') }}</time>
                            @if($event->message)<p class="mt-1 text-sm text-slate-600">{{ $event->message }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</x-layout>
