import { expect } from '@playwright/test';

// Accounts created by talkila.backend/database/seeders/E2eSeeder.php (global-setup.js runs it).
export const PASSWORD = 'E2e-Passw0rd!';
export const USERS = { admin: 'e2e-admin@example.com', teacher: 'e2e-teacher@example.com', student: 'e2e-student@example.com' };

/** Collects uncaught script errors and 5xx responses of the page; assert them empty at the end of a test. */
export function watchErrors( page ) {
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( `script: ${ error.message }` ) );
	page.on( 'response', ( response ) => response.status() >= 500 && errors.push( `${ response.status() } ${ response.url() }` ) );
	return errors;
}

/** Saved logged-in browser state of a role (global-setup.js). */
export const stateOf = ( role ) => `test-results/.state-${ role }.json`;

/** Logs in through the login form (loginValidation.js) and waits for the role's landing page. */
export async function logIn( page, who ) {
	await page.goto( '/account/login' );
	await page.locator( '#login-form .email-input' ).fill( USERS[ who ] );
	await page.locator( '#login-form .password-input' ).fill( PASSWORD );
	await page.locator( '#loginSubmit' ).click();
	await expect( page ).not.toHaveURL( /\/account\/login/ );
}
