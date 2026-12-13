/**
 * End-to-end tests of the Translation Stats block: the editor settings and preview, and the published post.
 */
const { test, expect } = require( '@wordpress/e2e-test-utils-playwright' );
const { setOptions, wpCli, attachScreenshot } = require( '../utils' );

/**
 * Insert the Translation Stats block, and set its plugin and language in the block settings.
 *
 * @param {Object} fixtures        Test fixtures.
 * @param {Object} fixtures.editor Editor utils.
 * @param {Object} fixtures.page   Page.
 * @param {string} search          Plugin search text.
 * @param {string} plugin          Plugin name, in the search results.
 */
async function insertBlock( { editor, page }, search, plugin ) {
	await editor.insertBlock( { name: 'translation-stats/stats' } );

	// Without a project, the instructions to select one.
	await expect(
		editor.canvas.getByText(
			'Select a plugin, a theme or WordPress in the block settings'
		)
	).toBeVisible();

	await editor.openDocumentSettingsSidebar();

	const project = page.getByRole( 'combobox', { name: 'Plugin' } );
	await project.fill( search );
	await page.getByRole( 'option', { name: plugin, exact: true } ).click();

	await page
		.getByRole( 'combobox', { name: 'Language' } )
		.selectOption( 'pt_PT' );
}

test.describe( 'Translation Stats block', () => {
	test.beforeEach( async ( { admin } ) => {
		setOptions( {} );
		await admin.createNewPost();
	} );

	test( 'shows the stats of an installed plugin, loaded in the background, and on the published post', async ( {
		editor,
		page,
	} ) => {
		await insertBlock( { editor, page }, 'hello', 'Hello Dolly' );

		const block = editor.canvas.getByRole( 'document', {
			name: 'Block: Translation Stats',
		} );

		// The stats placeholder, while the stats load in the background.
		await expect(
			block.locator( '.translation-stats-placeholder' )
		).toBeVisible();
		await expect( block ).toContainText( 'Hello Dolly' );

		// The stats loaded by WP-Cron, shown in the preview when cached: the default Stable and Stable Readme.
		wpCli( [ 'cron', 'event', 'run', '--due-now' ] );
		await expect(
			block.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '70%', '30%' ], { timeout: 20_000 } );
		await attachScreenshot( 'Block preview with the stats', block );

		const postId = await editor.publishPost();
		await page.goto( '/?p=' + postId );

		// The cached stats on the published post.
		const published = page.locator( '.wp-block-translation-stats-stats' );
		await expect( published ).toContainText( 'Hello Dolly' );
		await expect(
			published.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '70%', '30%' ] );
		await attachScreenshot( 'Published post with the stats', published );
	} );

	test( 'searches the plugins on WordPress.org, and updates the stats from the toolbar', async ( {
		editor,
		page,
	} ) => {
		await insertBlock( { editor, page }, 'remote', 'Remote Plugin' );

		const block = editor.canvas.getByRole( 'document', {
			name: 'Block: Translation Stats',
		} );
		await expect( block ).toContainText( 'Remote Plugin' );

		// The Update button loads the stats in the editor, without WP-Cron.
		const update = page.waitForResponse(
			( response ) =>
				decodeURIComponent( response.url() ).includes(
					'translation-stats/v1/block-stats'
				) && 'POST' === response.request().method()
		);
		await editor.clickBlockToolbarButton( 'Update translation stats' );
		expect( ( await update ).ok() ).toBe( true );

		await expect(
			block.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '65%', '45%' ] );
		await attachScreenshot(
			'Block preview of a WordPress.org plugin',
			block
		);
	} );

	test( 'shows the stats of the installed WordPress version, with the selected subprojects', async ( {
		editor,
		page,
	} ) => {
		await editor.insertBlock( { name: 'translation-stats/stats' } );
		await editor.openDocumentSettingsSidebar();

		await page
			.getByRole( 'combobox', { name: 'Type' } )
			.selectOption( 'wp' );

		// Without the project search, and with the WordPress subprojects, all selected.
		await expect(
			page.getByRole( 'combobox', { name: 'Plugin' } )
		).toHaveCount( 0 );
		await expect(
			page.getByRole( 'checkbox', { name: 'Administration' } )
		).toBeChecked();
		await expect(
			page.getByRole( 'checkbox', { name: 'Continents & Cities' } )
		).toBeChecked();

		await page
			.getByRole( 'combobox', { name: 'Language' } )
			.selectOption( 'pt_PT' );

		const block = editor.canvas.getByRole( 'document', {
			name: 'Block: Translation Stats',
		} );

		// The stats placeholder, while the version projects and the stats load in the background.
		await expect(
			block.locator( '.translation-stats-placeholder' )
		).toBeVisible();
		await expect( block ).toContainText( /WordPress \d+\.\d+/ );

		wpCli( [ 'cron', 'event', 'run', '--due-now' ] );
		await expect(
			block.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '88%', '75%', '60%', '40%' ], { timeout: 20_000 } );

		// Without the Network Admin subproject.
		await page.getByRole( 'checkbox', { name: 'Network Admin' } ).uncheck();
		await expect(
			block.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '88%', '75%', '40%' ] );
		await expect(
			block.locator( '.subproject-bar__name' ).first()
		).toHaveText( /^\d+\.\d+\.x - Development$/ );
		await attachScreenshot( 'Block preview of WordPress', block );

		const postId = await editor.publishPost();
		await page.goto( '/?p=' + postId );

		const published = page.locator( '.wp-block-translation-stats-stats' );
		await expect(
			published.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '88%', '75%', '40%' ] );
		await expect(
			published.locator( '.translation-stats-title a' )
		).toHaveAttribute(
			'href',
			'https://translate.wordpress.org/locale/pt/default/wp/dev'
		);
		await attachScreenshot(
			'Published post with the WordPress stats',
			published
		);
	} );
} );
