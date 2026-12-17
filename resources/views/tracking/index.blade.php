@extends('tracking.layout')
@section('title', 'Cek status servis')
@section('content')
<section class="card p-5 sm:p-7">
    <h1 class="text-2xl font-extrabold">Cek status servis</h1>
    <p class="mt-2 mb-6 leading-relaxed text-slate-600">Masukkan nomor tiket pada nota dan empat angka terakhir nomor HP yang terdaftar saat menyerahkan barang.</p>

    @if ($failed ?? false)
        <p role="alert" class="mb-5 rounded-xl bg-rose-50 p-3 text-sm font-medium text-rose-800">Data belum cocok. Periksa nomor tiket dan empat angka terakhir nomor HP Anda.</p>
    @endif

    <form method="post" action="{{ route('tracking.lookup', $merchant->repair_slug) }}" class="space-y-5" autocomplete="off">
        @csrf
        <label class="block">
            <span class="label">Nomor tiket</span>
            <input name="number" class="input uppercase" required maxlength="64" autocapitalize="characters" spellcheck="false"
                   placeholder="{{ $merchant->repair_prefix }}-{{ now()->format('ymd') }}-AB12CD34">
        </label>
        <label class="block">
            <span class="label">4 angka terakhir nomor HP</span>
            <input name="last_four" type="text" inputmode="numeric" class="input tracking-widest" maxlength="4" minlength="4" required pattern="[0-9]{4}" placeholder="8821">
        </label>
        <button type="submit" class="btn w-full"><x-icon name="search" class="size-4"/> Cek status servis</button>
    </form>
    <div class="mt-6 flex items-start gap-3 border-t pt-5 text-slate-600">
        <x-icon name="scan-line" class="size-5 text-emerald-700"/>
        <p class="leading-relaxed">Punya nota dengan kode QR? Pindai untuk langsung melihat rincian servis dan biaya.</p>
    </div>
</section>
@endsection
