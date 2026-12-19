import test from 'node:test'
import assert from 'node:assert/strict'
import { Realtime } from '../src/assets/js/realtime/Realtime.js'

// A fake EventSource that records what it was opened with and lets a test push server events into it.
class FakeEventSource {
    static instances = []

    constructor(url) {
        this.url = url
        this.readyState = 0
        this.listeners = {}
        this.closed = false
        FakeEventSource.instances.push(this)
    }

    addEventListener(name, handler) {
        this.listeners[name] = this.listeners[name] ?? []
        this.listeners[name].push(handler)
    }

    close() {
        this.closed = true
        this.readyState = 2
    }

    // Test helpers
    emit(name, payload) {
        for (const handler of this.listeners[name] ?? []) handler({ data: JSON.stringify(payload) })
    }

    fail(readyState) {
        this.readyState = readyState
        for (const handler of this.listeners.error ?? []) handler({})
    }

    opened() {
        this.readyState = 1
        for (const handler of this.listeners.open ?? []) handler({})
    }
}

function setup() {
    FakeEventSource.instances = []
    const timers = []
    const posts = []
    const realtime = new Realtime({
        EventSourceClass: FakeEventSource,
        csrfToken: 'tok',
        setTimer: (fn, ms) => { timers.push({ fn, ms }); return timers.length },
        clearTimer: (id) => { timers[id - 1].fn = null },
        fetchFn: (url, init) => { posts.push({ url, init }); return Promise.resolve({ ok: true }) },
    })
    const flush = () => {
        const due = timers.splice(0)
        for (const timer of due) timer.fn?.()
    }
    const last = () => FakeEventSource.instances.at(-1)
    return { realtime, timers, posts, flush, last }
}

const FQN = 'App\\Events\\'

test('one EventSource carries all channels, opened once per burst of subscriptions', () => {
    const { realtime, flush, last } = setup()
    realtime.private('user.7').listen('EndCall', () => {})
    realtime.private('room.3').listen('EndCall', () => {})
    realtime.channel('news').listen('Notify', () => {})
    flush()

    assert.equal(FakeEventSource.instances.length, 1)
    assert.equal(last().url, '/realtime/stream?channels=' + encodeURIComponent('private-user.7,private-room.3,news'))
})

test('an event reaches only the listener of its channel, with the event payload', () => {
    const { realtime, flush, last } = setup()
    const got = []
    realtime.private('user.7').listen('EndCall', (data) => got.push(['user', data]))
    realtime.private('room.3').listen('EndCall', (data) => got.push(['room', data]))
    flush()

    last().emit(FQN + 'EndCall', { channel: 'private-room.3', event: FQN + 'EndCall', data: { a: 1 } })

    assert.deepEqual(got, [['room', { a: 1 }]])
})

test('event names follow Echo: namespaced by default, a leading dot means the name as is', () => {
    const { realtime, flush, last } = setup()
    const got = []
    realtime.private('room.3').listen('.custom-name', (data) => got.push(data))
    realtime.private('room.3').listen('Sub.Thing', (data) => got.push(data))
    flush()

    last().emit('custom-name', { channel: 'private-room.3', event: 'custom-name', data: 1 })
    last().emit('App\\Events\\Sub\\Thing', { channel: 'private-room.3', event: 'x', data: 2 })

    assert.deepEqual(got, [1, 2])
})

test('a listener added after the stream opened still gets events', () => {
    const { realtime, flush, last } = setup()
    const channel = realtime.private('room.3')
    channel.listen('A', () => {})
    flush()
    const got = []
    channel.listen('B', (data) => got.push(data))
    flush()

    assert.equal(FakeEventSource.instances.length, 1, 'same channel set: no reopen')
    last().emit(FQN + 'B', { channel: 'private-room.3', data: 'b' })
    assert.deepEqual(got, ['b'])
})

test('stopListening removes the listener', () => {
    const { realtime, flush, last } = setup()
    const got = []
    const channel = realtime.private('room.3').listen('A', (data) => got.push(data))
    flush()
    channel.stopListening('A')

    last().emit(FQN + 'A', { channel: 'private-room.3', data: 1 })
    assert.deepEqual(got, [])
})

