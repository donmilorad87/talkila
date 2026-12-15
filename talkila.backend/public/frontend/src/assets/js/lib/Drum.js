/**
 * Time dial over a <select>: a 3D cylinder with Drum.FACES faces seen in perspective. The chosen option is on the
 * front face and its neighbours on the faces above and below; faces at the back are relabelled as the drum turns,
 * so any number of options fits. Wheel, drag, arrow keys, the two buttons and a click on a visible face turn it.
 * The <select> stays in the form (hidden) and always holds the chosen value.
 */
export class Drum {
    static #drums = new WeakMap()
    static ROW_HEIGHT_PX = 34 // keep in sync with $drum-row-height in _time-select.scss
    static FACES = 12 // 30 degrees apart: the neighbours are clearly tilted, as on a real drum

    /** The drum already built for this <select>, if any. */
    static for(select) {
        return Drum.#drums.get(select) ?? null
    }

    static wrap(index, count) {
        return count > 0 ? ((index % count) + count) % count : 0
    }

    /** Distance from the axis to a face so that `count` faces of this height close the cylinder. */
    static radius(count, rowHeightPx) {
        return count > 2 ? rowHeightPx / 2 / Math.tan(Math.PI / count) : 0
    }

    /** Signed number of steps from one option to another, going the short way round. */
    static shortestTurn(from, to, count) {
        const forward = Drum.wrap(to - from, count)

        return forward > count / 2 ? forward - count : forward
    }

    constructor(select, { onChange = null } = {}) {
        console.assert(select instanceof HTMLSelectElement, 'Drum: a <select> is required')
        console.assert(onChange === null || typeof onChange === 'function', 'Drum: onChange must be a function')
        this.select = select
        this.onChange = onChange
        this.count = select.options.length
        this.stepDeg = 360 / Drum.FACES
        this.radiusPx = Drum.radius(Drum.FACES, Drum.ROW_HEIGHT_PX)
        this.turns = Math.max(select.selectedIndex, 0) // option steps turned so far; never wrapped, so no long way back
        this.rows = []
        this.root = this.#build()
        select.hidden = true
        select.after(this.root)
        Drum.#drums.set(select, this)
        this.#render()
    }

    /** Shows option number `index` without reporting a change (same as the plugin this replaced). */
    setIndex(index) {
        console.assert(Number.isInteger(index), 'Drum.setIndex: integer expected')
        this.#rotate(Drum.shortestTurn(Drum.wrap(this.turns, this.count), Drum.wrap(index, this.count), this.count))
    }

    turn(steps) {
        if (steps === 0 || this.count === 0) return

        this.#rotate(steps)
        this.onChange?.(this.select)
    }

    #rotate(steps) {
        this.turns += steps
        this.select.selectedIndex = Drum.wrap(this.turns, this.count)
        this.#render()
    }

    #build() {
        const root = document.createElement('div')
        root.className = 'drum'
        root.tabIndex = 0
        root.setAttribute('role', 'spinbutton')
        root.setAttribute('aria-label', this.select.getAttribute('aria-label') || this.select.name)

        this.cylinder = document.createElement('div')
        this.cylinder.className = 'drum__cylinder'
        for (let face = 0; face < Drum.FACES; face++) {
            const row = document.createElement('div')
            row.className = 'drum__row'
            // Face number `face` sits that many steps below face 0.
            row.style.transform = `rotateX(${-face * this.stepDeg}deg) translateZ(${this.radiusPx}px)`
            this.rows.push(row)
            this.cylinder.append(row)
        }

        const viewport = document.createElement('div')
        viewport.className = 'drum__viewport'
        viewport.append(this.cylinder)
        // The faces lie behind the viewport plane and do not receive clicks themselves: work the face out from the height.
        viewport.addEventListener('click', (event) => {
            const box = viewport.getBoundingClientRect()

            this.turn(Math.round((event.clientY - box.top - box.height / 2) / (Drum.ROW_HEIGHT_PX * 0.85)))
        })
        root.append(this.#button(-1, 'up'), viewport, this.#button(1, 'down'))
        root.addEventListener('wheel', (event) => { event.preventDefault(); this.turn(Math.sign(event.deltaY)) }, { passive: false })
        root.addEventListener('keydown', (event) => this.#onKey(event))
        this.#enableDrag(root)

        return root
    }

    #button(steps, direction) {
        const button = document.createElement('button')
        button.type = 'button'
        button.className = `drum__dial drum__dial--${direction}`
        button.tabIndex = -1 // the dial itself takes the arrow keys
        button.setAttribute('aria-hidden', 'true')
        button.addEventListener('click', () => this.turn(steps))

        return button
    }

    #onKey(event) {
        const steps = { ArrowUp: -1, ArrowDown: 1 }[event.key]
        if (steps === undefined) return

        event.preventDefault()
        this.turn(steps)
    }

    #enableDrag(root) {
        let lastY = null
        let dragged = false

        root.addEventListener('pointerdown', (event) => {
            if (event.target.closest('.drum__dial')) return
            lastY = event.clientY
            dragged = false
        })
        root.addEventListener('pointermove', (event) => {
            if (lastY === null) return

            const steps = Math.trunc((lastY - event.clientY) / Drum.ROW_HEIGHT_PX)
            if (steps === 0) return

            root.setPointerCapture(event.pointerId)
            lastY -= steps * Drum.ROW_HEIGHT_PX
            dragged = true
            this.turn(steps)
        })
        for (const type of ['pointerup', 'pointercancel']) root.addEventListener(type, () => { lastY = null })
        // The release of a drag must not count as a click on the face under the pointer.
        root.addEventListener('click', (event) => {
            if (!dragged) return
            dragged = false
            event.stopPropagation()
        }, { capture: true })
    }

    /** How many steps face `face` is below (+) or above (-) the face now at the front. */
    #stepsFromFront(face) {
        return Drum.shortestTurn(Drum.wrap(this.turns, Drum.FACES), face, Drum.FACES)
    }

    #render() {
        const options = this.select.options

        this.cylinder.style.transform = `translateZ(${-this.radiusPx}px) rotateX(${this.turns * this.stepDeg}deg)`
        this.rows.forEach((row, face) => {
            const steps = this.#stepsFromFront(face)

            row.textContent = this.count ? options[Drum.wrap(this.turns + steps, this.count)].text : ''
            row.classList.toggle('drum__row--current', steps === 0)
        })
        this.root.setAttribute('aria-valuetext', options[this.select.selectedIndex]?.text ?? '')
    }
}
