<section class="card space-y-3 p-5">
    <h2 class="text-lg font-bold">Aktivitas usaha</h2>
    @forelse($events as $event)
        <div class="border-b py-2 text-sm">
            <time>{{ $event->created_at->format('d/m/Y H:i') }} WIB</time>
            · {{ $event->action }} · {{ $event->user_id ? 'Akun #'.$event->user_id : 'Sistem' }}
            @isset($event->details['amount']) · {{ rp($event->details['amount']) }} @endisset
        </div>
    @empty
        <p>Belum ada aktivitas.</p>
    @endforelse
    {{ $events->links() }}
</section>
