import test from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { CALL_SIGNALS } from '../src/assets/js/realtime/callSignals.js'

// socketListenFunctions.js is a classic page script: load it with stubbed page globals and take the listeners out.
const source = readFileSync(new URL('../assets/js/talk/socketListenFunctions.js', import.meta.url), 'utf8')

function fakePage() {
    const handlers = {}
    const switched = []
    const channel = (name) => {
        const api = {
            listen: (event, handler) => { handlers[`${name}:${event}`] = handler; return api },
            listenForWhisper: (event, handler) => { handlers[`${name}:client-${event}`] = handler; return api },
        }
        return api
    }
    const window = { Realtime: { private: channel }, callSignals: CALL_SIGNALS }
    const load = new Function('window', 'Events', 'mute', 'unmute', 'muteVideo', 'unmuteVideo', 'twilioRoom',
        `${source}\nreturn { ClientCallActions_Socket_Listen_Function, ReconnectToRoom_Socket_Listen_Function }`)
    const record = (what) => (arg) => switched.push([what, arg])
    const listeners = load(window, { RECONNECT_TO_ROOM: 160 }, record('mute'), record('unmute'), record('muteVideo'),
        record('unmuteVideo'), null)
    return { handlers, switched, listeners }
}

test('a teacher mic/camera order whispered to the room switches only the student it is about', () => {
    const page = fakePage()
    page.listeners.ClientCallActions_Socket_Listen_Function({ user_id: 7, socket_room_id: 3 })

    page.handlers['room.3:client-104']({ user_id: 12, from_user_id: 1 })
    assert.deepEqual(page.switched, [], 'another student: nothing changes')

    page.handlers['room.3:client-104']({ user_id: 7, from_user_id: 1 })
    page.handlers['room.3:client-105']({ user_id: '7', from_user_id: 1 })
    page.handlers['room.3:client-106']({ user_id: 7, from_user_id: 1 })
    page.handlers['room.3:client-107']({ user_id: 7, from_user_id: 1 })
    assert.deepEqual(page.switched, [['mute', false], ['unmute', false], ['muteVideo', false], ['unmuteVideo', false]])
})

test('the broadcast ClientCallActions (API path, mobile apps) still switches as before', () => {
    const page = fakePage()
    page.listeners.ClientCallActions_Socket_Listen_Function({ user_id: 7, socket_room_id: 3 })

    page.handlers['user.7:ClientCallActions']({ action_on: 'voice', action: 'off' })
    assert.deepEqual(page.switched, [['mute', false]])
})

test('a reconnect signal is heard both as a whisper on the room and as the broadcast event', () => {
    const page = fakePage()
    page.listeners.ReconnectToRoom_Socket_Listen_Function({ user_id: 7, socket_room_id: 3 })

    assert.equal(typeof page.handlers['room.3:client-160'], 'function')
    assert.equal(typeof page.handlers['user.7:ReconnectToRoom'], 'function')
    page.handlers['room.3:client-160']({ from_user_id: 9 }) // twilioRoom is null: nothing to do, and no error
})
