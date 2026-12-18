import test from 'node:test'
import assert from 'node:assert/strict'
import { ConsentCleanup } from '../src/assets/js/lib/ConsentCleanup.js'

/** A document stand-in that records every cookie write and the "gdpr:consent" listener. */
function fakeDocument() {
    const doc = { writes: [], listeners: {} }
    Object.defineProperty(doc, 'cookie', { set: (value) => { doc.writes.push(value) }, get: () => '' })
    doc.addEventListener = (name, listener) => { doc.listeners[name] = listener }
    return doc
}

test('old banner cookies go; the affiliate cookie goes on every path while affiliate is not allowed', () => {
    const doc = fakeDocument()
    new ConsentCleanup(doc, { has: () => false })

    assert.ok(doc.writes.includes('allow_cookies=; path=/; max-age=0'))
    assert.ok(doc.writes.includes('helpCookieObject=; path=/; max-age=0'))
    assert.ok(doc.writes.includes('affiliateRefereeHash=; path=/account/signup; max-age=0'))
    assert.ok(doc.writes.includes('affiliateRefereeHash=; path=/lp; max-age=0'))
})

test('an allowed affiliate cookie is kept, and every consent change runs the cleanup again', () => {
    let allowed = true
    const doc = fakeDocument()
    new ConsentCleanup(doc, { has: (key) => key === 'affiliate' && allowed })
    assert.equal(doc.writes.filter((write) => write.startsWith('affiliateRefereeHash')).length, 0)

    allowed = false
    doc.listeners['gdpr:consent']()
    assert.ok(doc.writes.some((write) => write.startsWith('affiliateRefereeHash')))
})

test('without the consent API (banner not on the page) the affiliate cookie is left alone', () => {
    const doc = fakeDocument()
    new ConsentCleanup(doc, null)

    assert.equal(doc.writes.filter((write) => write.startsWith('affiliateRefereeHash')).length, 0)
})