test('leave drops the channel and reopens the stream without it; leaving the last closes it', () => {
    const { realtime, flush, last } = setup()
    realtime.private('user.7').listen('A', () => {})
    realtime.private('room.3').listen('A', () => {})
    flush()
    const first = last()

    realtime.leave('room.3')
    flush()
    assert.ok(first.closed)
    assert.equal(last().url, '/realtime/stream?channels=private-user.7')

    realtime.leave('user.7')
    flush()
    assert.ok(last().closed)
    assert.equal(FakeEventSource.instances.length, 2)
})

test('a closed stream reconnects with a growing, capped delay that resets on open', () => {
    const { realtime, timers, flush, last } = setup()
    realtime.private('room.3').listen('A', () => {})
    flush()

    const delays = []
    for (let i = 0; i < 8; i++) {
        last().fail(2)
        delays.push(timers[0].ms)
        flush()
    }
    assert.deepEqual(delays, [1000, 2000, 4000, 8000, 16000, 30000, 30000, 30000])

    last().opened()
    last().fail(2)
    assert.equal(timers[0].ms, 1000)
})

test('an error while the browser is still retrying by itself does not open a second stream', () => {
    const { realtime, timers, flush, last } = setup()
    realtime.private('room.3').listen('A', () => {})
    flush()

    last().fail(0)
    assert.equal(timers.length, 0)
    assert.equal(FakeEventSource.instances.length, 1)
})

test('whisper posts to the whisper endpoint with the CSRF token; listenForWhisper gets client-events', async () => {
    const { realtime, posts, flush, last } = setup()
    const got = []
    const channel = realtime.private('room.3').listenForWhisper('typing', (data) => got.push(data))
    flush()

    await channel.whisper('typing', { on: true })
    assert.equal(posts[0].url, '/realtime/whisper')
    assert.equal(posts[0].init.method, 'POST')
    assert.equal(posts[0].init.headers['X-CSRF-TOKEN'], 'tok')
    assert.deepEqual(JSON.parse(posts[0].init.body), { channel: 'private-room.3', event: 'typing', data: { on: true } })

    last().emit('client-typing', { channel: 'private-room.3', data: { on: true } })
    assert.deepEqual(got, [{ on: true }])
})

test('a refused whisper rejects instead of failing silently', async () => {
    const realtime = new Realtime({
        EventSourceClass: FakeEventSource,
        setTimer: () => 0,
        clearTimer: () => {},
        fetchFn: () => Promise.resolve({ ok: false, status: 403 }),
    })
    await assert.rejects(realtime.private('room.3').whisper('x', {}), /403/)
})

test('more than 10 channels is refused (the server limit)', () => {
    const { realtime } = setup()
    for (let i = 0; i < 10; i++) realtime.channel('c' + i)
    assert.throws(() => realtime.channel('c10'), /10 channels/)
})

test('a malformed message is logged and ignored, not thrown into the page', () => {
    const { realtime, flush, last } = setup()
    realtime.private('room.3').listen('A', () => assert.fail('must not be called'))
    flush()
    const original = console.error
    const logged = []
    console.error = (...args) => logged.push(args)
    try {
        for (const handler of last().listeners[FQN + 'A']) handler({ data: '{not json' })
    } finally {
        console.error = original
    }
    assert.equal(logged.length, 1)
})

test('disconnect closes the stream and stops reconnecting', () => {
    const { realtime, timers, flush, last } = setup()
    realtime.private('room.3').listen('A', () => {})
    flush()
    last().fail(2)
    realtime.disconnect()
    flush()

    assert.ok(last().closed)
    assert.equal(FakeEventSource.instances.length, 1)
    assert.equal(timers.length, 0)
})

test('a channel the server denies (realtime.denied) is dropped, so the next stream does not ask for it again', () => {
    const { realtime, flush, last } = setup()
    const got = []
    realtime.private('user.7').listen('A', (data) => got.push(data))
    realtime.private('room.3').listen('A', () => assert.fail('denied channel'))
    flush()

    last().emit('realtime.denied', { channel: 'private-room.3' })
    flush()

    assert.equal(last().url, '/realtime/stream?channels=private-user.7')
    last().emit(FQN + 'A', { channel: 'private-user.7', data: 1 })
    assert.deepEqual(got, [1])
})
