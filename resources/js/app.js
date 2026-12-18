import { Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm'
import './pos.js'
import './repair-quote.js'

Livewire.start()

// Keep submitter values intact (admin decisions) while blocking duplicate POSTs.
document.addEventListener('submit', event => {
    const form = event.target
    if (event.defaultPrevented || form.method !== 'post' || form.target) return
    if (form.dataset.submitting) {
        event.preventDefault()
        return
    }
    form.dataset.submitting = '1'
    form.setAttribute('aria-busy', 'true')
    const notice = document.createElement('p')
    notice.setAttribute('role','status')
    notice.textContent = 'Menyimpan…'
    form.append(notice)
    setTimeout(() => {
        delete form.dataset.submitting
        form.removeAttribute('aria-busy')
        notice.remove()
    }, 15000)
})
if ('serviceWorker' in navigator && import.meta.env.PROD) {
    navigator.serviceWorker.register('/sw.js').catch(() => {})
}
// Don't display another account's cached screen on history navigation.
window.addEventListener('pageshow', event => {
    if (event.persisted) window.location.reload()
})
