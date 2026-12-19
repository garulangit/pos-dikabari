<label class="theme-picker no-print relative inline-flex min-h-12 min-w-12 shrink-0 items-center justify-center gap-2 rounded-xl font-semibold hover:bg-emerald-500/10 focus-within:ring-2 focus-within:ring-emerald-500">
    <span data-preference-icon="system"><x-icon name="monitor" class="size-5"/></span>
    <span data-preference-icon="light"><x-icon name="sun" class="size-5"/></span>
    <span data-preference-icon="dark"><x-icon name="moon" class="size-5"/></span>
    @if(request()->routeIs('settings.index'))
        <span class="hidden sm:inline">Tema</span>
    @endif
    <select aria-label="Tema tampilan" data-theme-picker class="absolute inset-0 size-full cursor-pointer text-base opacity-0">
        <option value="system">Ikuti sistem</option>
        <option value="light">Terang</option>
        <option value="dark">Gelap</option>
    </select>
</label>
