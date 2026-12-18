import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join } from 'node:path';

/**
 * The legacy browser code in talkila.backend/public shares functions and state through the global scope: classic
 * scripts declare them at the top level, ES modules assign them to window. ESLint checks each file alone, so the
 * config feeds it these names as globals. They are read from the code on every run: when a function is deleted, the
 * calls that are left become no-undef errors.
 */

const TOP_LEVEL = /^(?:async\s+)?(?:function\s*\*?\s*([\w$]+)|class\s+([\w$]+)|(?:const|let|var)\s+([\w$]+))/gm;
const WINDOW_ASSIGNMENT = /\bwindow\.([A-Za-z_$][\w$]*)\s*=(?!=)/g;

/** Global names one file defines. Top-level declarations count only in classic scripts (a module's stay private). */
export function sharedNames( source, isClassicScript ) {
	const names = new Set();
	for ( const match of source.matchAll( WINDOW_ASSIGNMENT ) ) {
		names.add( match[ 1 ] );
	}
	if ( isClassicScript ) {
		for ( const match of source.matchAll( TOP_LEVEL ) ) {
			names.add( match[ 1 ] ?? match[ 2 ] ?? match[ 3 ] );
		}
	}
	return names;
}

function jsFiles( path ) {
	if ( ! statSync( path ).isDirectory() ) {
		return [ path ];
	}
	return readdirSync( path, { recursive: true } )
		.filter( ( file ) => file.endsWith( '.js' ) && ! file.includes( 'chunks/' ) )
		.map( ( file ) => join( path, file ) );
}

/** { name: 'writable' } for every name the classic scripts and modules under these paths put in the global scope. */
export function legacyGlobals( { classic, modules } ) {
	const globals = {};
	for ( const [ paths, isClassicScript ] of [ [ classic, true ], [ modules, false ] ] ) {
		for ( const file of paths.flatMap( jsFiles ) ) {
			for ( const name of sharedNames( readFileSync( file, 'utf8' ), isClassicScript ) ) {
				globals[ name ] = 'writable';
			}
		}
	}
	return globals;
}
