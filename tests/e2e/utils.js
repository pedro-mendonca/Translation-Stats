/**
 * Helpers of the end-to-end tests.
 */
const { execFileSync } = require( 'child_process' );
const { test } = require( '@playwright/test' );

/**
 * Run a WP-CLI command in the wp-env site.
 *
 * @param {string[]} args WP-CLI command arguments.
 *
 * @return {string} Command output.
 */
function wpCli( args ) {
	return execFileSync(
		'npx',
		[ 'wp-env', 'run', 'cli', 'wp' ].concat( args ),
		{
			encoding: 'utf8',
			stdio: [ 'ignore', 'pipe', 'pipe' ],
		}
	);
}

/**
 * Save the Translation Stats settings, in the Portuguese (Portugal) language, and delete the cached stats.
 *
 * @param {Object} options Settings to add, as the plugins and themes settings.
 */
function setOptions( options ) {
	const settings = Object.assign(
		{
			settings: {
				translation_language: 'pt_PT',
				show_warnings: true,
				transients_expiration: '86400',
				delete_data_on_uninstall: false,
				show_core: true,
				settings_version: '2.1',
			},
			plugins: {},
			themes: {},
		},
		options
	);

	wpCli( [
		'option',
		'update',
		'tstats_settings',
		JSON.stringify( settings ),
		'--format=json',
	] );
	wpCli( [ 'transient', 'delete', '--all' ] );
}

/**
 * Attach a screenshot of a page part to the test, shown in the HTML report.
 *
 * @param {string}                             name    Screenshot name.
 * @param {import('@playwright/test').Locator} locator Page part.
 */
async function attachScreenshot( name, locator ) {
	await test.info().attach( name, {
		body: await locator.screenshot(),
		contentType: 'image/png',
	} );
}

module.exports = { wpCli, setOptions, attachScreenshot };
