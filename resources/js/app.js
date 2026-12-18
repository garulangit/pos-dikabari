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

// Keep login navigation on the browser's HTTPS origin behind reverse proxies.
const login = document.querySelector('form[data-login]')
login?.addEventListener('submit', async event => {
    event.preventDefault()
    const button = login.querySelector('[type=submit]')
    if (button.disabled) return
    const error = login.querySelector('[data-login-error]')
    error.hidden = true
    button.disabled = true
    button.setAttribute('aria-busy', 'true')
    const controller = new AbortController()
    const timeout = setTimeout(() => controller.abort(), 20000)
    try {
        const response = await fetch(login.action, {
            method: 'POST', body: new FormData(login), mode: 'same-origin',
            headers: { Accept: 'application/json' }, signal: controller.signal,
        })
        if (response.redirected) {
            location.replace(response.url)
            return
        }
        const result = await response.json()
        if (response.ok && result.destination?.startsWith('/') &&
            new URL(result.destination, location.href).origin === location.origin) {
            location.replace(result.destination)
            return
        }
        error.textContent = response.status === 419 ? 'Sesi habis. Muat ulang halaman.'
            : response.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebentar.'
            : Object.values(result.errors || {}).flat()[0] || 'Tidak dapat masuk. Coba lagi.'
    } catch {
        error.textContent = 'Respons terputus. Muat ulang untuk memeriksa sesi masuk.'
    } finally {
        clearTimeout(timeout)
        button.disabled = false
        button.removeAttribute('aria-busy')
    }
    error.hidden = false
})
