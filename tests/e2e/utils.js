/**
 * Helpers of the end-to-end tests.
 */
const { execFileSync } = require( 'child_process' );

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
				settings_version: '2.0',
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

module.exports = { wpCli, setOptions };
