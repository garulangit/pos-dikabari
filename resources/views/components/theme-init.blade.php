{{-- Apply the saved palette before CSS paints. Error pages must work without a build manifest. --}}
@props(['minimal' => false])
<script nonce="{{ Vite::cspNonce() }}">
    (() => {
        let preference = 'system'
        try {
            const saved = localStorage.getItem('dikabari.theme')
            if (saved === 'light' || saved === 'dark') preference = saved
        } catch {}
        const dark = preference === 'dark' || (preference === 'system' && matchMedia('(prefers-color-scheme: dark)').matches)
        document.documentElement.dataset.theme = dark ? 'dark' : 'light'
        document.documentElement.dataset.preference = preference
    })()
</script>
@unless($minimal)
    @vite('resources/js/theme.js')
@endunless
