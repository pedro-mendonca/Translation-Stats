/**
 * End-to-end tests of the settings page: the plugins and themes tables, the settings form, the language, and the tools.
 */
const { test, expect } = require( '@wordpress/e2e-test-utils-playwright' );
const { wpCli, setOptions, attachScreenshot } = require( '../utils' );

// The Hello Dolly settings, with all its subprojects.
const HELLO_DOLLY = {
	'hello-dolly': {
		enabled: 'true',
		dev: 'true',
		'dev-readme': 'true',
		stable: 'true',
		'stable-readme': 'true',
	},
};

/**
 * Get the saved Translation Stats settings.
 *
 * @return {Object} Settings.
 */
function getOptions() {
	return JSON.parse(
		wpCli( [ 'option', 'get', 'tstats_settings', '--format=json' ] )
	);
}

/**
 * Count the cached translation stats of the plugins, themes and WordPress.
 *
 * @return {number} Transients count.
 */
function countCachedStats() {
	return parseInt(
		wpCli( [
			'transient',
			'list',
			'--search=translation_stats_*',
			'--format=count',
		] ),
		10
	);
}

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
			'Local Plugin',
			'Translation Stats',
		] );

		await name.click();

		await expect( name ).toHaveAttribute( 'aria-sort', 'descending' );
		expect( await rowNames( table, 'plugin-name' ) ).toEqual( [
			'Translation Stats',
			'Local Plugin',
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
		expect( await rowNames( table, 'plugin-name' ) ).toHaveLength( 4 );
	} );

	test( 'enables a plugin on WordPress.org, with its subprojects, and saves', async ( {
		page,
	} ) => {
		const row = page.locator(
			'#tstats-table-plugins tr[data-plugin="example-plugin"]'
		);

		// The plugins not on WordPress.org can't be enabled.
		await expect(
			page.locator( '#tstats-table-plugins tr.disabled td.plugin-name' )
		).toContainText( [ 'Local Plugin', 'Translation Stats' ] );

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
	test( 'enables a theme, and shows its stats on the Themes screen', async ( {
		admin,
		page,
	} ) => {
		setOptions( {} );
		await admin.visitAdminPage(
			'options-general.php',
			'page=translation-stats#themes'
		);

		const row = page.locator(
			'#tstats-table-themes tr[data-theme="twentytwentyfour"]'
		);
		const checkbox = row.locator( 'input.checkbox-theme' );

		await expect( checkbox ).not.toBeChecked();
		await checkbox.check();
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();

		await expect(
			page.locator( '#setting-error-settings_updated' )
		).toBeVisible();
		await expect( page ).toHaveURL( /#themes$/ );
		await expect( checkbox ).toBeChecked();
		expect( getOptions().themes ).toEqual( {
			twentytwentyfour: { enabled: true },
		} );

		// The stats of the enabled theme only.
		await admin.visitAdminPage( 'themes.php' );

		await expect(
			page.locator(
				'.theme[data-slug="twentytwentyfour"] .tstats-theme-card'
			)
		).toHaveText( 'Translated to Português: 62%' );
		await expect( page.locator( '.tstats-theme-card' ) ).toHaveCount( 1 );
	} );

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

test.describe( 'Settings language', () => {
	test( 'shows the translation stats in the language of the settings', async ( {
		admin,
		page,
	} ) => {
		setOptions( { plugins: HELLO_DOLLY } );
		await admin.visitAdminPage(
			'options-general.php',
			'page=translation-stats#settings'
		);

		// German, from the WordPress translations.
		await page
			.getByRole( 'combobox', { name: 'Select translation language' } )
			.selectOption( 'de_DE' );
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();

		await expect( page ).toHaveURL( /#settings$/ );
		expect( getOptions().settings.translation_language ).toBe( 'de_DE' );

		// The plugins stats in German, with the links to the German translations.
		await admin.visitAdminPage( 'plugins.php' );

		const stats = page.locator(
			'tr[data-slug="hello-dolly"] td.column-translation-stats'
		);

		await expect(
			stats.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '50%', '60%', '30%', '70%' ] );
		await expect(
			stats.getByRole( 'link', { name: 'Deutsch' } )
		).toBeVisible();
		await expect(
			stats.locator( '.content__subproject.stable a' )
		).toHaveAttribute(
			'href',
			'https://translate.wordpress.org/projects/wp-plugins/hello-dolly/stable/de/default'
		);
		await attachScreenshot(
			'Hello Dolly translation stats in German',
			stats
		);

		// The WordPress stats in German.
		await admin.visitAdminPage( 'update-core.php' );

		const widget = page.locator( '#translation-stats-core' );

		await expect(
			widget.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '12%', '25%', '40%', '60%' ] );
		await expect(
			widget.getByRole( 'link', { name: 'Deutsch' } )
		).toBeVisible();
	} );
} );

test.describe( 'Settings tools', () => {
	test.beforeEach( async ( { admin } ) => {
		setOptions( { plugins: HELLO_DOLLY } );

		// The stats cached when loaded on the Plugins screen.
		await admin.visitAdminPage( 'plugins.php' );
		await expect(
			admin.page.locator(
				'tr[data-slug="hello-dolly"] .subproject-bar__percentage'
			)
		).toHaveCount( 4 );

		await admin.visitAdminPage(
			'options-general.php',
			'page=translation-stats#tools'
		);
	} );

	test( 'cleans the cache, after the confirmation', async ( { page } ) => {
		expect( countCachedStats() ).toBeGreaterThan( 0 );

		const clean = page.getByRole( 'button', { name: 'Clean' } );

		// Canceled, the stats stay cached.
		page.once( 'dialog', ( dialog ) => dialog.dismiss() );
		await clean.click();

		expect( countCachedStats() ).toBeGreaterThan( 0 );

		// Confirmed, the stats are deleted.
		page.once( 'dialog', ( dialog ) => dialog.accept() );
		await clean.click();

		await expect(
			page.getByText( 'Cache cleaned successfully.' )
		).toBeVisible();
		expect( countCachedStats() ).toBe( 0 );
	} );

	test( 'resets the settings, after the confirmation', async ( { page } ) => {
		const reset = page.getByRole( 'button', { name: 'Reset' } );

		// Canceled, the settings stay.
		page.once( 'dialog', ( dialog ) => dialog.dismiss() );
		await reset.click();

		expect( getOptions().plugins ).toEqual( HELLO_DOLLY );

		// Confirmed, the default settings: without plugins, in the site language.
		page.once( 'dialog', ( dialog ) => dialog.accept() );
		await reset.click();

		await expect(
			page.getByText( 'Settings restored successfully.' )
		).toBeVisible();

		const options = getOptions();

		expect( Object.keys( options.plugins ) ).toHaveLength( 0 );
		expect( options.settings.translation_language ).toBe( 'site-default' );
		expect( options.settings.show_warnings ).toBe( true );
	} );

	test( 'caches the stats for the expiration of the settings', async ( {
		admin,
		page,
	} ) => {
		await page
			.getByRole( 'combobox', { name: 'Select cache expiration' } )
			.selectOption( '3600' );
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();

		await expect( page ).toHaveURL( /#tools$/ );
		expect( getOptions().settings.transients_expiration ).toBe( '3600' );

		// The stats loaded again, cached for 60 minutes.
		wpCli( [ 'transient', 'delete', '--all' ] );
		await admin.visitAdminPage( 'plugins.php' );
		await expect(
			page.locator(
				'tr[data-slug="hello-dolly"] .subproject-bar__percentage'
			)
		).toHaveCount( 4 );

		const timeout = parseInt(
			wpCli( [
				'option',
				'get',
				'_transient_timeout_translation_stats_plugin_hello-dolly_stable_pt_PT',
			] ),
			10
		);
		const expiration = timeout - Math.floor( Date.now() / 1000 );

		expect( expiration ).toBeGreaterThan( 3500 );
		expect( expiration ).toBeLessThanOrEqual( 3600 );
	} );
} );
