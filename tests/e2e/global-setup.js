import { execFileSync } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import { chromium } from '@playwright/test';
import { USERS, logIn, stateOf } from './support.js';

/**
 * Seeds the E2E accounts, then accepts the GDPR cookie banner once and saves only the server-signed consent cookie, so
 * the other specs are not covered by the banner. tests/e2e/gdpr.spec.js starts from a clean state to test the banner itself.
 */
export default async function globalSetup( config ) {
	// E2E accounts and a bookable talk (E2eSeeder); the stack is the Docker Compose project of this repo, locally and in CI.
	execFileSync( 'docker', [ 'compose', 'exec', '-T', '-u', 'www-data', 'laravel', 'php', 'artisan', 'db:seed',
		'--class=E2eSeeder', '--force' ], { stdio: 'inherit' } );
	const { baseURL, launchOptions, ignoreHTTPSErrors } = config.projects[ 0 ].use;
	await mkdir( 'test-results', { recursive: true } );
	const browser = await chromium.launch( launchOptions );
	const page = await browser.newPage( { baseURL, ignoreHTTPSErrors } );
	await page.goto( '/' );
	await page.locator( '[data-gdpr-banner] [data-gdpr-action="accept_all"]' ).click();
	await page.waitForFunction( 'document.cookie.includes("gdpr_consent=")' ); // runs in the browser
	// Only the consent cookie: a shared session cookie would make every test share one login/locale.
	const state = await page.context().storageState();
	state.cookies = state.cookies.filter( ( cookie ) => cookie.name === 'gdpr_consent' );
	state.origins = [];
	await writeFile( 'test-results/.consent-state.json', JSON.stringify( state ) );

	// One log-in per role, reused by the specs (test.use( { storageState: stateOf( role ) } )): log-in is limited to
	// 10 a minute per IP, and parallel specs logging in each time ran into that limit.
	for ( const role of Object.keys( USERS ) ) {
		const context = await browser.newContext( { baseURL, ignoreHTTPSErrors, storageState: state } );
		await logIn( await context.newPage(), role );
		await context.storageState( { path: stateOf( role ) } );
		await context.close();
	}
	await browser.close();
}
