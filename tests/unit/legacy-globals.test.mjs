import test from 'node:test';
import assert from 'node:assert/strict';
import { sharedNames } from '../../scripts/legacy-globals.mjs';

const source = `
function showLoading() {}
async function load() {}
class UploadError extends Error {}
const token = 1
let counter = 0
var legacy = 2
window.openPopup = function () {}
if (window.popupIsShowing === 1) {}
function outer() {
    const inner = 1
    function nested() {}
}
`;

test( 'sharedNames: a classic script shares its top-level declarations and window assignments', () => {
	assert.deepEqual(
		[ ...sharedNames( source, true ) ].sort(),
		[ 'UploadError', 'counter', 'legacy', 'load', 'openPopup', 'outer', 'showLoading', 'token' ],
	);
} );

test( 'sharedNames: a module shares only what it assigns to window; comparisons are not assignments', () => {
	assert.deepEqual( [ ...sharedNames( source, false ) ], [ 'openPopup' ] );
} );
