/**
 * End-to-end tests of the one-time notices: the plugin activation, and the settings update.
 */
const { test, expect } = require( '@wordpress/e2e-test-utils-playwright' );
const { wpCli, setOptions, attachScreenshot } = require( '../utils' );

/**
 * Get the Translation Stats plugin name in WP-CLI: its folder, as the folder of the wp-env project.
 *
 * @return {string} Plugin name.
 */
function pluginName() {
	const plugins = JSON.parse(
		wpCli( [ 'plugin', 'list', '--fields=name,file', '--format=json' ] )
	);

	return plugins.find( ( plugin ) =>
		plugin.file.endsWith( '/translation-stats.php' )
	).name;
}

test.describe( 'One-time notices', () => {
	test.afterEach( () => {
		// Active for the next tests, also if the test fails before activating it.
		const plugins = JSON.parse(
			wpCli( [ 'plugin', 'list', '--status=inactive', '--format=json' ] )
		);
		const plugin = pluginName();

		if ( plugins.some( ( inactive ) => plugin === inactive.name ) ) {
			wpCli( [ 'plugin', 'activate', plugin ] );
		}
	} );

	test( 'shows the activation notice once, with the settings link', async ( {
		admin,
		page,
	} ) => {
		setOptions( {} );
		wpCli( [ 'plugin', 'deactivate', pluginName() ] );

		await admin.visitAdminPage( 'plugins.php' );
		await page
			.locator( 'tr[data-plugin$="/translation-stats.php"]' )
			.getByRole( 'link', { name: 'Activate Translation Stats' } )
			.click();

		const notice = page.locator( '.notice' ).filter( {
			hasText: 'Thank you for installing Translation Stats.',
		} );

		await expect( notice ).toBeVisible();
		await expect(
			notice.getByRole( 'link', { name: 'settings' } )
		).toHaveAttribute(
			'href',
			/\/wp-admin\/options-general\.php\?page=translation-stats$/
		);
		await attachScreenshot( 'Activation notice', notice );

		// Only once.
		await page.reload();
		await expect(
			page.getByText( 'Thank you for installing Translation Stats.' )
		).toHaveCount( 0 );
	} );

	test( 'shows the settings update notice once, after updating the settings', async ( {
		admin,
		page,
	} ) => {
		setOptions( {} );

		// The settings of the version 2.0, without the WordPress tab setting.
		// Saved last: the next request updates them, also a WP-CLI command.
		wpCli( [
			'option',
			'update',
			'tstats_settings',
			JSON.stringify( {
				settings: {
					translation_language: 'pt_PT',
					show_warnings: true,
					transients_expiration: '86400',
					delete_data_on_uninstall: false,
					settings_version: '2.0',
				},
				plugins: {},
				themes: {},
			} ),
			'--format=json',
		] );

		await admin.visitAdminPage( 'index.php' );

		const notice = page.locator( '.notice' ).filter( {
			hasText:
				'Translation Stats settings database successfully updated from version 2.0 to version 2.1.',
		} );

		await expect( notice ).toBeVisible();
		await attachScreenshot( 'Settings update notice', notice );

		// The settings updated, with the WordPress tab setting.
		const options = JSON.parse(
			wpCli( [ 'option', 'get', 'tstats_settings', '--format=json' ] )
		);

		expect( options.settings.settings_version ).toBe( '2.1' );
		expect( options.settings.show_core ).toBe( true );
		expect( options.settings.translation_language ).toBe( 'pt_PT' );

		// Only once.
		await page.reload();
		await expect(
			page.getByText(
				'Translation Stats settings database successfully updated'
			)
		).toHaveCount( 0 );
	} );
} );
