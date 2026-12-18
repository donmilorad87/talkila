import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';

const strings = ( locale ) => JSON.parse( readFileSync( new URL( `../../talkila.backend/resources/lang/${ locale }.json`, import.meta.url ), 'utf8' ) );
const plain = ( html ) => html.replace( /<[^>]+>/g, ' ' ).replace( /\s+/g, ' ' ).trim();

test( 'the language switcher turns the site Serbian', async ( { page } ) => {
	const scriptErrors = [];
	page.on( 'pageerror', ( error ) => scriptErrors.push( error.message ) );
	const heading = plain( strings( 'sr' ).HOMEPAGE_H1 );
	expect( heading ).not.toBe( plain( strings( 'en' ).HOMEPAGE_H1 ) );

	await page.goto( '/?hl=en' );
	await page.locator( '#mainLanguageCell' ).first().click();
	await page.locator( '.languageList a[data-platform="sr"]' ).first().click();

	await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', 'sr' );
	await expect( page.locator( 'h1.mainTitle' ) ).toHaveText( heading );
	await expect( page.locator( '#languageCellFlag svg' ) ).toBeVisible();
	expect( scriptErrors, 'the menu found a flag for every language (assets/js/lang.json)' ).toEqual( [] );
} );
