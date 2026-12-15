import { test, expect } from '@playwright/test';

// The landing page sliders run on the in-house Carousel class (public/frontend/src/assets/js/lib/Carousel.js).
test( 'landing page carousels build, slide and report no script errors', async ( { page } ) => {
	const scriptErrors = [];
	page.on( 'pageerror', ( error ) => scriptErrors.push( error.message ) );

	await page.goto( '/' );
	await page.waitForFunction( () => typeof window.Carousel === 'function' );

	const loaded = page.locator( '.owl-carousel.owl-loaded' );
	await expect( loaded.first() ).toBeAttached( { timeout: 10000 } );

	const report = await page.evaluate( () => {
		const root = [ ...document.querySelectorAll( '.owl-carousel.owl-loaded' ) ].find( ( element ) => element.offsetParent && element.querySelectorAll( '.owl-item' ).length > 1 );
		if ( ! root ) {
			return null;
		}
		const carousel = window.Carousel.get( root );
		const before = carousel.index;
		const moved = carousel.next();

		return { id: root.id, items: root.querySelectorAll( '.owl-item' ).length, itemWidth: root.querySelector( '.owl-item' ).getBoundingClientRect().width, rows: Math.round( root.querySelector( '.owl-stage' ).getBoundingClientRect().height / root.querySelector( '.owl-item' ).getBoundingClientRect().height ), before, after: carousel.index, moved, jquery: typeof window.jQuery };
	} );

	console.log( JSON.stringify( report ) );
	expect( report ).not.toBeNull();
	expect( report.itemWidth ).toBeGreaterThan( 50 );
	expect( report.rows, 'slides sit in one row' ).toBe( 1 );
	expect( report.after ).toBe( report.before + 1 );
	expect( report.jquery ).toBe( 'undefined' );
	expect( scriptErrors ).toEqual( [] );
} );
