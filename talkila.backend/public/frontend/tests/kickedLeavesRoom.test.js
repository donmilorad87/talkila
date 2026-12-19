import test from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'

// socketListenFunctions.js is a classic page script: load it with stubbed page globals and take one handler out.
const source = readFileSync(new URL('../assets/js/talk/socketListenFunctions.js', import.meta.url), 'utf8')

function fakePage() {
    const handlers = {}
    const left = []
    const element = { classList: { remove() {}, add() {} }, textContent: '', innerHTML: '' }
    const window = {
        Realtime: {
            private: (channel) => ({ listen: (event, handler) => { handlers[`${channel}:${event}`] = handler } }),
            leave: (channel) => left.push(channel),
        },
    }
    const document = { getElementById: () => element, getElementsByClassName: () => [] }
    const noop = () => {}
    const load = new Function('window', 'document', 'getPoTranslate', 'closePopup', 'hideStuffOnEndCall',
        `${source}\nreturn SingleUserEndCall_Socket_Listen_Function`)
    const listen = load(window, document, (key) => key, noop, noop)
    assert.equal(typeof listen, 'function', 'SingleUserEndCall_Socket_Listen_Function is defined')
    window.reviewPopupOpened = true // openReviewPopup() then returns at once

    return { handlers, left, listen }
}

test('a kicked participant leaves the room channel', () => {
    const page = fakePage()
    page.listen({ user_id: 7, socket_room_id: 3 }, { disconnect() {} })

    page.handlers['user.7:SingleUserEndCall']({ message: 'End Call', is_kicked: true })

    assert.deepEqual(page.left, ['room.3'])
})

test('an ordinary end of call keeps the room channel for the closing events', () => {
    const page = fakePage()
    page.listen({ user_id: 7, socket_room_id: 3 }, { disconnect() {} })

    page.handlers['user.7:SingleUserEndCall']({ message: 'End Call', is_kicked: false })

    assert.deepEqual(page.left, [])
})
