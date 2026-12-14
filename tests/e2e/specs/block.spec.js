/**
 * End-to-end tests of the Translation Stats block: the editor settings and preview, and the published post.
 */
const { test, expect } = require( '@wordpress/e2e-test-utils-playwright' );
const { setOptions, setApi, wpCli, attachScreenshot } = require( '../utils' );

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

/**
 * Update the block stats from the block toolbar, without WP-Cron.
 *
 * @param {Object} fixtures        Test fixtures.
 * @param {Object} fixtures.editor Editor utils.
 * @param {Object} fixtures.page   Page.
 */
async function updateBlockStats( { editor, page } ) {
	const update = page.waitForResponse(
		( response ) =>
			decodeURIComponent( response.url() ).includes(
				'translation-stats/v1/block-stats'
			) && 'POST' === response.request().method()
	);
	await editor.clickBlockToolbarButton( 'Update translation stats' );
	expect( ( await update ).ok() ).toBe( true );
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

	test( 'shows the stats of the installed WordPress version, loaded in the background on the published post', async ( {
		editor,
		page,
	} ) => {
		await editor.insertBlock( { name: 'translation-stats/stats' } );
		await editor.openDocumentSettingsSidebar();

		await page
			.getByRole( 'combobox', { name: 'Type' } )
			.selectOption( 'wp' );

		// The latest version by default, and the WordPress subprojects, all selected.
		const version = page.getByRole( 'combobox', { name: 'Version' } );
		await expect( version ).toHaveValue(
			/^Latest \(\d+\.\d+\.x - Development\)$/
		);

		// The installed version, that follows the WordPress updates.
		await version.fill( 'Installed' );
		await page
			.getByRole( 'option', {
				name: /^Installed version \(WordPress \d+\.\d+/,
			} )
			.click();
		await expect( version ).toHaveValue( /^Installed version/ );
		await expect(
			page.getByRole( 'checkbox', { name: 'Administration' } )
		).toBeChecked();
		await expect(
			page.getByRole( 'checkbox', { name: 'Continents & Cities' } )
		).toBeChecked();

		await page
			.getByRole( 'combobox', { name: 'Language' } )
			.selectOption( 'pt_PT' );

		// Without the Network Admin subproject.
		await page.getByRole( 'checkbox', { name: 'Network Admin' } ).uncheck();

		const block = editor.canvas.getByRole( 'document', {
			name: 'Block: Translation Stats',
		} );

		// The stats placeholder, while the version projects and the stats load in the background.
		await expect(
			block.locator( '.translation-stats-placeholder' )
		).toBeVisible();
		await expect( block ).toContainText( /WordPress \d+\.\d+(?!\.x)/ );

		// Published before loading the stats: the placeholder, and the stats shown when loaded in the background.
		const postId = await editor.publishPost();
		await page.goto( '/?p=' + postId );

		const published = page.locator( '.wp-block-translation-stats-stats' );
		await expect(
			published.locator( '.translation-stats-placeholder' )
		).toBeVisible();

		wpCli( [ 'cron', 'event', 'run', '--due-now' ] );

		await expect(
			published.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '88%', '75%', '40%' ], { timeout: 20_000 } );
		await expect(
			published.locator( '.subproject-bar__name' ).first()
		).toHaveText( /^\d+\.\d+\.x - Development$/ );

		// The bars width of the installed version project, the Development project, loaded on the page.
		const width = ( subproject ) =>
			published
				.locator(
					`.content__subproject.${ subproject } div.subproject`
				)
				.evaluate( ( bar ) =>
					Math.round(
						( 100 * bar.getBoundingClientRect().width ) /
							bar.closest( 'a' ).getBoundingClientRect().width
					)
				);
		expect( await width( 'admin' ) ).toBeGreaterThan( 70 );
		expect( await width( 'admin' ) ).toBeLessThan( 80 );
		expect( await width( 'cc' ) ).toBeLessThan( 45 );
		await expect(
			published.locator( '.translation-stats-widget' )
		).toHaveAttribute( 'data-slug', 'dev' );
		await attachScreenshot(
			'Published post with the WordPress stats loaded on the page',
			published
		);

		// The cached stats, with the translate.wordpress.org link of the version project.
		await page.reload();
		await expect(
			published.locator( '.translation-stats-title a' )
		).toHaveAttribute(
			'href',
			'https://translate.wordpress.org/locale/pt/default/wp/dev'
		);
	} );

	test( 'shows the stats of a WordPress version on translate.wordpress.org', async ( {
		editor,
		page,
	} ) => {
		await editor.insertBlock( { name: 'translation-stats/stats' } );
		await editor.openDocumentSettingsSidebar();

		await page
			.getByRole( 'combobox', { name: 'Type' } )
			.selectOption( 'wp' );
		await page
			.getByRole( 'combobox', { name: 'Language' } )
			.selectOption( 'pt_PT' );

		// The version projects on translate.wordpress.org, in the search field.
		const version = page.getByRole( 'combobox', { name: 'Version' } );
		// Without the other subprojects, as the archive.
		await version.fill( 'Archive' );
		await expect(
			page.getByRole( 'option', { name: /Archive/ } )
		).toHaveCount( 0 );
		await version.fill( '5.0' );
		await page
			.getByRole( 'option', { name: '5.0.x', exact: true } )
			.click();

		const block = editor.canvas.getByRole( 'document', {
			name: 'Block: Translation Stats',
		} );
		await expect( block ).toContainText( 'WordPress 5.0.x' );

		// Updated from the toolbar, without WP-Cron.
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
		).toHaveText( [ '100%', '100%', '100%', '100%' ] );
		await expect(
			block.locator( '.subproject-bar__name' ).first()
		).toHaveText( '5.0.x' );
		await attachScreenshot( 'Block preview of WordPress 5.0.x', block );
	} );
} );

