@extends('tracking.layout')
@section('title', 'Status servis')
@section('content')
@php
    $closed = in_array($ticket->status, ['cancelled', 'unrepairable'], true);
    $complete = $ticket->status === 'completed';
    $attention = in_array($ticket->status, ['approval', 'rejected', 'waiting_parts'], true);
@endphp
<section class="card p-5 sm:p-7">
    <div class="flex items-center gap-2 text-sm font-bold text-emerald-700">
        <x-icon name="ticket" class="size-4"/> {{ $ticket->number }}
    </div>
    <h1 class="mt-2 text-xl font-extrabold">{{ $ticket->device }} @if($detailed) {{ $ticket->brand }} {{ $ticket->model }} @endif</h1>
    <div @class(['mt-4 rounded-xl p-4',
        'bg-rose-50 text-rose-800' => $closed,
        'bg-amber-50 text-amber-900' => $attention,
        'bg-emerald-50 text-emerald-800' => !$closed && !$attention])>
        <div class="flex items-center gap-2 text-base font-extrabold">
            <x-icon :name="$closed || $attention ? 'circle-alert' : ($complete ? 'circle-check' : 'wrench')" class="size-5"/>
            {{ $status }}
        </div>
        @if($ticket->status === 'approval')
            <p class="mt-1">Buka tautan penawaran terpisah yang dikirim toko untuk meninjau biaya.</p>
        @elseif($complete && $ticket->completed_at)
            <p class="mt-1">Diserahkan pada {{ $ticket->completed_at->format('d/m/Y H:i') }} WIB.</p>
        @elseif($closed || $ticket->status === 'rejected')
            <p class="mt-1">Hubungi toko untuk mengatur pengambilan barang.</p>
        @elseif($ticket->status === 'ready')
            <p class="mt-1">Bawa nota servis saat mengambil barang.</p>
        @elseif($ticket->expected_date)
            <p class="mt-1">Perkiraan selesai {{ $ticket->expected_date->format('d/m/Y') }}</p>
        @endif
    </div>

    @unless($closed)
        <ol class="mt-6" aria-label="Tahapan servis">
            @foreach($labels as $label)
                @php
                    $done = $loop->iteration < $stage || $complete;
                    $current = $loop->iteration === $stage && !$complete;
                @endphp
                <li class="relative flex gap-3" @if($current) aria-current="step" @endif>
                    @unless($loop->last)
                        <span @class(['absolute top-7 bottom-0 left-[13px] w-0.5', 'bg-emerald-600'=>$done, 'bg-slate-200'=>!$done])></span>
                    @endunless
                    <span @class(['grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold', 'bg-emerald-700 text-white'=>$done,
                        'border-2 border-emerald-700 bg-white text-emerald-800 ring-4 ring-emerald-50'=>$current,
                        'border bg-slate-50 text-slate-500'=>!$done && !$current])>
                        @if ($done) <x-icon name="check" class="size-4"/> @else {{ $loop->iteration }} @endif
                    </span>
                    <div @class(['pt-1', 'pb-5'=>!$loop->last])>
                        <p @class(['font-bold', 'text-slate-500'=>!$done && !$current, 'text-emerald-700'=>$current])>{{ $label }}</p>
                        @if (($current || $done) && isset($times[$loop->iteration]))
                            <p class="mt-1 text-xs text-slate-500">{{ $times[$loop->iteration]->format('d/m/Y H:i') }} WIB</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    @endunless

    @if ($detailed && $ticket->public_note)
        <div class="mt-5 border-t pt-4">
            <h2 class="font-bold">Pesan dari toko</h2>
            <p class="mt-1 leading-relaxed whitespace-pre-line text-slate-600">{{ $ticket->public_note }}</p>
        </div>
    @endif
    @if ($detailed && $complete && $ticket->warranty_until)
        <div class="mt-5 flex items-center gap-2 border-t pt-4 font-bold text-emerald-800">
            <x-icon name="shield-check" class="size-5"/>
            {{ $ticket->warranty_until->isBefore(today()) ? 'Garansi berakhir' : 'Garansi berlaku hingga' }} {{ $ticket->warranty_until->format('d/m/Y') }}
        </div>
    @endif
</section>

@if ($detailed && !$closed && ($ticket->deposit || $ticket->total))
    <section class="card p-5 sm:p-7">
        <h2 class="flex items-center gap-2 text-base font-bold"><x-icon name="receipt-text" class="size-5 text-emerald-700"/> Ringkasan biaya</h2>
        <dl class="mt-4 space-y-3 tabular-nums">
            @if ($ticket->total && $ticket->decision !== 'rejected')
                <div class="flex flex-wrap justify-between gap-1">
                    <dt>{{ $ticket->decision === 'approved' ? 'Total disetujui' : 'Estimasi biaya' }}</dt>
                    <dd class="font-semibold">{{ rp($ticket->total) }}</dd>
                </div>
            @endif
            @if ($ticket->deposit)
                <div class="flex flex-wrap justify-between gap-1"><dt>Uang muka</dt><dd class="font-semibold">{{ rp($ticket->deposit) }}</dd></div>
            @endif
            @if ($ticket->sale_id)
                <div class="flex justify-between border-t pt-3"><dt>Pembayaran</dt><dd class="font-bold text-emerald-700">Lunas</dd></div>
            @elseif ($ticket->total && $ticket->decision !== 'rejected')
                <div class="flex flex-wrap justify-between gap-1 border-t pt-3 font-bold">
                    <dt>{{ $ticket->decision === 'approved' ? 'Sisa tagihan' : 'Sisa estimasi' }}</dt>
                    <dd>{{ rp($ticket->total - $ticket->deposit) }}</dd>
                </div>
            @endif
        </dl>
    </section>
@elseif (!$detailed)
    <p class="px-2 text-sm text-slate-600">Pindai kode QR pada nota untuk melihat pesan toko dan rincian biaya.</p>
@endif

<a href="{{ route('tracking.index', $merchant->repair_slug) }}" class="btn-secondary w-full"><x-icon name="search" class="size-4"/> Cek tiket lain</a>
@endsection
