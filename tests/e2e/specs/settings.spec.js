/**
 * End-to-end tests of the settings page: the plugins and themes tables.
 */
const { test, expect } = require( '@wordpress/e2e-test-utils-playwright' );
const { setOptions, attachScreenshot } = require( '../utils' );

/**
 * Get the names of the visible rows of a settings table.
 *
 * @param {import('@playwright/test').Locator} table Settings table.
 * @param {string}                             cell  Name cell class.
 *
 * @return {Promise<string[]>} Names, without the other text of the cell.
 */
async function rowNames( table, cell ) {
	const texts = await table
		.locator( 'tbody tr:visible td.' + cell )
		.allInnerTexts();

	return texts.map( ( text ) => text.trim().split( '\n' )[ 0 ].trim() );
}

test.describe( 'Settings plugins table', () => {
	test.beforeEach( async ( { admin } ) => {
		setOptions( {} );
		await admin.visitAdminPage(
			'options-general.php',
			'page=translation-stats#plugins'
		);
	} );

	test( 'sorts by the header cells, with the mouse and the keyboard', async ( {
		page,
	} ) => {
		const table = page.locator( '#tstats-table-plugins' );
		const name = table.locator( '#column-name' );

		await expect( name ).toHaveAttribute( 'aria-sort', 'ascending' );
		await expect( name.locator( '.tstats-sort-hint' ) ).toHaveText(
			'Sort descending.'
		);
		expect( await rowNames( table, 'plugin-name' ) ).toEqual( [
			'Example Plugin',
			'Hello Dolly',
			'Translation Stats',
		] );

		await name.click();

		await expect( name ).toHaveAttribute( 'aria-sort', 'descending' );
		expect( await rowNames( table, 'plugin-name' ) ).toEqual( [
			'Translation Stats',
			'Hello Dolly',
			'Example Plugin',
		] );
		await attachScreenshot( 'Plugins sorted in descending order', table );

		await name.focus();
		await page.keyboard.press( 'Enter' );

		await expect( name ).toHaveAttribute( 'aria-sort', 'ascending' );
		expect( ( await rowNames( table, 'plugin-name' ) )[ 0 ] ).toBe(
			'Example Plugin'
		);
	} );

	test( 'searches with Enter without submitting the settings, and cleans the search', async ( {
		page,
	} ) => {
		const table = page.locator( '#tstats-table-plugins' );
		const submits = [];
		page.on( 'request', ( request ) => {
			if (
				'POST' === request.method() &&
				request.url().includes( 'options.php' )
			) {
				submits.push( request.url() );
			}
		} );

		// Enter in a field of the settings form activates its first submit button, the Reset settings button, with its confirmation.
		const dialogs = [];
		page.on( 'dialog', ( dialog ) => {
			dialogs.push( dialog.message() );
			dialog.dismiss();
		} );

		// A page marker, lost if the settings form is submitted and the page reloads.
		await page.evaluate( () => {
			window.tstatsSamePage = true;
		} );

		await page.locator( '#plugins-search-input' ).fill( 'dolly' );
		await page.locator( '#plugins-search-input' ).press( 'Enter' );
		await page.waitForLoadState( 'networkidle' );

		expect( dialogs ).toEqual( [] );
		expect( submits ).toEqual( [] );
		expect( await page.evaluate( () => window.tstatsSamePage ) ).toBe(
			true
		);
		expect( await rowNames( table, 'plugin-name' ) ).toEqual( [
			'Hello Dolly',
		] );
		await attachScreenshot(
			'Plugins search with Enter',
			page.locator( '#tab-plugins' )
		);

		await page.locator( '#plugins-search-reset' ).click();

		await expect( page.locator( '#plugins-search-input' ) ).toHaveValue(
			''
		);
		expect( await rowNames( table, 'plugin-name' ) ).toHaveLength( 3 );
	} );

	test( 'enables a plugin on WordPress.org, with its subprojects, and saves', async ( {
		page,
	} ) => {
		const row = page.locator(
			'#tstats-table-plugins tr[data-plugin="example-plugin"]'
		);

		// The plugins not on WordPress.org can't be enabled.
		await expect(
			page.locator( '#tstats-table-plugins tr.disabled' )
		).toContainText( 'Translation Stats' );

		await row.locator( 'input.checkbox-plugin' ).check();
		await expect(
			row.locator( 'input.checkbox-plugin-subproject' )
		).toHaveCount( 4 );
		for ( const checkbox of await row
			.locator( 'input.checkbox-plugin-subproject' )
			.all() ) {
			await expect( checkbox ).toBeChecked();
		}

		await page.getByRole( 'button', { name: 'Save Changes' } ).click();

		await expect(
			page.locator( '#setting-error-settings_updated' )
		).toBeVisible();
		await expect( row.locator( 'input.checkbox-plugin' ) ).toBeChecked();
		await expect( row ).toHaveClass( /\bactive\b/ );
		await attachScreenshot(
			'Plugin enabled and saved',
			page.locator( '.wrap' )
		);
	} );
} );

test.describe( 'Settings form', () => {
	test( 'saves with Enter in a field, without the Reset settings confirmation', async ( {
		admin,
		page,
	} ) => {
		setOptions( {} );
		await admin.visitAdminPage(
			'options-general.php',
			'page=translation-stats#plugins'
		);

		const dialogs = [];
		page.on( 'dialog', ( dialog ) => {
			dialogs.push( dialog.message() );
			dialog.dismiss();
		} );

		// A text field in the settings form, as a new setting: Enter in a text field clicks the default button of the form.
		await page.evaluate( () => {
			const field = document.createElement( 'input' );
			field.type = 'text';
			field.id = 'tstats-e2e-field';
			document.getElementById( 'tab-plugins' ).prepend( field );
		} );

		const checkbox = page.locator(
			'#tstats-table-plugins tr[data-plugin="example-plugin"] input.checkbox-plugin'
		);
		await checkbox.check();
		await page.locator( '#tstats-e2e-field' ).press( 'Enter' );

		await expect(
			page.locator( '#setting-error-settings_updated' )
		).toBeVisible();
		expect( dialogs ).toEqual( [] );
		await expect( checkbox ).toBeChecked();
	} );
} );

test.describe( 'Settings themes table', () => {
	test( 'sorts and searches the themes', async ( { admin, page } ) => {
		setOptions( {} );
		await admin.visitAdminPage(
			'options-general.php',
			'page=translation-stats#themes'
		);

		const table = page.locator( '#tstats-table-themes' );
		const names = await rowNames( table, 'plugin-name' );

		expect( names ).toEqual(
			[ ...names ].sort( ( a, b ) => a.localeCompare( b ) )
		);

		await page.locator( '#themes-search-input' ).fill( 'eleven' );
		await page.locator( '#themes-search-input' ).press( 'Enter' );

		expect( await rowNames( table, 'plugin-name' ) ).toEqual( [
			'Twenty Eleven',
		] );
		await attachScreenshot(
			'Themes search',
			page.locator( '#tab-themes' )
		);
	} );
} );
