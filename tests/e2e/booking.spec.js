import { test, expect } from '@playwright/test';
import { stateOf, watchErrors } from './support.js';

test.use( { storageState: stateOf( 'student' ) } );

// Search -> slot -> payment -> thank-you, paid from the wallet (E2eSeeder gives the student 1000 coins). Each
// run takes a random slot of a random bookable day next month, so reruns do not collide with earlier bookings.
test( 'a student finds a talk, books a slot and pays from the wallet', async ( { page } ) => {
	const errors = watchErrors( page );

	await page.goto( '/search-talks' );
	await page.getByText( 'E2E Spanish chat' ).first().click();
	await page.waitForURL( /\/booking-summary\/\d+|\/talk\/\d+$/ );
	if ( /\/talk\/\d+$/.test( page.url() ) ) { // the mobile layout opens the talk first
		await page.locator( '.btn' ).filter( { hasText: /Talk buchen|Book talk/i } ).first().click();
	}
	await expect( page ).toHaveURL( /\/booking-summary\/\d+/ );

	await page.locator( '#next' ).click();
	const days = page.locator( 'td.date-picker:not(.smallerDate)' ); // bookable days of next month
	await expect( days.first() ).toBeVisible();
	await days.nth( Math.floor( Math.random() * ( await days.count() ) ) ).click();
	const slots = page.locator( '.weekly-time .divItemTransition button' );
	await expect( slots.first() ).toBeVisible();
	await slots.nth( Math.floor( Math.random() * ( await slots.count() ) ) ).click();
	await page.locator( '#booking-payment' ).click();

	await expect( page ).toHaveURL( /\/booking-payment/ );
	await page.locator( '#add_wallet_booking_cachier[data-ready="1"]' ).click(); // once payment.js has attached its handler
	await expect( page ).toHaveURL( /\/booking-thank-you/, { timeout: 15000 } );
	expect( errors ).toEqual( [] );
} );
