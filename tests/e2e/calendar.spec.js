import { test, expect } from '@playwright/test';
import { stateOf, watchErrors } from './support.js';

test.use( { storageState: stateOf( 'teacher' ) } );

// The teacher's bookings calendar (calendar.js): a week strip that opens into a month, which can be paged.
test( 'a teacher opens the bookings calendar and pages through the months', async ( { page } ) => {
	const errors = watchErrors( page );

	await page.goto( '/bookings' );
	await expect( page.locator( '.dayframeSDays' ).first() ).toBeVisible();
	await page.locator( '.dateDDIner' ).click(); // the month view
	const month = page.locator( 'td.date-picker' ).first();
	await expect( month ).toBeVisible();
	const before = await month.getAttribute( 'data-full-date' );
	await page.locator( '#next' ).click();
	await expect( month ).not.toHaveAttribute( 'data-full-date', before );
	await page.locator( '#previous' ).click();
	await expect( month ).toHaveAttribute( 'data-full-date', before );
	expect( errors ).toEqual( [] );
} );
