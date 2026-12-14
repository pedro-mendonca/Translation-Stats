/**
 * End-to-end tests of the Plugins screen: the translation stats of the enabled plugins.
 */
const { test, expect } = require( '@wordpress/e2e-test-utils-playwright' );
const { setOptions, attachScreenshot } = require( '../utils' );

test.describe( 'Plugins screen', () => {
	test.beforeEach( async ( { admin } ) => {
		setOptions( {
			plugins: {
				'hello-dolly': {
					enabled: 'true',
					dev: 'true',
					'dev-readme': 'true',
					stable: 'true',
					'stable-readme': 'true',
				},
			},
		} );
		await admin.visitAdminPage( 'plugins.php' );
	} );

	test( 'shows the translation stats of the enabled plugins', async ( {
		page,
	} ) => {
		const stats = page.locator(
			'tr[data-slug="hello-dolly"] td.column-translation-stats'
		);

		// The stats of each subproject, loaded in the background: Development, Development Readme, Stable and Stable Readme.
		await expect(
			stats.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '50%', '40%', '70%', '30%' ] );

		// Without the stats of the plugins not enabled.
		await expect(
			page.locator(
				'tr[data-slug="example-plugin"] td.column-translation-stats .subproject-bar__percentage'
			)
		).toHaveCount( 0 );

		// The Translation Stats view, with the enabled plugins.
		await expect(
			page.locator( '.subsubsub' ).getByRole( 'link', {
				name: /Translation Stats/,
			} )
		).toContainText( '(1)' );
		await attachScreenshot(
			'Hello Dolly translation stats',
			page.locator( 'tr[data-slug="hello-dolly"]' )
		);
	} );

	test( 'updates the translation stats', async ( { page } ) => {
		const stats = page.locator(
			'tr[data-slug="hello-dolly"] td.column-translation-stats'
		);
		await expect(
			stats.locator( '.subproject-bar__percentage' )
		).toHaveCount( 4 );

		// The stats forced to update from translate.wordpress.org.
		const update = page.waitForResponse( ( response ) => {
			const url = decodeURIComponent( response.url() );
			return (
				url.includes(
					'translation-stats/v1/plugins/hello-dolly/stats'
				) && url.includes( 'force=true' )
			);
		} );
		await stats.locator( '.tstats-update-button' ).click();

		expect( ( await update ).ok() ).toBe( true );
		await expect( stats.locator( '.tstats-update-status' ) ).toHaveText(
			'Updated!'
		);
		await attachScreenshot( 'Translation stats updated', stats );
		await expect(
			stats.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '50%', '40%', '70%', '30%' ] );
	} );

	test( 'links to the plugins settings in the column header', async ( {
		page,
	} ) => {
		await page
			.getByRole( 'link', { name: 'Edit plugins settings' } )
			.first()
			.click();

		// The Plugins tab of the settings.
		await expect( page ).toHaveURL(
			/options-general\.php\?page=translation-stats#plugins$/
		);
		await expect(
			page.locator(
				'#tstats-table-plugins tr[data-plugin="hello-dolly"] input.checkbox-plugin'
			)
		).toBeChecked();
	} );
} );
