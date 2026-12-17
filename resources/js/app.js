import { Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm'
import './pos.js'
import './repair-quote.js'

Livewire.start()
if ('serviceWorker' in navigator && import.meta.env.PROD) {
    navigator.serviceWorker.register('/sw.js').catch(() => {})
}
// Don't display another account's cached screen on history navigation.
window.addEventListener('pageshow', event => {
    if (event.persisted) window.location.reload()
})
