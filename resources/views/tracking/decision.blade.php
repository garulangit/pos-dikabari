@extends('tracking.layout')
@section('title', 'Jawaban tersimpan')
@section('content')
<section class="card p-5 sm:p-7">
    <x-icon name="circle-check" class="mb-4 size-9 text-emerald-700"/>
    <h1 class="text-xl font-extrabold">{{ $approved ? 'Perbaikan disetujui' : 'Penawaran ditolak' }}</h1>
    <p class="mt-2 leading-relaxed text-slate-600">
        Jawaban Anda untuk penawaran <b>{{ rp($ticket->total) }}</b> pada tiket {{ $ticket->number }} tercatat pada {{ $ticket->decided_at->format('d/m/Y H:i') }} WIB.
        @unless($approved) Hubungi toko untuk membahas langkah selanjutnya. @endunless
    </p>
    <a href="{{ route('tracking.index', $merchant->repair_slug) }}" class="btn-secondary mt-5 w-full">Cek status servis</a>
</section>
@endsection
