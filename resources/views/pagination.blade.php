@if($paginator->hasPages())
<nav aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-between gap-2 text-sm text-slate-600">
    <p class="text-xs font-medium sm:text-sm">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>
    <div class="flex gap-2">
        @foreach(['prev'=>[$paginator->previousPageUrl(),'Sebelumnya','chevron-left'],'next'=>[$paginator->nextPageUrl(),'Berikutnya','chevron-right']] as $direction=>[$url,$label,$icon])
            @if($url)
                <a rel="{{ $direction }}" href="{{ $url }}" class="btn-secondary px-3" aria-label="{{ $label }}">
                    <x-icon :name="$icon" class="size-4"/><span class="hidden sm:inline">{{ $label }}</span>
                </a>
            @else
                <span aria-disabled="true" class="btn-secondary px-3 opacity-50">
                    <x-icon :name="$icon" class="size-4"/><span class="hidden sm:inline">{{ $label }}</span>
                </span>
            @endif
        @endforeach
    </div>
</nav>
@endif
