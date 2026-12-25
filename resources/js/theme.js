const root = document.documentElement
const systemTheme = matchMedia('(prefers-color-scheme: dark)')
const themeColor = document.querySelector('meta[name="theme-color"]')
const originalColor = themeColor?.content
const preferenceKey = 'dikabari.theme'

function applyTheme(value) {
    const preference = ['light', 'dark'].includes(value) ? value : 'system'
    const dark = preference === 'dark' || (preference === 'system' && systemTheme.matches)
    root.dataset.preference = preference
    root.dataset.theme = dark ? 'dark' : 'light'
    if (themeColor) themeColor.content = dark ? '#0f172a' : originalColor
    for (const select of document.querySelectorAll('[data-theme-picker]')) {
        select.value = preference
        select.title = 'Tema · ' + select.selectedOptions[0].text
    }
}

document.addEventListener('change', ({ target }) => {
    if (!target.matches('[data-theme-picker]')) return
    applyTheme(target.value)
    try { localStorage.setItem(preferenceKey, target.value) } catch {
        // Keep the current page usable when browser storage is disabled.
    }
})
window.addEventListener('storage', event => {
    if (event.key === preferenceKey || event.key === null) applyTheme(event.newValue)
})
systemTheme.addEventListener('change', () => applyTheme(root.dataset.preference))
applyTheme(root.dataset.preference)
