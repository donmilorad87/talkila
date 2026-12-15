import { Drum } from '../lib/Drum.js'

/** Start/end time picker (partials/components/time-select): four drums and the "12:00" read-outs above them. */
export class TimeSelect {
    /** <select> name => class of the read-out that shows its value. */
    static READOUTS = { from_hours: 'fromHours', from_minutes: 'fromMinutes', to_hours: 'toHours', to_minutes: 'toMinutes' }

    /** Turns every time <select> inside `root` into a drum. */
    static init(root = document) {
        console.assert(root instanceof Node, 'TimeSelect.init: a DOM node is required')

        for (const select of root.querySelectorAll('.date_range select.date')) {
            console.assert(select.name in TimeSelect.READOUTS, 'TimeSelect: unexpected select', select.name)
            if (!Drum.for(select)) new Drum(select, { onChange: TimeSelect.show })
            TimeSelect.show(select)
        }
    }

    /** Sets the picker inside `parent` to from..to, e.g. set(popup, '10', '00', '11', '30'). */
    static set(parent, fromHours, fromMinutes, toHours, toMinutes) {
        console.assert(parent instanceof Element, 'TimeSelect.set: parent element is required')
        const values = { from_hours: fromHours, from_minutes: fromMinutes, to_hours: toHours, to_minutes: toMinutes }

        for (const [name, value] of Object.entries(values)) {
            const select = parent.getElementsByClassName(name)[0]
            const index = select ? Array.from(select.options).findIndex((option) => option.value === value) : -1

            if (index === -1) {
                console.warn('TimeSelect.set: no option', name, value)
                continue
            }

            Drum.for(select)?.setIndex(index)
            select.selectedIndex = index
            TimeSelect.show(select)
        }
    }

    static show(select) {
        const readout = select.closest('.date_range')?.getElementsByClassName(TimeSelect.READOUTS[select.name])[0]

        if (readout) readout.textContent = select.value
    }
}
