import test from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'

// The call page's Events table (videoCall.js) must define every Events.X the talk scripts send: an undefined code
// reaches the server as "event": null and the action is silently lost.
const read = (file) => readFileSync(new URL('../assets/js/talk/' + file, import.meta.url), 'utf8')
const table = read('videoCall.js').match(/^const Events = \{([\s\S]*?)^\}/m)

test('every Events.X used by the talk scripts is defined in the call page Events table', () => {
    assert.ok(table, 'videoCall.js declares const Events = { … }')
    const defined = new Set([...table[1].matchAll(/^\s*([A-Z_]+):\s*\d+/gm)].map((m) => m[1]))
    const files = ['socketEventFunctions.js', 'videoCall.js', 'videoCallBase.js', 'socketListenFunctions.js',
        'videoTalkMuteUnmuteFunctions.js', 'screenShare.js', 'reviewLogics.js', 'videoCallExtendLogics.js']
    const missing = files.flatMap((file) => [...read(file).matchAll(/\bEvents\.([A-Z_]+)/g)]
        .map((m) => m[1]).filter((name) => !defined.has(name)).map((name) => `${file}: Events.${name}`))

    assert.deepEqual([...new Set(missing)], [])
})
