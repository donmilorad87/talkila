import { test, expect } from '@playwright/test';
import { logIn, stateOf, watchErrors } from './support.js';

test( 'an admin logs in, lands on the dashboard and the users table loads its data', async ( { page } ) => {
	const errors = watchErrors( page );
	await logIn( page, 'admin' );
	await expect( page ).toHaveURL( /\/adminIndex$/ );

	const data = page.waitForResponse( ( response ) => response.url().includes( '/users?' ) && response.status() === 200 );
	await page.goto( '/users' );
	await data; // DataTables asks the server for the rows
	await expect( page.locator( 'table' ).first() ).toContainText( 'e2e-student@example.com' );
	expect( errors ).toEqual( [] );
} );

test.describe( 'as a student', () => {
	test.use( { storageState: stateOf( 'student' ) } );

	test( 'a student is kept out of the admin area', async ( { page } ) => {
		await page.goto( '/users' );
		await expect( page ).not.toHaveURL( /\/users$/ );
	} );
} );
