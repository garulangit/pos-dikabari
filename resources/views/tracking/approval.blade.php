@extends('tracking.layout')
@section('title', 'Penawaran servis')
@section('content')
<section class="card p-5 sm:p-7">
    @if (!$ticket)
        <x-icon name="clock-3" class="mb-4 size-8 text-amber-700"/>
        <h1 class="text-xl font-extrabold">Tautan sudah tidak berlaku</h1>
        <p class="mt-2 leading-relaxed text-slate-600">Penawaran mungkin telah dijawab, diperbarui, atau kedaluwarsa. Hubungi toko untuk informasi terbaru.</p>
        <a class="btn-secondary mt-5 w-full" href="{{ route('tracking.index', $merchant->repair_slug) }}">Cek status servis</a>
    @else
        <p class="flex items-center gap-2 text-sm font-bold text-emerald-700">
            <x-icon name="ticket" class="size-4"/> {{ $ticket->number }}
        </p>
        <h1 class="mt-2 text-2xl font-extrabold">Penawaran servis</h1>
        <p class="mt-2 font-semibold text-slate-600">{{ $ticket->device }} {{ $ticket->brand }} {{ $ticket->model }}</p>
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
        <p class="mt-3">Garansi {{ $ticket->warranty_days }} hari</p>
        <p class="whitespace-pre-line">{{ $merchant->repair_terms }}</p>
        @if ($ticket->diagnosis)
            <div class="mt-5 rounded-xl bg-slate-50 p-4">
                <h2 class="font-bold">Hasil pemeriksaan</h2>
                <p class="mt-1 leading-relaxed whitespace-pre-line text-slate-600">{{ $ticket->diagnosis }}</p>
            </div>
        @endif

        <h2 class="mt-6 font-bold">Rincian biaya</h2>
        <ul class="divide-y">
            @foreach ($ticket->lines as $line)
                <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <div class="min-w-0 flex-1">
                        <p>{{ $line['name'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $line['quantity'] }} × {{ rp($line['price']) }}</p>
                    </div>
                    <span class="font-semibold tabular-nums">{{ rp($line['quantity'] * $line['price']) }}</span>
                </li>
            @endforeach
        </ul>
        <dl class="space-y-2 border-t pt-4 tabular-nums">
            <div class="flex flex-wrap justify-between gap-1 text-base font-bold"><dt>Total biaya</dt><dd>{{ rp($ticket->total) }}</dd></div>
            @if ($ticket->deposit)
                <div class="flex flex-wrap justify-between gap-1 text-slate-600"><dt>Uang muka</dt><dd>{{ rp($ticket->deposit) }}</dd></div>
                <div class="flex flex-wrap justify-between gap-1 font-bold text-emerald-700"><dt>Sisa setelah uang muka</dt><dd>{{ rp($ticket->total - $ticket->deposit) }}</dd></div>
            @endif
        </dl>
        <p class="mt-5 flex items-center gap-2 rounded-xl bg-amber-50 p-3 text-xs leading-relaxed font-semibold text-amber-900">
            <x-icon name="clock-3" class="size-4"/> Berlaku hingga {{ $ticket->approval_expires_at->format('d/m/Y H:i') }} WIB
        </p>

        <form action="{{ route('tracking.decide', [$merchant->repair_slug, $ticket->approval_token]) }}" method="post" class="mt-5 space-y-3">
            @csrf
            @if($failed ?? false)
                <p role="alert" class="rounded-xl bg-rose-50 p-3 text-rose-800">Centang konfirmasi lalu pilih setuju atau tolak.</p>
            @endif
            <label class="flex items-start gap-3 pb-2 leading-relaxed text-slate-700">
                <input type="checkbox" name="confirmed" value="1" required class="mt-1 shrink-0">
                Saya sudah memeriksa rincian dan memahami bahwa jawaban saya akan dikirim ke toko.
            </label>
            <button name="decision" value="approved" type="submit" class="btn w-full"><x-icon name="check" class="size-5"/> Setujui perbaikan</button>
            <button name="decision" value="rejected" type="submit" class="btn-secondary w-full text-rose-700">Tolak penawaran</button>
        </form>
    @endif
</section>
@endsection
