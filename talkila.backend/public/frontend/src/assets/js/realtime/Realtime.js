/**
 * Talkila realtime client: the subset of the Laravel Echo API the call page uses, over one Server-Sent Events
 * stream (GET /realtime/stream?channels=a,b) instead of Pusher WebSockets. No dependencies.
 *
 *   realtime.private('room.3').listen('EndCall', cb)   // private channel "private-room.3", event App\Events\EndCall
 *   realtime.channel('news').listen('.raw-name', cb)   // leading dot: the event name as is (like Echo)
 *   realtime.private('room.3').whisper('typing', data) / .listenForWhisper('typing', cb)
 *   realtime.leave('room.3'); realtime.disconnect()
 *
 * The browser's EventSource retries by itself (the server sends "retry: 3000"; it keeps no history, so the page
 * refetches state after a reconnect as before); only when it gives up (readyState CLOSED) is a new one opened, after
 * 1 s, 2 s, 4 s … up to 30 s. A channel the server denies ("realtime.denied") is dropped from the set.
 */

const MAX_CHANNELS = 10 // the server's limit per stream
const RETRY_FIRST_MS = 1000
const RETRY_MAX_MS = 30000
const EVENT_SOURCE_CLOSED = 2

class Channel {
    constructor(realtime, name) {
        this.realtime = realtime
        this.name = name
        this.listeners = new Map() // full event name → array of callbacks
    }

    listen(event, callback) {
        console.assert(typeof callback === 'function', 'Realtime: listen needs a callback')
        const name = this.realtime.formatEvent(event)
        if (!this.listeners.has(name)) this.listeners.set(name, [])
        this.listeners.get(name).push(callback)
        this.realtime.watchEvent(name)
        return this
    }

    stopListening(event, callback) {
        const name = this.realtime.formatEvent(event)
        const kept = callback ? (this.listeners.get(name) ?? []).filter((cb) => cb !== callback) : []
        if (kept.length > 0) this.listeners.set(name, kept)
        else this.listeners.delete(name)
        return this
    }

    listenForWhisper(event, callback) {
        return this.listen('.client-' + event, callback)
    }

    whisper(event, data) {
        return this.realtime.whisper(this.name, event, data)
    }

    dispatch(event, data) {
        for (const callback of this.listeners.get(event) ?? []) callback(data)
    }
}

export class Realtime {
    constructor({
        streamUrl = '/realtime/stream',
        whisperUrl = '/realtime/whisper',
        csrfToken = '',
        namespace = 'App.Events',
        EventSourceClass = globalThis.EventSource,
        fetchFn = (...args) => globalThis.fetch(...args),
        setTimer = (fn, ms) => globalThis.setTimeout(fn, ms),
        clearTimer = (id) => globalThis.clearTimeout(id),
    } = {}) {
        console.assert(typeof EventSourceClass === 'function', 'Realtime: no EventSource in this browser')
        Object.assign(this, { streamUrl, whisperUrl, csrfToken, namespace, EventSourceClass, fetchFn, setTimer, clearTimer })
        this.channels = new Map()
        this.source = null
        this.sourceKey = ''
        this.watched = new Set() // event names with a listener on the current source
        this.timer = null
        this.retryMs = RETRY_FIRST_MS
    }

    private(name) {
        return this.channel('private-' + name)
    }

    channel(name) {
        if (this.channels.has(name)) return this.channels.get(name)
        if (this.channels.size >= MAX_CHANNELS) throw new Error(`Realtime: at most ${MAX_CHANNELS} channels`)
        const channel = new Channel(this, name)
        this.channels.set(name, channel)
        this.schedule(0)
        return channel
    }

    leave(name) {
        for (const full of [name, 'private-' + name, 'presence-' + name]) this.channels.delete(full)
        this.schedule(0)
    }

    disconnect() {
        this.channels.clear()
        this.cancelTimer()
        this.closeSource()
    }

    /** Echo's EventFormatter: ".Name" or "\Name" as is, otherwise App\Events\Name. */
    formatEvent(event) {
        if (event.startsWith('.') || event.startsWith('\\')) return event.substring(1)
        return (this.namespace + '.' + event).replace(/\./g, '\\')
    }

    async whisper(channel, event, data) {
        const response = await this.fetchFn(this.whisperUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
            body: JSON.stringify({ channel, event, data }),
        })
        if (!response.ok) throw new Error(`Realtime: whisper "${event}" refused (${response.status})`)
        return response
    }

    watchEvent(name) {
        if (!this.source || this.watched.has(name)) return
        this.watched.add(name)
        this.source.addEventListener(name, (message) => this.receive(name, message))
    }

    receive(event, message) {
        let payload
        try {
            payload = JSON.parse(message.data)
        } catch (error) {
            console.error('Realtime: unreadable message', message.data, error)
            return
        }
        this.channels.get(payload.channel)?.dispatch(event, payload.data)
    }

    schedule(delayMs) {
        this.cancelTimer()
        this.timer = this.setTimer(() => {
            this.timer = null
            this.open()
        }, delayMs)
    }

    cancelTimer() {
        if (this.timer !== null) this.clearTimer(this.timer)
        this.timer = null
    }

    closeSource() {
        this.source?.close()
        this.source = null
        this.sourceKey = ''
        this.watched.clear()
    }

    open() {
        const key = [...this.channels.keys()].join(',')
        if (key === this.sourceKey && this.source) return
        this.closeSource()
        if (key === '') return

        const source = new this.EventSourceClass(this.streamUrl + '?channels=' + encodeURIComponent(key))
        this.source = source
        this.sourceKey = key
        source.addEventListener('open', () => { this.retryMs = RETRY_FIRST_MS })
        source.addEventListener('error', () => this.onError(source))
        source.addEventListener('realtime.denied', (message) => this.onDenied(message))
        for (const channel of this.channels.values()) {
            for (const name of channel.listeners.keys()) this.watchEvent(name)
        }
    }

    // The server refused or withdrew one channel (e.g. kicked from the room): stop asking for it.
    onDenied(message) {
        let channel
        try {
            channel = JSON.parse(message.data).channel
        } catch (error) {
            console.error('Realtime: unreadable realtime.denied', message.data, error)
            return
        }
        console.warn('Realtime: channel denied', channel)
        if (this.channels.delete(channel)) this.schedule(0)
    }

    onError(source) {
        if (source !== this.source || source.readyState !== EVENT_SOURCE_CLOSED) return // the browser retries itself
        this.closeSource()
        this.schedule(this.retryMs)
        this.retryMs = Math.min(this.retryMs * 2, RETRY_MAX_MS)
    }
}
