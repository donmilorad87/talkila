import test from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync, readdirSync } from 'node:fs'

// main.js is a classic page script, so load only the escapeHtml function from it.
const main = readFileSync(new URL('../assets/js/main.js', import.meta.url), 'utf8')
const definition = main.match(/window\.escapeHtml = function[\s\S]*?\n}\n/)

function escapeHtml() {
    assert.ok(definition, 'escapeHtml is defined in main.js')
    const window = {}
    new Function('window', definition[0])(window)
    return window.escapeHtml
}

test('escapeHtml turns markup that a user typed into text', () => {
    const escape = escapeHtml()
    assert.equal(escape('<img src=x onerror="a(1)">'), '&lt;img src=x onerror=&quot;a(1)&quot;&gt;')
    assert.equal(escape("Ana & O'Neil"), 'Ana &amp; O&#39;Neil')
    assert.equal(escape(null), '')
    assert.equal(escape(42), '42')
})

// Names, typed by users, reach other participants' call screens as HTML (toasts, lists): each one must be escaped.
const NAME = /name_of_users?\b|\bentering\b|client_name|nameOfParticipant|userObj1?\.name\b/
const talkDir = new URL('../assets/js/talk/', import.meta.url)

test('the call screens never put a user name into HTML unescaped', () => {
    const offenders = []
    for (const file of readdirSync(talkDir).filter((name) => name.endsWith('.js'))) {
        readFileSync(new URL(file, talkDir), 'utf8').split('\n').forEach((line, index) => {
            const html = /text:\s*['`]<|innerHTML\s*=|\busername:/.test(line)
            if (html && NAME.test(line) && !/escapeHtml\(/.test(line) && !line.trim().startsWith('//')) {
                offenders.push(`${file}:${index + 1}`)
            }
        })
    }
    assert.deepEqual(offenders, [])
})
