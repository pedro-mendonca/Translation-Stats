/**
 * Playwright config of the end-to-end tests, with the `@wordpress/scripts` defaults.
 *
 * The tests run in the wp-env site on port 8889, started with npm run wp-env start.
 */
const baseConfig = require( '@wordpress/scripts/config/playwright.config.js' );

module.exports = Object.assign( {}, baseConfig, {
	testDir: './tests/e2e/specs',
} );
