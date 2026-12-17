import { test, expect } from '@playwright/test';

// The GDPR package's consent banner (blazingsun/laravel-gdpr) replaced the old cookie notice. Clean state: no consent yet.
test.use( { storageState: { cookies: [], origins: [] } } );

const GOOGLE_TAGS = /googletagmanager\.com|google-analytics\.com/;

test( 'nothing optional loads before a choice; rejecting keeps it that way and leaves the re-open button', async ( { page } ) => {
	const googleRequests = [];
	page.on( 'request', ( request ) => GOOGLE_TAGS.test( request.url() ) && googleRequests.push( request.url() ) );
	const scriptErrors = [];
	page.on( 'pageerror', ( error ) => scriptErrors.push( error.message ) );

	await page.goto( '/' );
	const banner = page.locator( '[data-gdpr-banner]' );
	await expect( banner ).toBeVisible();
	await expect( page.locator( '#cookieCont' ) ).toHaveCount( 0 ); // the old notice is gone

	await banner.locator( '[data-gdpr-action="reject_all"]' ).click();
	await expect( banner ).toBeHidden();
	await expect( page.locator( '.gdpr-fab' ) ).toBeVisible();
	expect( await page.evaluate( () => document.cookie.includes( 'gdpr_consent=' ) ) ).toBe( true );
	expect( await page.evaluate( () => window.gdprConsent.has( 'statistics' ) ) ).toBe( false );

	await page.reload();
	await expect( banner ).toBeHidden();
	expect( googleRequests ).toEqual( [] );
	expect( scriptErrors ).toEqual( [] );
} );

test( 'accepting all allows every category; the footer link reopens the choices', async ( { page } ) => {
	await page.goto( '/' );
	await page.locator( '[data-gdpr-banner] [data-gdpr-action="accept_all"]' ).click();
	await expect( page.locator( '[data-gdpr-banner]' ) ).toBeHidden(); // the choice is stored asynchronously

	expect( await page.evaluate( () => [ 'preferences', 'statistics', 'marketing' ].map( ( key ) => window.gdprConsent.has( key ) ) ) ).toEqual( [ true, true, true ] );

	await page.locator( 'footer [data-gdpr-consent-open]' ).first().click();
	await expect( page.locator( '[data-gdpr-dialog]' ) ).toBeVisible();
	await expect( page.locator( '[data-gdpr-dialog]' ) ).toContainText( 'Google reCAPTCHA' );
} );

test( 'the old legal addresses lead to the versioned policies', async ( { page } ) => {
	await page.goto( '/legal/terms-and-conditions' );
	await expect( page ).toHaveURL( /\/legal\/terms$/ );
	await expect( page.locator( '.gdpr-policy' ) ).toBeVisible();
} );
