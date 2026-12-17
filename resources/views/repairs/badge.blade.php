<span class="badge {{ match($ticket->status) {
    'cancelled','unrepairable','rejected'=>'bg-rose-50 text-rose-800',
    'approval','waiting_parts'=>'bg-amber-50 text-amber-900',
    'completed','ready'=>'bg-emerald-50 text-emerald-800',
    default=>'bg-sky-50 text-sky-800',
} }}">{{ $statuses[$ticket->status] }}</span>
