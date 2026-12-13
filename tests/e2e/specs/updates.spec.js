/**
 * End-to-end tests of the Updates screen: the translation stats of the installed WordPress version, below the available translations.
 */
const { test, expect } = require( '@wordpress/e2e-test-utils-playwright' );
const { setOptions, attachScreenshot } = require( '../utils' );

test.describe( 'Updates screen', () => {
	test( 'shows and updates the WordPress translation stats', async ( {
		admin,
		page,
	} ) => {
		setOptions( {} );
		await admin.visitAdminPage( 'update-core.php' );

		const widget = page.locator( '#translation-stats-core' );

		await expect(
			page.getByRole( 'heading', { name: 'WordPress translation' } )
		).toBeVisible();

		// The stats loaded in the background, a bar for each subproject of the installed version, the Development project.
		await expect(
			widget.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '88%', '75%', '60%', '40%' ] );
		await expect( widget.locator( '.subproject-bar__name' ) ).toHaveText( [
			/^\d+\.\d+\.x - Development$/,
			'Administration',
			'Network Admin',
			'Continents & Cities',
		] );
		await expect(
			widget.locator( '.content__subproject.admin-network a' )
		).toHaveAttribute(
			'href',
			'https://translate.wordpress.org/projects/wp/dev/admin/network/pt/default'
		);

		// The cached stats, rendered with the screen, and updated on click.
		await page.reload();

		await expect(
			widget.locator( '.translation-stats-placeholder' )
		).toHaveCount( 0 );
		await expect(
			widget.locator( '.translation-stats-title a' )
		).toHaveAttribute(
			'href',
			'https://translate.wordpress.org/locale/pt/default/wp/dev/'
		);

		const update = page.waitForResponse( ( response ) => {
			const url = decodeURIComponent( response.url() );
			return (
				url.includes( 'translation-stats/v1/core/stats' ) &&
				url.includes( 'force=true' )
			);
		} );
		await widget.locator( '.tstats-update-button' ).click();

		expect( ( await update ).ok() ).toBe( true );
		await expect( widget.locator( '.tstats-update-status' ) ).toHaveText(
			'Updated!'
		);
		await expect(
			widget.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '88%', '75%', '60%', '40%' ] );

		await attachScreenshot( 'WordPress translation stats', widget );
	} );

	test( 'hides the WordPress translation stats in the settings', async ( {
		admin,
		page,
	} ) => {
		setOptions( {} );

		// The WordPress tab of the settings, checked by default.
		await admin.visitAdminPage(
			'options-general.php',
			'page=translation-stats#core'
		);

		const checkbox = page.getByRole( 'checkbox', {
			name: 'Show the WordPress translation stats on the Updates screen',
		} );

		await expect( checkbox ).toBeChecked();
		await checkbox.uncheck();
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();

		await expect( page ).toHaveURL( /#core$/ );
		await expect( checkbox ).not.toBeChecked();

		await admin.visitAdminPage( 'update-core.php' );

		await expect( page.locator( '#translation-stats-core' ) ).toHaveCount(
			0
		);
		await expect(
			page.getByRole( 'heading', { name: 'WordPress translation' } )
		).toHaveCount( 0 );
	} );
} );
