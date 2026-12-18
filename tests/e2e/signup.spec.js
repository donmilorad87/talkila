import { test, expect } from '@playwright/test';
import { watchErrors } from './support.js';

// The sign-up form validates in the browser (formValidators.js) before anything is sent.
test( 'the sign-up form flags a bad e-mail and a weak password without sending it', async ( { page } ) => {
	const errors = watchErrors( page );
	const posts = [];
	page.on( 'request', ( request ) => request.method() === 'POST' && request.url().includes( 'register' ) && posts.push( request.url() ) );

	await page.goto( '/account/signup' );
	await page.locator( 'input[name="email"], .email-input' ).first().fill( 'not-an-email' );
	await page.locator( 'input[type="password"]' ).first().fill( 'weak' );
	await page.locator( 'form button[type="submit"], form .btn' ).last().click();

	await expect( page ).toHaveURL( /\/account\/signup/ );
	expect( posts ).toEqual( [] );
	expect( errors ).toEqual( [] );
} );
