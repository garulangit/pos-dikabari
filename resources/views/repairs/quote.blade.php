<section class="card space-y-4 p-5 sm:p-6" id="biaya">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-bold">Penawaran biaya</h2>
        @if($ticket->quote_version)
            <span class="badge bg-slate-100">Versi {{ $ticket->quote_version }}</span>
        @endif
    </div>
    @if($ticket->lines)
        <p class="whitespace-pre-line text-slate-700">{{ $ticket->diagnosis }}</p>
        <dl class="divide-y">
            @foreach($ticket->lines as $item)
                <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <dt>{{ $item['name'] }}<span class="block text-xs text-slate-500">{{ $item['quantity'] }} × {{ rp($item['price']) }}</span></dt>
                    <dd class="font-semibold">{{ rp($item['price']*$item['quantity']) }}</dd>
                </div>
            @endforeach
            <div class="flex flex-wrap justify-between gap-2 pt-3 font-extrabold">
                <dt>Total</dt><dd>{{ rp($ticket->total) }}</dd>
            </div>
        </dl>
        @if($ticket->decision==='pending')
            @if($ticket->approval_expires_at?->isFuture() && $ticket->approval_token)
                <div class="space-y-3 rounded-xl bg-amber-50 p-4">
                    <label for="approval-link" class="font-bold text-amber-950">Menunggu persetujuan pelanggan</label>
                    <p class="text-slate-700">Kirim tautan ini hanya kepada pelanggan yang bersangkutan. Berlaku hingga {{ $ticket->approval_expires_at->format('d/m/Y H:i') }} WIB.</p>
                    <input readonly id="approval-link" class="input" value="{{ $ticket->approvalUrl() }}" @click="$el.select()">
                    <a class="btn" target="_blank" rel="noreferrer" href="{{ $ticket->whatsappUrl() }}">Bagikan penawaran via WhatsApp</a>
                </div>
            @else
                <p class="rounded-xl bg-rose-50 p-3 text-rose-800">Tautan kedaluwarsa. Periksa kembali harga lalu kirim revisi untuk membuat tautan baru.</p>
            @endif
        @elseif($ticket->decided_at)
            <p @class(['rounded-xl p-3 font-semibold','bg-emerald-50 text-emerald-800'=>$ticket->decision==='approved','bg-rose-50 text-rose-800'=>$ticket->decision!=='approved'])>
                {{ $ticket->decision==='approved'?'Disetujui':'Ditolak' }} pelanggan pada {{ $ticket->decided_at->format('d/m/Y H:i') }} WIB
            </p>
        @endif
    @endif
    @if($history->isNotEmpty())
        <details>
            <summary class="font-semibold">Penawaran terdahulu ({{ $history->count() }})</summary>
            @foreach($history as $entry)
                @php($old = json_decode($entry->snapshot,true))
                <div class="mt-3 rounded-xl bg-slate-50 p-3">
                    <b>Versi {{ $entry->version }} · {{ rp($old['total']) }}</b>
                    <p>{{ $old['diagnosis'] }}</p>
                    @foreach($old['lines'] as $item)
                        <p class="text-xs">{{ $item['name'] }} · {{ $item['quantity'] }} × {{ rp($item['price']) }}</p>
                    @endforeach
                    <p class="mt-1 font-semibold">{{ match ($old['decision']) {'approved'=>'Disetujui', 'rejected'=>'Ditolak',default=>'Diganti sebelum ditanggapi'} }}
                        @if($old['decided_at']) · {{ \Illuminate\Support\Carbon::parse($old['decided_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB @endif
                    </p>
                </div>
            @endforeach
        </details>
    @endif
    @if(!$ticket->terminal() && !$ticket->sale_id)
        @if(!$catalog)
            <p class="text-slate-600">Belum ada item yang cocok. Pemilik perlu menambahkan jasa atau suku cadang aktif tanpa varian dan tambahan.</p>
            @if($user->role==='owner')<a class="btn-secondary" href="{{ route('products.create') }}">Tambah item katalog</a>@endif
        @else
            <details @if($errors->hasAny(['diagnosis','lines','lines.*'])) open @endif>
                <summary class="font-bold text-emerald-700 py-2">{{ $ticket->quote_version?'Revisi penawaran':'Buat penawaran' }}</summary>
                <form id="penawaran" method="post" action="{{ route('repairs.quote',$ticket) }}" class="mt-3 space-y-4"
                      x-data="repairQuote(@js($catalog), @js($ticket->lines ?? []))">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $revision }}">
                    @if($ticket->quote_version)
                        <p class="rounded-xl bg-amber-50 p-3 text-amber-900">Periksa harga terbaru dan item yang masih tersedia. Revisi menggantikan tautan serta persetujuan lama. Pelanggan perlu menanggapi kembali.</p>
                    @endif
                    <label class="block"><span class="label">Hasil pemeriksaan untuk pelanggan</span>
                        <textarea class="input" name="diagnosis" required maxlength="1000" rows="3">{{ $ticket->diagnosis }}</textarea>
                    </label>
                    <p class="text-sm text-slate-600">Pilih item tanpa varian atau tambahan. Stok dipotong saat pelunasan.</p>
                    <template x-for="(row,i) in rows" :key="row.key">
                        <div class="space-y-3 rounded-xl border bg-slate-50 p-3">
                            <label class="block">
                                <span class="label" x-text="'Item ' + (i+1)"></span>
                                <select class="input" :name="'lines['+i+'][product_id]'" required :value="row.product" @change="select(row,$event.target.value)">
                                    <option value="">Pilih item katalog</option>
                                    @foreach($catalog as $item)
                                        <option value="{{ $item['id'] }}">{{ $item['label'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <div class="grid grid-cols-[5rem_minmax(0,1fr)_auto] items-end gap-2">
                                <label><span class="label">Jumlah</span>
                                    <input class="input" type="number" min="1" max="999" required :name="'lines['+i+'][quantity]'" x-model.number="row.quantity">
                                </label>
                                <label><span class="label">Harga (Rp)</span>
                                    <input class="input read-only:bg-slate-100" type="number" min="1" max="999999999" required :readonly="!products[row.product]?.flexible"
                                           :name="'lines['+i+'][price]'" x-model.number="row.price">
                                </label>
                                <button type="button" class="btn-secondary px-3" aria-label="Hapus item" :disabled="rows.length===1" @click="rows.splice(i,1)"><x-icon name="trash-2" class="size-4"/></button>
                            </div>
                        </div>
                    </template>
                    <button type="button" class="btn-secondary" @click="add()" :disabled="rows.length>=50"><x-icon name="plus" class="size-4"/> Tambah item</button>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t pt-4">
                        <div><p class="text-xs text-slate-500">Total penawaran</p><strong class="text-lg" x-text="'Rp'+total.toLocaleString('id-ID')"></strong></div>
                        <button class="btn" :disabled="!connected">Kirim penawaran</button>
                    </div>
                    <p class="text-xs text-slate-500">Langkah ini membuat tautan persetujuan. Bagikan sendiri melalui WhatsApp setelah menyimpan.</p>
                </form>
            </details>
        @endif
    @endif
</section>
