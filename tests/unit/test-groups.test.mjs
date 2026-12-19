import test from 'node:test';
import assert from 'node:assert/strict';
import { globToRegExp, resolveGroups, expandPatterns, filesFor, findProblems } from '../../scripts/test-groups.mjs';

const manifest = {
	groups: {
		auth: { description: 'Login', php: [ 'a/AuthTest.php' ], e2e: [ 'e/auth.spec.js' ] },
		gdpr: { description: 'GDPR', php: [ 'a/Gdpr*Test.php', 'a/AuthTest.php' ], unit: [ 'u/consent.test.js' ] },
	},
};
const disk = {
	a: [ 'AuthTest.php', 'GdprPagesTest.php', 'GdprDataTest.php', 'Helper.php' ],
	e: [ 'auth.spec.js' ],
	u: [ 'consent.test.js' ],
};
const listDir = ( dir ) => disk[ dir ] ?? [];

test( 'globToRegExp: * stays inside one path segment, dots are literal', () => {
	const re = globToRegExp( 'a/Gdpr*Test.php' );
	assert.ok( re.test( 'a/GdprPagesTest.php' ) );
	assert.ok( ! re.test( 'a/GdprPagesTestXphp' ) );
	assert.ok( ! re.test( 'a/Gdpr/xTest.php' ) );
	assert.ok( ! re.test( 'b/a/GdprTest.php' ) );
} );

test( 'resolveGroups: all, comma list with spaces, duplicates removed', () => {
	assert.deepEqual( resolveGroups( manifest, 'all' ), [ 'auth', 'gdpr' ] );
	assert.deepEqual( resolveGroups( manifest, '' ), [ 'auth', 'gdpr' ] );
	assert.deepEqual( resolveGroups( manifest, ' gdpr , auth,gdpr' ), [ 'gdpr', 'auth' ] );
} );

test( 'resolveGroups: an unknown group names the valid ones', () => {
	assert.throws( () => resolveGroups( manifest, 'auth,nope' ), /Unknown test group "nope".*auth, gdpr/ );
} );

test( 'expandPatterns: globs and plain paths, sorted, missing plain path kept out', () => {
	assert.deepEqual( expandPatterns( [ 'a/Gdpr*Test.php', 'a/AuthTest.php' ], listDir ),
		[ 'a/AuthTest.php', 'a/GdprDataTest.php', 'a/GdprPagesTest.php' ] );
	assert.deepEqual( expandPatterns( [ 'a/Missing.php' ], listDir ), [] );
} );

test( 'filesFor: union of the selected groups for one kind, no duplicates', () => {
	assert.deepEqual( filesFor( manifest, [ 'auth', 'gdpr' ], 'php', listDir ),
		[ 'a/AuthTest.php', 'a/GdprDataTest.php', 'a/GdprPagesTest.php' ] );
	assert.deepEqual( filesFor( manifest, [ 'auth' ], 'unit', listDir ), [] );
} );

test( 'findProblems: ungrouped test files and patterns that match nothing', () => {
	const universe = { php: [ 'a/AuthTest.php', 'a/GdprPagesTest.php', 'a/OrphanTest.php' ], e2e: [ 'e/auth.spec.js' ], unit: [] };
	const broken = { groups: { ...manifest.groups, x: { description: 'x', e2e: [ 'e/gone*.spec.js' ] } } };
	assert.deepEqual( findProblems( broken, universe, listDir ), [
		'Pattern matches no file: e/gone*.spec.js (group x)',
		'Test file is in no group: a/OrphanTest.php',
	] );
	assert.deepEqual( findProblems( manifest, { php: [ 'a/AuthTest.php' ], e2e: [], unit: [] }, listDir ), [] );
} );

test( 'findProblems: shell tests (ci) and hub tests are kinds the coverage check knows', () => {
	const withShell = { groups: { hub: { description: 'hub', ci: [ 'c/keepalive.test.sh' ], hub: [ 'h/*Test.php' ] } } };
	const shellDisk = { c: [ 'keepalive.test.sh' ], h: [ 'HubServerTest.php' ] };
	const universe = { ci: [ 'c/keepalive.test.sh', 'c/orphan.test.sh' ], hub: [ 'h/HubServerTest.php', 'h/OrphanTest.php' ] };
	assert.deepEqual( findProblems( withShell, universe, ( dir ) => shellDisk[ dir ] ?? [] ), [
		'Test file is in no group: c/orphan.test.sh',
		'Test file is in no group: h/OrphanTest.php',
	] );
} );
