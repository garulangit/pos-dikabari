<x-layout title="Kelola usaha">
    @php
        $tones = ['pending'=>'bg-amber-50','rejected'=>'bg-rose-50',
            'active' => 'bg-emerald-50 text-emerald-800', 'trial' => 'bg-sky-50 text-sky-800',
            'expired' => 'bg-amber-50 text-amber-900', 'suspended' => 'bg-rose-50 text-rose-800',
        ];
        $events = ['platform.trial'=>'Trial disetujui','platform.reject'=>'Pendaftaran ditolak',
            'platform.settings' => 'Paket diperbarui', 'platform.renew' => 'Langganan ditambah',
            'platform.suspend' => 'Usaha ditangguhkan', 'platform.resume' => 'Penangguhan dicabut',
            'platform.admin' => 'Akun superadmin dibuat',
        ];
    @endphp
    <div class="space-y-5">
        <section aria-label="Jumlah usaha berdasarkan status" class="grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach($statuses as $key => $label)
                <a href="{{ route('admin.index',['status'=>$key]) }}" class="card p-4 sm:p-5 hover:border-emerald-600">
                    <span class="badge {{ $tones[$key] }}">{{ $label }}</span>
                    <span class="mt-2 block text-2xl font-extrabold">{{ number_format($counts[$key] ?? 0, 0, ',', '.') }}</span>
                </a>
            @endforeach
        </section>
        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_320px]">
            <section class="card min-w-0 p-4 sm:p-6">
                <h2 class="text-lg font-bold">Daftar usaha <span class="text-sm text-slate-500">({{ $businesses->total() }})</span></h2>
                <form action="{{ route('admin.index') }}" method="get" class="mt-4 grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto_auto]">
                    <input class="input" type="search" name="q" maxlength="100" placeholder="Nama usaha atau email pemilik" aria-label="Nama usaha atau email pemilik" value="{{ request('q') }}">
                    <select class="input" name="status" aria-label="Status usaha">
                        <option value="">Semua status</option>
                        @foreach($statuses as $key=>$label)
                            <option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="btn-secondary" type="submit"><x-icon name="search" class="size-4"/> Cari</button>
                </form>
                <div class="mt-3 divide-y">
                    @forelse($businesses as $business)
                        @php
                            $end = $business->subscription_ends_at ?? $business->trial_ends_at;
                            $revision = \App\Http\Controllers\AdminController::revision($business);
                            $suspended = $business->state === 'suspended';
                        @endphp
                        <details class="group py-4">
                            <summary class="flex list-none flex-wrap items-center gap-3">
                                <span class="min-w-0 basis-full sm:flex-1">
                                    <strong class="break-words">{{ $business->name }}</strong>
                                    <span class="text-xs text-slate-500">#{{ $business->id }}</span>
                                    <span class="mt-1 block break-all text-sm text-slate-600">{{ $business->users->first()?->username ?? $business->users->first()?->email }} · {{ $business->phone }}</span>
                                </span>
                                <span class="badge {{ $tones[$business->state] }}">{{ $statuses[$business->state] }}</span>
                                <span class="ml-auto inline-flex items-center gap-1 font-bold text-emerald-700">Kelola <x-icon name="chevron-down" class="size-4 group-open:rotate-180"/></span>
                            </summary>
                            <div class="mt-4 space-y-4 rounded-xl bg-slate-50 p-4">
                                <dl class="space-y-2 text-sm">
                                    <div class="flex flex-wrap justify-between gap-1">
                                        <dt class="text-slate-600">Pemilik</dt><dd class="min-w-0 break-words font-semibold">{{ $business->users->first()?->name ?? '—' }}</dd>
                                    </div>
                                    <div class="flex flex-wrap justify-between gap-1">
                                        <dt class="text-slate-600">Akhir masa {{ $business->subscription_ends_at ? 'langganan' : 'uji coba' }}</dt>
                                        <dd class="font-semibold">{{ $end ? $end->format('d/m/Y H:i').' WIB' : '—' }}</dd>
                                    </div>
                                </dl>
                                @if($business->state==='pending')
                                <form method="post" action="{{ route('admin.manage',$business->id) }}" class="flex flex-wrap gap-2">
                                    <input class="input" name="note" maxlength="200" placeholder="Catatan persetujuan atau alasan penolakan" aria-label="Catatan keputusan">
                                    @csrf
                                    <input type="hidden" name="revision" value="{{ $revision }}">
                                    @if($platform->trial_days)
                                    <button class="btn" name="action" value="trial">Setujui trial {{ $platform->trial_days }} hari</button>
                                    @endif
                                    <button class="btn-danger" name="action" value="reject" @click="if(!confirm('Tolak pendaftaran?')) $event.preventDefault()">Tolak</button>
                                </form>
                                @endif
                                @unless($suspended || $business->state==='rejected')
                                    <form action="{{ route('admin.manage', $business->id) }}" method="post" class="space-y-2 border-t pt-3"
                                          @submit="if (!confirm('Pembayaran sudah diterima dan durasi langganan sudah sesuai?')) $event.preventDefault()">
                                        @csrf
                                        <input type="hidden" name="revision" value="{{ $revision }}">
                                        <input type="hidden" name="action" value="renew">
                                        <label class="label">Diterima (Rp, kosong untuk tarif standar)
                                            <input class="input" name="amount" type="number" min="0" placeholder="{{ rp($platform->monthly_price) }} / bulan">
                                        </label>
                                        <input class="input" name="note" maxlength="200" placeholder="Catatan pembayaran" aria-label="Catatan pembayaran">
                                        <p class="text-xs leading-5 text-slate-600">Tambahan waktu dihitung dari akhir masa aktif atau mulai hari ini jika sudah kedaluwarsa. Pastikan pembayaran diterima sebelum menyimpan.</p>
                                        <div class="flex flex-wrap gap-2">
                                            <select name="months" aria-label="Durasi langganan" class="input flex-1 basis-28">
                                                @foreach(range(1,12) as $month)
                                                    <option value="{{ $month }}">{{ $month }} bulan</option>
                                                @endforeach
                                            </select>
                                            <button class="btn" type="submit">{{ $business->state === 'active' ? 'Perpanjang' : 'Aktifkan' }} langganan</button>
                                        </div>
                                    </form>
                                @endunless
                                @if($business->approval==="approved")
                                <form method="post" action="{{ route('admin.manage', $business->id) }}" class="border-t pt-3"
                                      @submit="if (!confirm('Terapkan perubahan akses untuk usaha ini?')) $event.preventDefault()">
                                    @csrf
                                    <input type="hidden" name="revision" value="{{ $revision }}">
                                    <input type="hidden" name="action" value="{{ $suspended ? 'resume' : 'suspend' }}">
                                    <p class="mb-3 text-xs leading-5 text-slate-600">{{ $suspended ? 'Mencabut penangguhan tidak memperpanjang langganan.' : 'Penangguhan menghentikan akses operasional pemilik dan kasir.' }}</p>
                                    <button type="submit" class="{{ $suspended ? 'btn-secondary' : 'btn-danger' }}">{{ $suspended ? 'Cabut penangguhan' : 'Tangguhkan usaha' }}</button>
                                </form>
                                @endif
                            </div>
                        </details>
                    @empty
                        <div class="py-10 text-center">
                            <x-icon name="store" class="mx-auto mb-3 size-9 text-emerald-700"/>
                            @if(request()->filled('q') || request()->filled('status'))
                                <p class="mb-3 font-semibold">Usaha tidak ditemukan.</p>
                                <a class="btn-secondary" href="{{ route('admin.index') }}">Lihat semua usaha</a>
                            @else
                                <p class="font-semibold">Belum ada usaha terdaftar.</p>
                            @endif
                        </div>
                    @endforelse
                </div>
                {{ $businesses->links() }}
            </section>
            <section class="card min-w-0 p-5 sm:p-6">
                <h2 class="text-lg font-bold">Paket langganan</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">Perubahan masa uji coba berlaku untuk pendaftaran baru.</p>
                <form action="{{ route('admin.platform') }}" method="post" class="mt-4 space-y-4">
                    @csrf @method('PUT')
                    <label class="label">Harga per bulan (Rp)
                        <input class="input mt-1" type="number" name="monthly_price" inputmode="numeric" min="1" max="1000000000" value="{{ old('monthly_price',$platform->monthly_price) }}" required>
                    </label>
                    <label class="label">Masa uji coba (hari)
                        <input class="input mt-1" type="number" name="trial_days" inputmode="numeric" min="0" max="365" value="{{ old('trial_days',$platform->trial_days) }}" required>
                    </label>
                    <p class="text-xs text-slate-500">Isi 0 untuk menonaktifkan uji coba.</p>
                    <button class="btn w-full" type="submit">Simpan paket</button>
                </form>
            </section>
        </div>
        <section class="card p-4 sm:p-6">
            <h2 class="text-lg font-bold">Riwayat aktivitas admin</h2>
            <ul class="my-2 divide-y">
                @forelse($logs as $log)
                    <li class="grid items-start gap-2 py-3 sm:grid-cols-[170px_1fr_1fr]">
                        <time class="text-xs text-slate-600">{{ $log->created_at->format('d/m/Y H:i') }} WIB</time>
                        <div class="min-w-0">
                            <strong>{{ $events[$log->action] ?? 'Perubahan platform' }}</strong>
                            @if(!empty($log->details['note']))<p class="text-sm break-words">{{ $log->details['note'] }}</p>@endif
                            @if($log->merchant)
                                <p class="break-words text-sm text-slate-600">{{ $log->merchant->name }} #{{ $log->merchant_id }}</p>
                            @endif
                            @if($log->action==='platform.renew')
                                <p class="text-xs text-slate-600">@isset($log->details['amount']){{ rp($log->details['amount']) }} · @endisset {{ $log->details['months'] }} bulan sampai {{ $log->details['to'] }} WIB</p>
                            @elseif($log->action==='platform.settings')
                                <p class="text-xs text-slate-600">{{ rp($log->details['after']['monthly_price']) }} per bulan · Uji coba {{ $log->details['after']['trial_days'] }} hari</p>
                            @endif
                        </div>
                        <p class="break-all text-sm text-slate-600 sm:text-right">{{ $log->user?->email ?? 'Terminal server' }}</p>
                    </li>
                @empty
                    <li class="py-5 text-slate-600">Belum ada aktivitas admin.</li>
                @endforelse
            </ul>
            {{ $logs->links() }}
        </section>
    </div>
</x-layout>
