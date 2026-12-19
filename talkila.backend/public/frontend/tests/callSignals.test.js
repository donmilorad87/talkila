import test from 'node:test'
import assert from 'node:assert/strict'
import { CALL_SIGNALS, sendCallEvent } from '../src/assets/js/realtime/callSignals.js'

const call = { user_id: 7, socket_room_id: 3 }

function fakes({ whisperFails = false } = {}) {
    const sent = { whispers: [], posts: [], toasts: [], errors: [] }
    const realtime = {
        private: (name) => ({
            whisper: (event, data) => {
                sent.whispers.push({ channel: name, event, data })
                return whisperFails ? Promise.reject(new Error('403')) : Promise.resolve({ ok: true })
            },
        }),
    }
    const post = (data) => {
        sent.posts.push(data)
        return Promise.resolve({ message: 'from the API' })
    }
    const deps = { realtime, post, toast: (m) => sent.toasts.push(m), report: (e) => sent.errors.push(e) }
    return { sent, deps }
}

test('only the reconnect signal is whispered to the room, with the default user_id and the event code', async () => {
    const { sent, deps } = fakes()
    await sendCallEvent(160, {}, call, deps)

    assert.equal(sent.posts.length, 0)
    assert.deepEqual(sent.whispers, [{ channel: 'room.3', event: 160, data: { user_id: 7, event: 160 } }])
    assert.deepEqual(sent.toasts, [CALL_SIGNALS[160].message])
    assert.deepEqual(Object.keys(CALL_SIGNALS), ['160'])
})

test('state actions and anything carrying money still go through the API', async () => {
    const { sent, deps } = fakes()
    // KICK, PICKUP, HANGUP, DECLINE, EXTEND_CALL_SUCCESSFUL, EXTEND_CALL_REQUEST/ACCEPT/REJECT/CANCELLED, AUDIO_OFF,
    // and the teacher's mic/camera orders (SUPPLIER_SET_CLIENT_AUDIO_OFF/_ON, VIDEO_OFF/_ON): the server keeps them
    const stateful = [108, 10, 11, 9, 53, 57, 55, 56, 58, 20, 104, 105, 106, 107]
    for (const code of stateful) await sendCallEvent(code, { client_id: 5 }, call, deps)

    assert.equal(sent.whispers.length, 0)
    assert.deepEqual(sent.posts.map((p) => p.event), stateful)
    assert.deepEqual(sent.posts[0], { client_id: 5, user_id: 7, event: 108 })
    assert.equal(sent.toasts.length, stateful.length)
    assert.equal(sent.toasts[0], 'from the API')

    await sendCallEvent(104, { user_id: 12 }, call, deps)
    assert.equal(sent.posts.at(-1).user_id, 12, 'a mic/camera order keeps the student it is about')
})

test('an unknown (undefined) event is not whispered', async () => {
    const { sent, deps } = fakes()
    await sendCallEvent(undefined, {}, call, deps)
    assert.equal(sent.whispers.length, 0)
    assert.equal(sent.posts.length, 1)
})

test('a refused whisper is reported, not swallowed', async () => {
    const { sent, deps } = fakes({ whisperFails: true })
    await sendCallEvent(160, {}, call, deps)

    assert.equal(sent.errors.length, 1)
    assert.deepEqual(sent.toasts, [])
})
