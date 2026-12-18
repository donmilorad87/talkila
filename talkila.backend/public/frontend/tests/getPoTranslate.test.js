import test from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'

// main.js is a classic page script, so load only the getPoTranslate function from it.
const source = readFileSync(new URL('../assets/js/main.js', import.meta.url), 'utf8')
const definition = source.match(/window\.getPoTranslate = function[\s\S]*?\n}\n/)
assert.ok(definition, 'getPoTranslate is defined in main.js')

function load(strings) {
    const window = { i18n: strings }
    new Function('window', definition[0])(window)
    return window.getPoTranslate
}

test('returns the translation, or the key when it is missing or empty', () => {
    const translate = load({ HIDE: 'Hide', EMPTY: '' })
    assert.equal(translate('HIDE'), 'Hide')
    assert.equal(translate('NOPE'), 'NOPE')
    assert.equal(translate('EMPTY'), 'EMPTY')
    assert.equal(load(undefined)('HIDE'), 'HIDE')
})

test('replaces :placeholders anywhere, also at the end or before punctuation', () => {
    const translate = load({ A: 'accepted the hand of :username', B: ':count talks, from :from.' })
    assert.equal(translate('A', { username: 'Ana' }), 'accepted the hand of Ana')
    assert.equal(translate('B', { count: 2, from: '10:30' }), '2 talks, from 10:30.')
})

test('leaves unknown placeholders and plain colons alone', () => {
    const translate = load({ T: 'Starts at 10:30 :unknown' })
    assert.equal(translate('T', { other: 'x' }), 'Starts at 10:30 :unknown')
    assert.equal(translate('T', false), 'Starts at 10:30 :unknown')
})