test.describe( 'Translation Stats block options', () => {
	test.beforeEach( async ( { admin } ) => {
		setOptions( {} );
		await admin.createNewPost();
	} );

	test( 'shows the stats of a theme, without subprojects', async ( {
		editor,
		page,
	} ) => {
		await editor.insertBlock( { name: 'translation-stats/stats' } );
		await editor.openDocumentSettingsSidebar();

		await page
			.getByRole( 'combobox', { name: 'Type' } )
			.selectOption( 'themes' );

		const theme = page.getByRole( 'combobox', { name: 'Theme' } );
		await theme.fill( 'Twenty Twenty-Four' );
		await page
			.getByRole( 'option', { name: 'Twenty Twenty-Four', exact: true } )
			.click();
		await page
			.getByRole( 'combobox', { name: 'Language' } )
			.selectOption( 'pt_PT' );

		// The themes have no subprojects to select.
		await expect(
			page.getByRole( 'button', { name: 'Subprojects' } )
		).toHaveCount( 0 );

		const block = editor.canvas.getByRole( 'document', {
			name: 'Block: Translation Stats',
		} );
		await updateBlockStats( { editor, page } );

		await expect(
			block.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '62%' ] );
		await expect( block.locator( '.subproject-bar__name' ) ).toHaveText( [
			'Twenty Twenty-Four',
		] );
		await expect(
			block.locator( '.translation-stats-title a' )
		).toHaveAttribute(
			'href',
			'https://translate.wordpress.org/locale/pt/default/wp-themes/twentytwentyfour'
		);
		await attachScreenshot( 'Block preview of a theme', block );
	} );

	test( 'shows the stats in the block language, with the selected subprojects and the display options', async ( {
		editor,
		page,
	} ) => {
		await insertBlock( { editor, page }, 'hello', 'Hello Dolly' );

		// German, instead of the language of the settings.
		await page
			.getByRole( 'combobox', { name: 'Language' } )
			.selectOption( 'de_DE' );

		// The Development subprojects, without the default Stable Readme.
		await page
			.getByRole( 'checkbox', { name: 'Development', exact: true } )
			.check();
		await page
			.getByRole( 'checkbox', { name: 'Development Readme' } )
			.check();
		await page.getByRole( 'checkbox', { name: 'Stable Readme' } ).uncheck();
		await expect(
			page.getByRole( 'checkbox', { name: 'Stable', exact: true } )
		).toBeChecked();

		// A custom name, without the language and the strings count.
		await page.getByRole( 'textbox', { name: 'Name' } ).fill( 'Dolly' );
		await page
			.getByRole( 'checkbox', { name: 'Show the language' } )
			.uncheck();
		await page
			.getByRole( 'checkbox', { name: 'Show the strings count' } )
			.uncheck();

		const block = editor.canvas.getByRole( 'document', {
			name: 'Block: Translation Stats',
		} );
		await updateBlockStats( { editor, page } );

		await expect(
			block.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '50%', '60%', '30%' ] );

		const postId = await editor.publishPost();
		await page.goto( '/?p=' + postId );

		const published = page.locator( '.wp-block-translation-stats-stats' );

		await expect(
			published.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '50%', '60%', '30%' ] );
		await expect( published.locator( '.subproject-bar__name' ) ).toHaveText(
			[ 'Development', 'Development Readme', 'Stable' ]
		);
		await expect(
			published.locator( '.content__subproject.dev a' )
		).toHaveAttribute(
			'href',
			'https://translate.wordpress.org/projects/wp-plugins/hello-dolly/dev/de/default'
		);
		await expect(
			published.locator( '.translation-stats-name' )
		).toHaveText( 'Dolly' );
		await expect(
			published.locator( '.translation-stats-title' )
		).toHaveCount( 0 );
		await expect( published ).toHaveClass( /\btstats-hide-counts\b/ );
		await expect(
			published.locator( '.subproject-bar__count' ).first()
		).toBeHidden();
		await attachScreenshot(
			'Published post with the block options',
			published
		);
	} );

	test( 'pins the WordPress version in development, as the latest version', async ( {
		editor,
		page,
	} ) => {
		await editor.insertBlock( { name: 'translation-stats/stats' } );
		await editor.openDocumentSettingsSidebar();

		await page
			.getByRole( 'combobox', { name: 'Type' } )
			.selectOption( 'wp' );
		await page
			.getByRole( 'combobox', { name: 'Language' } )
			.selectOption( 'pt_PT' );

		// The version branch in development, from the Latest version name, before its version project exists.
		const version = page.getByRole( 'combobox', { name: 'Version' } );
		const branch = ( await version.inputValue() ).match(
			/^Latest \((\d+\.\d+\.x) - Development\)$/
		)[ 1 ];

		await version.fill( branch );
		await page.getByRole( 'option', { name: branch, exact: true } ).click();
		await expect( version ).toHaveValue( branch );

		const block = editor.canvas.getByRole( 'document', {
			name: 'Block: Translation Stats',
		} );
		await updateBlockStats( { editor, page } );

		// The stats of the Development project, while it's the version branch in development.
		await expect(
			block.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '88%', '75%', '60%', '40%' ] );
		await expect(
			block.locator( '.subproject-bar__name' ).first()
		).toHaveText( branch + ' - Development' );
		await expect(
			block.locator( '.translation-stats-widget' )
		).toHaveAttribute( 'data-slug', 'dev' );
		await attachScreenshot( 'Block preview of the pinned version', block );
	} );

	test( 'shows the update error while unavailable', async ( {
		editor,
		page,
	} ) => {
		await insertBlock( { editor, page }, 'remote', 'Remote Plugin' );

		// All the attempts unavailable: the retries fail.
		setApi( { code: 503, failures: 99 } );

		const update = page.waitForResponse(
			( response ) =>
				decodeURIComponent( response.url() ).includes(
					'translation-stats/v1/block-stats'
				) && 'POST' === response.request().method()
		);
		await editor.clickBlockToolbarButton( 'Update translation stats' );
		expect( ( await update ).ok() ).toBe( false );

		const error = editor.canvas.getByText(
			"The translation stats couldn't be loaded from translate.wordpress.org. Please try again later."
		);
		await expect( error ).toBeVisible();
		await attachScreenshot(
			'Block update error',
			editor.canvas.locator( '.is-root-container' )
		);

		// Available again, the stats update, without the error.
		setApi( {} );
		await updateBlockStats( { editor, page } );

		await expect( error ).toHaveCount( 0 );
		await expect(
			editor.canvas
				.getByRole( 'document', { name: 'Block: Translation Stats' } )
				.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '65%', '45%' ] );
	} );

	test( 'shows the subprojects not found', async ( { editor, page } ) => {
		setApi( { not_found: [ 'wp-plugins/remote-plugin/stable-readme' ] } );
		await insertBlock( { editor, page }, 'remote', 'Remote Plugin' );

		const block = editor.canvas.getByRole( 'document', {
			name: 'Block: Translation Stats',
		} );
		await updateBlockStats( { editor, page } );

		// The Stable stats, and the Stable Readme not found.
		await expect(
			block.locator( '.subproject-bar__percentage' )
		).toHaveText( [ '65%' ] );
		await expect(
			block.locator( '.content__subproject.stable-readme' )
		).toContainText( 'Not found' );
		await attachScreenshot(
			'Block preview with a subproject not found',
			block
		);
	} );
} );
