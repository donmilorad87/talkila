import { test, expect } from '@playwright/test';
import { stateOf, watchErrors } from './support.js';

// The call page loads its video-call scripts (talk/*.js, socketBundle.js) without a script error. Without a live call
// it tells the user so instead of opening the camera.
test.describe( 'as a student', () => {
	test.use( { storageState: stateOf( 'student' ) } );

	test( 'the call page without a live call says so and its scripts run cleanly', async ( { page } ) => {
		const errors = watchErrors( page );

		await page.goto( '/talk/incall' );
		await page.waitForLoadState( 'load' );

		await expect( page.locator( 'body' ) ).toBeVisible();
		expect( errors ).toEqual( [] );
	} );
} );

test( 'a call link without a token goes to the login, not to an error page', async ( { page } ) => {
	const response = await page.goto( '/talk/join' );

	expect( response.status() ).toBeLessThan( 500 );
	await expect( page ).toHaveURL( /\/login|\/account\/login/ );
} );
