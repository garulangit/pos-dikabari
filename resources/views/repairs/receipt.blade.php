<x-layout title="Nota penerimaan servis">
    <div class="no-print mx-auto mb-5 flex max-w-lg flex-wrap justify-between gap-2">
        <a href="{{ route('repairs.show',$ticket) }}" class="btn-secondary">Kembali ke tiket</a>
        <button class="btn" @click="window.print()"><x-icon name="printer" class="size-4"/> Cetak nota</button>
    </div>
    @push('styles')
        <style>
            @media print {
                @page {margin:0}
                #ticket-receipt {width:{{ $merchant->paper_width === 80 ? 76 : 55 }}mm; margin:0; padding:2mm; font:10pt/1.4 monospace; box-shadow:none}
                #ticket-qr {width:34mm}
            }
        </style>
    @endpush
    <article id="ticket-receipt" class="mx-auto max-w-sm wrap-anywhere bg-white p-6 text-black shadow-sm">
        <header class="text-center">
            <h2 class="text-base font-bold">{{ $merchant->name }}</h2>
            <p>{{ $merchant->address }}</p>
            @if($merchant->repair_phone)<p>+{{ $merchant->repair_phone }}</p>@endif
            <p class="mt-4 font-bold uppercase">Nota penerimaan servis</p>
            <p class="font-mono font-bold">{{ $ticket->number }}</p>
            <p>{{ $ticket->created_at->format('d/m/Y H:i') }} WIB</p>
        </header>
        <div class="my-3 space-y-2 border-y border-dashed border-black py-3">
            <p>{{ $ticket->customer->name }} · ****{{ substr($ticket->customer->phone,-4) }}</p>
            <p class="font-bold">{{ $ticket->device }} {{ $ticket->brand }} {{ $ticket->model }}</p>
            @foreach(['serial'=>'Nomor seri','complaint'=>'Keluhan','condition'=>'Kondisi awal','accessories'=>'Kelengkapan'] as $key=>$title)
                @if($ticket->$key)<p><b>{{ $title }}</b><br>{{ $ticket->$key }}</p>@endif
            @endforeach
            @if($ticket->expected_date)<p>Perkiraan selesai {{ $ticket->expected_date->format('d/m/Y') }}</p>@endif
            @if($ticket->deposit)<p>Uang muka {{ rp($ticket->deposit) }}</p>@endif
        </div>
        <div class="text-center">
            <img id="ticket-qr" class="mx-auto w-40" alt="Kode QR pelacakan servis" src="data:image/svg+xml;base64,{{ $qr }}">
            <p class="font-bold">Pindai untuk cek status</p>
            <p class="text-xs">{{ route('tracking.index',$merchant->repair_slug) }}</p>
            <p class="mt-2 text-xs">Simpan nota ini dan tunjukkan saat mengambil barang.</p>
        </div>
        @if($merchant->repair_terms)<p class="mt-4 whitespace-pre-line border-t border-dashed border-black pt-3 text-xs">{{ $merchant->repair_terms }}</p>@endif
    </article>
</x-layout>
