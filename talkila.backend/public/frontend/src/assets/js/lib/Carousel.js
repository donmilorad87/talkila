/**
 * Sliding carousel. Wraps the children of the root element in the structure the stylesheet expects
 * (.owl-stage-outer > .owl-stage > .owl-item, .owl-nav, .owl-dots) and slides the stage with a CSS transform.
 *
 * Events are dispatched on the root element as "carousel:change" (before a move), "carousel:changed" and
 * "carousel:translated"; `event.detail` is { item: { index, count }, direction } where direction is "left" or
 * "right" after a drag and null otherwise. Listeners stay on the element, so they survive destroy() + new Carousel().
 */
export class Carousel {
    static #carousels = new WeakMap()

    static DEFAULTS = {
        items: 3, margin: 0, stagePadding: 0, startPosition: 0, loop: false, center: false, autoWidth: false,
        nav: false, dots: true, autoplay: false, autoplayHoverPause: false, autoplayTimeoutMs: 5000, responsive: {},
        onInitialized: null, onChanged: null, onTranslated: null,
    }

    static SLIDE_MS = 250
    static DRAG_START_PX = 6
    static DRAG_COMMIT_PX = 40

    static #element(target) {
        return typeof target === 'string' ? document.querySelector(target) : target
    }

    /** The carousel running on this element (or selector), if any. */
    static get(target) {
        return Carousel.#carousels.get(Carousel.#element(target)) ?? null
    }

    /** Options with the widest breakpoint that is not wider than the viewport applied. */
    static settingsFor(options, viewportWidthPx) {
        const settings = { ...Carousel.DEFAULTS, ...options }
        const breakpoints = Object.keys(settings.responsive).map(Number).filter((minWidth) => minWidth <= viewportWidthPx)

        return breakpoints.length ? { ...settings, ...settings.responsive[Math.max(...breakpoints)] } : settings
    }

    static itemWidth(stageWidthPx, items, marginPx) {
        return (stageWidthPx - marginPx * (items - 1)) / items
    }

    /** Index after moving by `delta`, staying inside 0..maxIndex or wrapping around when looping. */
    static step(index, delta, maxIndex, loop) {
        const next = index + delta

        if (next > maxIndex) return loop ? 0 : maxIndex
        if (next < 0) return loop ? maxIndex : 0

        return next
    }

    constructor(target, options = {}) {
        const root = Carousel.#element(target)
        console.assert(root instanceof HTMLElement, 'Carousel: element not found', target)
        console.assert(options !== null && typeof options === 'object', 'Carousel: options must be an object')
        Carousel.get(root)?.destroy()

        this.root = root
        this.options = options
        this.settings = Carousel.settingsFor(options, window.innerWidth)
        this.index = 0
        this.maxIndex = 0
        this.offsets = []
        this.autoplayTimer = null
        this.listeners = new AbortController()
        this.#build()
        Carousel.#carousels.set(root, this)

        this.index = Math.min(this.settings.startPosition, Math.max(this.items.length - 1, 0))
        this.refresh()
        this.resizeObserver = new ResizeObserver(() => this.refresh())
        this.resizeObserver.observe(root)
        this.#startAutoplay()
        this.#emit('initialized', null)
        this.#emit('changed', null)
    }

    get items() {
        return Array.from(this.stage.children)
    }

    next(direction = null) { return this.to(Carousel.step(this.index, 1, this.maxIndex, this.settings.loop), direction) }

    prev(direction = null) { return this.to(Carousel.step(this.index, -1, this.maxIndex, this.settings.loop), direction) }

    /** Slides to item `index`; returns false when it is already there. */
    to(index, direction = null) {
        const target = Math.min(Math.max(Number(index) || 0, 0), this.maxIndex)
        if (target === this.index) return false

        this.#emit('change', direction)
        this.index = target
        this.#position(true)
        this.#emit('changed', direction)
        window.setTimeout(() => this.#emit('translated', direction), Carousel.SLIDE_MS)

        return true
    }

    /** Removes item `index` and lays the rest out again. */
    remove(index) {
        this.items[index]?.remove()
        this.index = Math.min(this.index, Math.max(this.items.length - 1, 0))
        this.refresh()
        this.#emit('changed', null)
    }

    /** Recomputes sizes; called by itself when the element is resized or becomes visible. */
    refresh() {
        const settings = this.settings = Carousel.settingsFor(this.options, window.innerWidth)
        const viewportWidth = this.stageOuter.clientWidth
        const innerWidth = viewportWidth - settings.stagePadding * 2
        const width = settings.autoWidth ? null : Carousel.itemWidth(innerWidth, settings.items, settings.margin)
        let offset = 0

        this.stage.style.paddingInline = `${settings.stagePadding}px`
        this.offsets = []
        this.widths = []

        for (const item of this.items) {
            item.style.width = width === null ? 'auto' : `${width}px`
            item.style.marginRight = `${settings.margin}px`
            const itemWidth = width ?? item.getBoundingClientRect().width
            this.offsets.push(offset)
            this.widths.push(itemWidth)
            offset += itemWidth + settings.margin
        }

        this.stageWidth = Math.max(offset - settings.margin, 0) + settings.stagePadding * 2
        // Wider than the content: the last item keeps its margin, and a too narrow stage would wrap it to a new row.
        this.stage.style.width = `${Math.ceil(offset + settings.stagePadding * 2) + 1}px`
        this.maxTranslate = Math.max(this.stageWidth - viewportWidth, 0)
        this.innerWidth = innerWidth
        this.maxIndex = this.#maxIndex()
        this.index = Math.min(this.index, this.maxIndex)
        this.#renderDots()
        this.#position(false)
    }

    /** Puts the children back where they were; listeners added with on() stay on the element. */
    destroy() {
        window.clearInterval(this.autoplayTimer)
        this.resizeObserver?.disconnect()
        this.listeners.abort()
        this.root.append(...this.items.map((item) => item.firstElementChild).filter(Boolean))
        for (const part of [this.stageOuter, this.nav, this.dots]) part.remove()
        this.root.classList.remove('owl-loaded', 'owl-drag')
        Carousel.#carousels.delete(this.root)
    }

    /** Listens for "change", "changed" or "translated"; the handler receives the event detail. */
    on(name, handler) {
        this.root.addEventListener(`carousel:${name}`, (event) => handler(event.detail))

        return this
    }

    #maxIndex() {
        const count = this.items.length
        if (count === 0) return 0
        if (this.settings.center) return count - 1
        if (!this.settings.autoWidth) return Math.max(count - this.settings.items, 0)

        const firstAtEnd = this.offsets.findIndex((offset) => offset >= this.maxTranslate - 1)

        return firstAtEnd === -1 ? count - 1 : firstAtEnd
    }

    #translateFor(index) {
        if (this.offsets.length === 0) return 0
        const centring = this.settings.center ? (this.innerWidth - this.widths[index]) / 2 : 0

        return Math.min(Math.max(this.offsets[index] - centring, 0), this.maxTranslate)
    }

    #position(animate, dragPx = 0) {
        const visible = this.settings.autoWidth || this.settings.center ? 1 : this.settings.items

        this.stage.style.transition = animate ? `transform ${Carousel.SLIDE_MS}ms ease` : 'none'
        this.stage.style.transform = `translate3d(${-(this.#translateFor(this.index) - dragPx)}px, 0, 0)`
        this.items.forEach((item, position) => {
            item.classList.toggle('active', position >= this.index && position < this.index + visible)
            item.classList.toggle('center', this.settings.center && position === this.index)
        })
        this.prevButton.classList.toggle('disabled', !this.settings.loop && this.index === 0)
        this.nextButton.classList.toggle('disabled', !this.settings.loop && this.index >= this.maxIndex)
        Array.from(this.dots.children).forEach((dot, page) => dot.classList.toggle('active', page === this.#page()))
    }

    #pageSize() {
        return this.settings.autoWidth || this.settings.center ? 1 : this.settings.items
    }

    #page() {
        return this.index >= this.maxIndex ? this.dots.children.length - 1 : Math.floor(this.index / this.#pageSize())
    }

    #renderDots() {
        const pages = this.maxIndex > 0 ? Math.ceil(this.maxIndex / this.#pageSize()) + 1 : 1
        this.dots.classList.toggle('disabled', !this.settings.dots || pages < 2)
        this.nav.classList.toggle('disabled', !this.settings.nav)
        if (this.dots.children.length === pages) return

        this.dots.replaceChildren(...Array.from({ length: pages }, (_, page) => {
            const dot = this.#button('owl-dot', `${page + 1} / ${pages}`, () => this.to(page * this.#pageSize()))
            dot.append(document.createElement('span'))

            return dot
        }))
    }

    #button(className, label, onClick) {
        const button = document.createElement('button')
        button.type = 'button'
        button.className = className
        button.setAttribute('aria-label', label)
        button.addEventListener('click', onClick)

        return button
    }

    #build() {
        this.stage = document.createElement('div')
        this.stage.className = 'owl-stage'
        this.stage.append(...Array.from(this.root.children).map((child) => {
            const item = document.createElement('div')
            item.className = 'owl-item'
            item.append(child)

            return item
        }))
        this.stageOuter = document.createElement('div')
        this.stageOuter.className = 'owl-stage-outer'
        this.stageOuter.append(this.stage)

        this.prevButton = this.#button('owl-prev', 'Previous', () => this.prev())
        this.nextButton = this.#button('owl-next', 'Next', () => this.next())
        this.prevButton.textContent = '‹'
        this.nextButton.textContent = '›'
        this.nav = document.createElement('div')
        this.nav.className = 'owl-nav'
        this.nav.append(this.prevButton, this.nextButton)
        this.dots = document.createElement('div')
        this.dots.className = 'owl-dots'

        this.root.replaceChildren(this.stageOuter, this.nav, this.dots)
        this.root.classList.add('owl-carousel', 'owl-loaded', 'owl-drag')
        this.#enableDrag()
    }

    #enableDrag() {
        const signal = this.listeners.signal
        let startX = null
        let dragPx = 0

        this.stageOuter.addEventListener('pointerdown', (event) => {
            if (event.button !== 0) return
            startX = event.clientX
            dragPx = 0
        }, { signal })
        this.stageOuter.addEventListener('pointermove', (event) => {
            if (startX === null) return
            const moved = event.clientX - startX
            if (dragPx === 0 && Math.abs(moved) < Carousel.DRAG_START_PX) return

            this.stageOuter.setPointerCapture(event.pointerId)
            dragPx = moved
            this.#position(false, dragPx)
        }, { signal })

        const release = () => {
            if (startX === null) return
            const moved = dragPx
            startX = null
            dragPx = 0
            if (moved === 0) return

            // A drag must not also "click" the slide it started on.
            this.stageOuter.addEventListener('click', (event) => { event.preventDefault(); event.stopPropagation() }, { capture: true, once: true, signal })
            const slid = Math.abs(moved) >= Carousel.DRAG_COMMIT_PX && (moved < 0 ? this.next('left') : this.prev('right'))
            if (!slid) this.#position(true)
        }

        this.stageOuter.addEventListener('pointerup', release, { signal })
        this.stageOuter.addEventListener('pointercancel', release, { signal })
        this.stageOuter.addEventListener('dragstart', (event) => event.preventDefault(), { signal })
    }

    #startAutoplay() {
        if (!this.settings.autoplay) return
        let paused = false

        if (this.settings.autoplayHoverPause) {
            this.root.addEventListener('mouseenter', () => { paused = true }, { signal: this.listeners.signal })
            this.root.addEventListener('mouseleave', () => { paused = false }, { signal: this.listeners.signal })
        }

        this.autoplayTimer = window.setInterval(() => {
            if (paused || document.hidden) return
            if (!this.next()) this.to(0) // at the last slide: start over
        }, this.settings.autoplayTimeoutMs)
    }

    #emit(name, direction) {
        const detail = { item: { index: this.index, count: this.items.length }, direction }
        const callback = this.settings[`on${name[0].toUpperCase()}${name.slice(1)}`]

        this.root.dispatchEvent(new CustomEvent(`carousel:${name}`, { detail }))
        if (typeof callback === 'function') callback(detail)
    }
}
