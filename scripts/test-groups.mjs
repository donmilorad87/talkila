#!/usr/bin/env node
// Test groups: run one group, several, or all of them (tests/groups.json). See CLAUDE.md "Test groups".
//   node scripts/test-groups.mjs --list | --check | <groups|all> [--kind=php|e2e|unit|ci|hub] [--print=<kind>]
// Patterns in groups.json are repo-relative paths; `*` is allowed in the file name only (not in directories).
import { readFileSync, readdirSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { dirname, join, posix } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const KINDS = [ 'php', 'e2e', 'unit', 'ci', 'hub' ];
const BACKEND = 'talkila.backend/';

// Where each kind's test files live; --check demands every one of them is in a group.
// PHP = the suites CI runs (phpunit.xml Api + Web).
const UNIVERSE = {
	php: [ [ 'talkila.backend/tests/Feature/Api', /Test\.php$/ ], [ 'talkila.backend/tests/Feature/Web', /Test\.php$/ ],
		[ 'talkila.backend/tests/Feature/Architecture', /Test\.php$/ ], [ 'talkila.backend/tests/Feature/Console', /Test\.php$/ ] ],
	e2e: [ [ 'tests/e2e', /\.spec\.js$/ ] ],
	unit: [ [ 'talkila.backend/public/frontend/tests', /\.test\.m?js$/ ], [ 'tests/unit', /\.test\.m?js$/ ] ],
	ci: [ [ 'tests/ci', /\.test\.sh$/ ] ],
	hub: [ [ 'talkila.backend/tests/Hub', /Test\.php$/ ] ],
};

// Each kind runs through the command the repo already uses (CLAUDE.md); PHPUnit paths are relative to the container's app.
const COMMANDS = {
	php: ( files ) => [ 'docker', [ 'compose', 'exec', '-T', '-u', 'www-data', 'laravel', 'vendor/bin/phpunit',
		...files.map( ( file ) => file.slice( BACKEND.length ) ) ] ],
	e2e: ( files ) => [ 'npx', [ 'playwright', 'test', ...files ] ],
	unit: ( files ) => [ process.execPath, [ '--test', ...files ] ],
	// Shell tests of the deploy and host scripts: each file on its own, all of them run even when one fails.
	ci: ( files ) => [ 'bash', [ '-c', 's=0; for f; do bash "$f" || s=1; done; exit $s', 'ci', ...files ] ],
	// The realtime hub's tests need PHP 8.5 + Swoole: scripts/test-hub.sh runs them in the hub image (Docker/Hub).
	hub: ( files ) => [ 'scripts/test-hub.sh', files.map( ( file ) => file.slice( BACKEND.length ) ) ],
};

export function globToRegExp( pattern ) {
	const escaped = pattern.replace( /[.+?^${}()|[\]\\]/g, '\\$&' ).replace( /\*/g, '[^/]*' );
	return new RegExp( `^${ escaped }$` );
}

export function resolveGroups( manifest, arg ) {
	const valid = Object.keys( manifest.groups );
	const names = String( arg ?? '' ).split( ',' ).map( ( name ) => name.trim() ).filter( Boolean );
	if ( names.length === 0 || names.includes( 'all' ) ) {
		return valid;
	}
	for ( const name of names ) {
		if ( ! valid.includes( name ) ) {
			throw new Error( `Unknown test group "${ name }". Valid: all, ${ valid.join( ', ' ) }` );
		}
	}
	return [ ...new Set( names ) ];
}

export function expandPatterns( patterns, listDir ) {
	const found = new Set();
	for ( const pattern of patterns ) {
		const dir = posix.dirname( pattern );
		const re = globToRegExp( pattern );
		for ( const name of listDir( dir ) ) {
			const path = `${ dir }/${ name }`;
			if ( re.test( path ) ) {
				found.add( path );
			}
		}
	}
	return [ ...found ].sort();
}

export function filesFor( manifest, groups, kind, listDir ) {
	return expandPatterns( groups.flatMap( ( group ) => manifest.groups[ group ][ kind ] ?? [] ), listDir );
}

export function findProblems( manifest, universe, listDir ) {
	const problems = [];
	const grouped = new Set();
	for ( const [ group, spec ] of Object.entries( manifest.groups ) ) {
		for ( const kind of KINDS ) {
			for ( const pattern of spec[ kind ] ?? [] ) {
				const files = expandPatterns( [ pattern ], listDir );
				if ( files.length === 0 ) {
					problems.push( `Pattern matches no file: ${ pattern } (group ${ group })` );
				}
				files.forEach( ( file ) => grouped.add( file ) );
			}
		}
	}
	for ( const kind of KINDS ) {
		for ( const file of universe[ kind ] ?? [] ) {
			if ( ! grouped.has( file ) ) {
				problems.push( `Test file is in no group: ${ file }` );
			}
		}
	}
	return problems;
}

function listDirOnDisk( dir ) {
	try {
		return readdirSync( join( ROOT, dir ) );
	} catch ( error ) {
		if ( error.code === 'ENOENT' ) {
			return [];
		}
		throw error;
	}
}

function diskUniverse() {
	return Object.fromEntries( KINDS.map( ( kind ) => [ kind, UNIVERSE[ kind ].flatMap( ( [ dir, re ] ) =>
		listDirOnDisk( dir ).filter( ( name ) => re.test( name ) ).map( ( name ) => `${ dir }/${ name }` ) ) ] ) );
}

function option( args, name ) {
	const found = args.find( ( arg ) => arg.startsWith( `--${ name }=` ) );
	const value = found?.slice( name.length + 3 );
	if ( found && ! KINDS.includes( value ) ) {
		throw new Error( `--${ name } must be one of: ${ KINDS.join( ', ' ) }` );
	}
	return value;
}

function run( manifest, groups, kinds ) {
	let exitCode = 0;
	for ( const kind of kinds ) {
		const files = filesFor( manifest, groups, kind, listDirOnDisk );
		if ( files.length === 0 ) {
			continue;
		}
		const [ command, args ] = COMMANDS[ kind ]( files );
		console.log( `\n▶ ${ kind }: ${ files.length } file(s)` );
		const result = spawnSync( command, args, { cwd: ROOT, stdio: 'inherit' } );
		const code = result.error ? 1 : ( result.status ?? 1 );
		if ( result.error ) {
			console.error( `${ command } failed to start: ${ result.error.message }` );
		}
		if ( code !== 0 && exitCode === 0 ) {
			exitCode = code;
		}
	}
	return exitCode;
}

function main( args ) {
	const manifest = JSON.parse( readFileSync( join( ROOT, 'tests/groups.json' ), 'utf8' ) );
	if ( args.includes( '--list' ) ) {
		for ( const [ name, spec ] of Object.entries( manifest.groups ) ) {
			const counts = KINDS.map( ( kind ) => `${ kind } ${ filesFor( manifest, [ name ], kind, listDirOnDisk ).length }` );
			console.log( `${ name.padEnd( 14 ) } ${ counts.join( ', ' ).padEnd( 22 ) } ${ spec.description }` );
		}
		return 0;
	}
	if ( args.includes( '--check' ) ) {
		const problems = findProblems( manifest, diskUniverse(), listDirOnDisk );
		problems.forEach( ( problem ) => console.error( problem ) );
		console.log( problems.length ? `${ problems.length } problem(s) in tests/groups.json` : 'tests/groups.json: OK' );
		return problems.length ? 1 : 0;
	}
	const groups = resolveGroups( manifest, args.find( ( arg ) => ! arg.startsWith( '--' ) ) );
	const print = option( args, 'print' );
	if ( print ) {
		filesFor( manifest, groups, print, listDirOnDisk ).forEach( ( file ) => console.log( file ) );
		return 0;
	}
	const kind = option( args, 'kind' );
	return run( manifest, groups, kind ? [ kind ] : KINDS );
}

if ( process.argv[ 1 ] === fileURLToPath( import.meta.url ) ) {
	try {
		process.exitCode = main( process.argv.slice( 2 ) );
	} catch ( error ) {
		console.error( error.message );
		process.exitCode = 2;
	}
}
