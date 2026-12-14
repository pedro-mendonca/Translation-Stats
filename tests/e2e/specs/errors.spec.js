/**
 * End-to-end tests of the translate.wordpress.org errors: the retries of the rate limited and unavailable requests, the error notices, and the projects not found.
 */
const { test, expect } = require( '@wordpress/e2e-test-utils-playwright' );
const { setOptions, setApi, attachScreenshot } = require( '../utils' );

// The error message of the stats not loaded from translate.wordpress.org.
const UNAVAILABLE =
	"The translation stats couldn't be loaded from translate.wordpress.org. Please try again later.";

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

test.describe( 'translate.wordpress.org unavailable', () => {
	test( 'retries the rate limited and unavailable requests', async ( {
		admin,
		page,
	} ) => {
		setOptions( { plugins: HELLO_DOLLY } );

		// The first attempt of each request unavailable: the stats load with the retry.
		setApi( { code: 503, failures: 1 } );
		await admin.visitAdminPage( 'plugins.php' );

		const stats = page.locator(
			'tr[data-slug="hello-dolly"] td.column-translation-stats'
		);

		await expect(
			stats.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '50%', '40%', '70%', '30%' ] );
		await expect( stats.getByText( UNAVAILABLE ) ).toBeHidden();

		// The first attempt of each request rate limited, on the Updates screen.
		setApi( { code: 429, failures: 1 } );
		await admin.visitAdminPage( 'update-core.php' );

		const widget = page.locator( '#translation-stats-core' );

		await expect(
			widget.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '88%', '75%', '60%', '40%' ] );
		await expect( widget.getByText( UNAVAILABLE ) ).toBeHidden();
	} );

	test( 'shows the error while unavailable, and updates the stats when available', async ( {
		admin,
		page,
	} ) => {
		setOptions( { plugins: HELLO_DOLLY } );

		// All the attempts unavailable: the retries fail.
		setApi( { code: 503, failures: 99 } );
		await admin.visitAdminPage( 'plugins.php' );

		const stats = page.locator(
			'tr[data-slug="hello-dolly"] td.column-translation-stats'
		);

		await expect( stats.getByText( UNAVAILABLE ) ).toBeVisible();
		await expect(
			stats.locator( '.subproject-bar__percentage' )
		).toHaveCount( 0 );
		await attachScreenshot( 'Plugin stats unavailable', stats );

		// Available again, the stats update on click, without the error.
		setApi( {} );
		await stats.locator( '.tstats-update-button' ).click();

		await expect( stats.locator( '.tstats-update-status' ) ).toHaveText(
			'Updated!'
		);
		await expect(
			stats.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '50%', '40%', '70%', '30%' ] );
		await expect( stats.getByText( UNAVAILABLE ) ).toBeHidden();
	} );

	test( 'shows the error on the Updates screen while rate limited', async ( {
		admin,
		page,
	} ) => {
		setOptions( {} );
		setApi( { code: 429, failures: 99 } );
		await admin.visitAdminPage( 'update-core.php' );

		const widget = page.locator( '#translation-stats-core' );

		await expect( widget.getByText( UNAVAILABLE ) ).toBeVisible();
		await expect(
			widget.locator( '.subproject-bar__percentage' )
		).toHaveCount( 0 );
		await attachScreenshot( 'WordPress stats unavailable', widget );
	} );
} );

test.describe( 'Translation projects not found', () => {
	// The settings of the plugins with the warnings: not on WordPress.org, without a translation project, and without the Development and Stable subprojects.
	const plugins = {
		'local-plugin': { enabled: 'true', stable: 'true' },
		'example-plugin': { enabled: 'true', stable: 'true' },
		'hello-dolly': { enabled: 'true', dev: 'true', stable: 'true' },
	};
	const notFound = [
		'wp-plugins/example-plugin',
		'wp-plugins/hello-dolly/dev',
		'wp-plugins/hello-dolly/stable',
	];

	test( 'shows the warnings of the plugins', async ( { admin, page } ) => {
		setOptions( { plugins } );
		setApi( { not_found: notFound } );
		await admin.visitAdminPage( 'plugins.php' );

		const column = ( slug ) =>
			page.locator(
				`tr[data-slug="${ slug }"] td.column-translation-stats`
			);

		await expect( column( 'local-plugin' ) ).toContainText(
			'Plugin not found on WordPress.org'
		);
		await expect( column( 'example-plugin' ) ).toContainText(
			'Translation project not found on WordPress.org'
		);
		await expect( column( 'hello-dolly' ) ).toContainText(
			'This plugin is not properly prepared for localization.'
		);
		await expect(
			column( 'hello-dolly' ).getByRole( 'link', {
				name: 'properly prepared for localization',
			} )
		).toHaveAttribute(
			'href',
			'https://developer.wordpress.org/plugins/internationalization/how-to-internationalize-your-plugin/'
		);
		await attachScreenshot(
			'Plugins warnings',
			page.locator( '#the-list' )
		);
	} );

	test( 'hides the warnings in the settings', async ( { admin, page } ) => {
		setOptions( { plugins } );
		setApi( { not_found: notFound } );

		// The Warnings setting, checked by default.
		await admin.visitAdminPage(
			'options-general.php',
			'page=translation-stats#settings'
		);

		const checkbox = page.getByRole( 'checkbox', {
			name: 'Show translation project warnings',
		} );

		await expect( checkbox ).toBeChecked();
		await checkbox.uncheck();
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();

		await expect( page ).toHaveURL( /#settings$/ );
		await expect( checkbox ).not.toBeChecked();

		await admin.visitAdminPage( 'plugins.php' );

		// Without the warnings, but with the stats of the projects found.
		await expect(
			page.locator(
				'tr[data-slug="hello-dolly"] td.column-translation-stats .subproject-bar'
			)
		).toHaveCount( 2 );

		// Without the visible notices, other than the debug info of the development mode, with WP_DEBUG.
		await expect(
			page.locator(
				'td.column-translation-stats .notice:not(.tstats-debug-block):visible'
			)
		).toHaveCount( 0 );
		await expect(
			page.getByText(
				'This plugin is not properly prepared for localization.'
			)
		).toHaveCount( 0 );
	} );

	test( 'shows the error of the WordPress version not found on the Updates screen', async ( {
		admin,
		page,
	} ) => {
		setOptions( {} );
		// Without the version projects, as the installed version isn't on translate.wordpress.org.
		setApi( { not_found: [ 'wp' ] } );
		await admin.visitAdminPage( 'update-core.php' );

		const widget = page.locator( '#translation-stats-core' );

		await expect(
			widget.getByText(
				/^WordPress \d+\.\d+(\.\d+)?\S* translation project not found on translate\.wordpress\.org\.$/
			)
		).toBeVisible();
		await expect(
			widget.locator( '.subproject-bar__percentage' )
		).toHaveCount( 0 );
		await attachScreenshot( 'WordPress version not found', widget );
	} );
} );
