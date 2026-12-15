import test from 'node:test'
import assert from 'node:assert/strict'
import { toQuery } from '../src/assets/js/lib/ajax.js'
import { Carousel } from '../src/assets/js/lib/Carousel.js'
import { Drum } from '../src/assets/js/lib/Drum.js'

test('toQuery encodes flat, nested and array values the way the backend already receives them', () => {
    assert.equal(toQuery({ limit: 20, q: 'a b&c' }), 'limit=20&q=a%20b%26c')
    assert.equal(toQuery({ ids: [1, 2], user: { name: 'Pat' } }), 'ids%5B%5D=1&ids%5B%5D=2&user%5Bname%5D=Pat')
    assert.equal(toQuery({ empty: null, flag: false }), 'empty=&flag=false')
    assert.equal(toQuery({}), '')
})

test('Carousel.settingsFor applies the widest breakpoint that fits', () => {
    const options = { margin: 20, responsive: { 0: { items: 1 }, 768: { items: 2, margin: 30 }, 1024: { items: 3 } } }

    assert.deepEqual(pick(Carousel.settingsFor(options, 320)), { items: 1, margin: 20 })
    assert.deepEqual(pick(Carousel.settingsFor(options, 800)), { items: 2, margin: 30 })
    assert.deepEqual(pick(Carousel.settingsFor(options, 1600)), { items: 3, margin: 20 })
    assert.equal(Carousel.settingsFor({}, 500).items, 3, 'default')
})

test('Carousel.itemWidth splits the stage between the items and their gaps', () => {
    assert.equal(Carousel.itemWidth(1000, 4, 20), 235)
    assert.equal(Carousel.itemWidth(300, 1, 20), 300)
})

test('Carousel.step stops at the ends, or wraps when looping', () => {
    assert.equal(Carousel.step(0, -1, 2, false), 0)
    assert.equal(Carousel.step(2, 1, 2, false), 2)
    assert.equal(Carousel.step(1, 1, 2, false), 2)
    assert.equal(Carousel.step(2, 1, 2, true), 0)
    assert.equal(Carousel.step(0, -1, 2, true), 2)
})

test('Drum.wrap keeps the index on the dial', () => {
    assert.equal(Drum.wrap(24, 24), 0)
    assert.equal(Drum.wrap(-1, 24), 23)
    assert.equal(Drum.wrap(5, 24), 5)
    assert.equal(Drum.wrap(3, 0), 0)
})

test('Drum geometry: panel radius and the short way round', () => {
    assert.equal(Math.round(Drum.radius(12, 34)), 63)
    assert.equal(Drum.radius(1, 34), 0, 'a single option needs no cylinder')
    assert.equal(Drum.shortestTurn(23, 0, 24), 1, 'from the last option forward to the first')
    assert.equal(Drum.shortestTurn(0, 23, 24), -1)
    assert.equal(Drum.shortestTurn(2, 5, 24), 3)
    assert.equal(Drum.shortestTurn(4, 4, 24), 0)
})

function pick(settings) {
    return { items: settings.items, margin: settings.margin }
}

test('Api.headers sends the session token, CSRF token and time zone with every call', async () => {
    const { Api } = await import('../src/assets/js/lib/Api.js')

    assert.deepEqual(Api.headers({ bearerToken: 'Bearer abc', csrfToken: 'csrf-1', timezone: '-60' }), {
        'Accept': 'application/json',
        'Content-Type': 'application/json;charset=UTF-8',
        'Authorization': 'Bearer abc',
        'X-CSRF-TOKEN': 'csrf-1',
        'Time-Zone-Offset-UTC': '-60',
    })
})

test('pages: every lazy page is registered under the <body> class of its route', async () => {
    const { PAGES } = await import('../src/assets/js/pages/index.js')

    assert.equal(typeof PAGES.profile, 'function')
    assert.equal(PAGES['no-such-page'], undefined)
})
