/**
 * End-to-end tests of the Themes screen: the translation stats of the enabled themes, in the theme cards and the theme details.
 */
const { test, expect } = require( '@wordpress/e2e-test-utils-playwright' );
const { setOptions, attachScreenshot } = require( '../utils' );

test.describe( 'Themes screen', () => {
	test.beforeEach( async ( { admin } ) => {
		setOptions( {
			themes: {
				twentytwentyfive: { enabled: 'true' },
				twentytwentyfour: { enabled: 'true' },
			},
		} );
		await admin.visitAdminPage( 'themes.php' );
	} );

	test( 'shows the translation stats of the enabled themes in the theme cards', async ( {
		page,
	} ) => {
		const card = ( slug ) =>
			page.locator( `.theme[data-slug="${ slug }"] .tstats-theme-card` );

		// The stats loaded in the background, at the bottom of the screenshot, filled to the percent translated.
		await expect( card( 'twentytwentyfive' ) ).toHaveText(
			'Translated to Português: 95%'
		);
		await expect( card( 'twentytwentyfour' ) ).toHaveText(
			'Translated to Português: 62%'
		);
		await expect(
			card( 'twentytwentyfour' ).locator( 'div.subproject' )
		).toHaveClass( /percent60/ );

		// Without the stats of the themes not enabled.
		await expect( card( 'twentytwentythree' ) ).toHaveCount( 0 );

		await attachScreenshot(
			'Theme cards',
			page.locator( '.theme[data-slug="twentytwentyfour"]' )
		);
	} );

	test( 'shows and updates the translation stats in the theme details', async ( {
		page,
	} ) => {
		// The stats bar in the card, before opening the details.
		await expect(
			page.locator(
				'.theme[data-slug="twentytwentyfour"] .tstats-theme-card'
			)
		).toContainText( '62%' );

		// The Theme Details button, shown on the card hover.
		const theme = page.locator( '.theme[data-slug="twentytwentyfour"]' );
		await theme.hover();
		await theme.locator( '.more-details' ).click();

		// The widget above the theme description, with the cached stats.
		const widget = page.locator(
			'.theme-overlay .tstats-theme-widget[data-slug="twentytwentyfour"]'
		);
		await expect(
			widget.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '62%' ] );
		await expect(
			page.locator(
				'.theme-overlay .tstats-theme-widget + .theme-description'
			)
		).toHaveCount( 1 );

		// The stats forced to update from translate.wordpress.org.
		const update = page.waitForResponse( ( response ) => {
			const url = decodeURIComponent( response.url() );
			return (
				url.includes(
					'translation-stats/v1/themes/twentytwentyfour/stats'
				) && url.includes( 'force=true' )
			);
		} );
		await widget.locator( '.tstats-update-button' ).click();

		expect( ( await update ).ok() ).toBe( true );
		await expect( widget.locator( '.tstats-update-status' ) ).toHaveText(
			'Updated!'
		);
		await expect(
			widget.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '62%' ] );
		await attachScreenshot(
			'Theme details',
			page.locator( '.theme-overlay .theme-info' )
		);
	} );

	test( 'links to the themes settings in the header', async ( { page } ) => {
		const link = page.locator( '.wrap > a.tstats-themes-settings-link' );

		await expect( link ).toHaveText( 'Translation Stats' );
		await link.click();

		// The Themes tab of the settings.
		await expect( page ).toHaveURL(
			/options-general\.php\?page=translation-stats#themes$/
		);
		await expect(
			page.getByRole( 'row', { name: /Twenty Twenty-Four/ } )
		).toBeVisible();
	} );
} );
