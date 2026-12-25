// Preferences are local to the operator. Keep the index outside Alpine's reactive tree.
window.terminal = config => {
    const storageKey = ['terminal', ...config.account.slice(0, 2)].join(':')
    const pageSize = 48
    const indexed = config.products.map(product => ({
        product,
        text: [product.name, product.sku, product.barcode, product.kind_label].join(' ').toLowerCase(),
    }))
    const categories = [...new Set(config.products.map(p => p.category).filter(Boolean))]
    const ranks = new Map((config.frequent || []).map((id, i) => [Number(id), i]))
    return {
        displayMode: 'photo', section: 'all', favorites: [], categories, visibleProducts: [], hasMore: false,
        limit: pageSize, moreOpen: false, focusMode: false, preferenceError: '', smallScreen: window.innerWidth < 640,
        initTerminal() {
            try {
                const prefs = JSON.parse(localStorage.getItem(storageKey))
                if (['photo', 'compact', 'list'].includes(prefs?.mode)) this.displayMode = prefs.mode
                if (Array.isArray(prefs?.favorites)) this.favorites = prefs.favorites.filter(Number.isSafeInteger)
            } catch {
                this.preferenceError = 'Preferensi tampilan hanya tersedia di halaman ini.'
            }
            this.$watch('search', () => {
                this.limit = pageSize
                if (this.search.trim()) this.filterBy('all')
            })
            this.$watch('count', value => {
                if (!value) this.moreOpen = false
            })
        },
        savePrefs() {
            try {
                localStorage.setItem(storageKey, JSON.stringify({ mode: this.displayMode, favorites: this.favorites }))
            } catch {
                this.preferenceError = 'Preferensi tampilan hanya tersedia di halaman ini.'
            }
        },
        setDisplay(mode) {
            this.displayMode = mode
            this.savePrefs()
            this.$refs.display.close()
            window.scrollTo(0, 0)
        },
        toggleFavorite(id) {
            this.favorites = this.favorites.includes(id) ? this.favorites.filter(item => item !== id) : [...this.favorites, id]
            this.savePrefs()
        },
        filterBy(section, category = '') {
            this.section = section
            this.category = category
            this.limit = pageSize
            window.scrollTo(0, 0)
        },
        filteredProducts() {
            const term = this.search.trim().toLowerCase()
            const favorites = new Set(this.favorites)
            const products = indexed.filter(({text, product: p}) =>
                (!term || text.includes(term)) &&
                (!this.category || p.category === this.category) &&
                (this.section !== 'favorites' || favorites.has(p.id)) &&
                (this.section !== 'frequent' || ranks.has(p.id))
            ).map(item => item.product)
            if (this.section === 'frequent') products.sort((a, b) => ranks.get(a.id) - ranks.get(b.id))
            return products
        },
        updateCatalog() {
            const matches = this.filteredProducts()
            this.visibleProducts = matches.slice(0, this.limit)
            this.hasMore = matches.length > this.limit
        },
        loadMore() {
            this.limit += pageSize
        },
        scan() {
            const code = this.search.trim()
            if (!code) return
            const matches = this.filteredProducts()
            const match = config.products.find(p => p.barcode === code || p.sku === code)
                ?? (matches.length === 1 ? matches[0] : null)
            if (match && this.remaining(match) > 0) {
                this.choose(match)
                this.search = ''
            } else if (match) {
                this.error = 'Stok tidak cukup untuk menambah item.'
            }
        },
        checkoutDisabled() {
            return !this.ready || this.busy || !!this.pending || this.stale || !this.count || this.total <= 0 ||
                this.total > 999999999999 || this.discount < 0 || !Number.isInteger(this.total) || this.offline
        },
        async fullscreen() {
            if (document.fullscreenElement) {
                await document.exitFullscreen()
            } else if (document.fullscreenEnabled) {
                try {
                    await document.documentElement.requestFullscreen()
                } catch {
                    this.preferenceError = 'Peramban menolak mode layar penuh.'
                }
            } else {
                this.focusMode = !this.focusMode
            }
        },
    }
}
