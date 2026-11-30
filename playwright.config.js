/**
 * Playwright config of the end-to-end tests, with the `@wordpress/scripts` defaults.
 *
 * The tests run in the wp-env site on port 8889, started with npm run wp-env start.
 */
const baseConfig = require( '@wordpress/scripts/config/playwright.config.js' );

module.exports = Object.assign( {}, baseConfig, {
	testDir: './tests/e2e/specs',
	// In CI, also the HTML report, with the screenshots, uploaded by the workflow.
	reporter: process.env.CI
		? [
				[ 'github' ],
				[ 'html', { open: 'never', outputFolder: 'artifacts/report' } ],
			]
		: [ [ 'list' ] ],
	use: Object.assign( {}, baseConfig.use, {
		// A screenshot at the end of each test, passed or failed.
		screenshot: 'on',
	} ),
} );
