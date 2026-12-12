<?php
/**
 * Base test case for Translation Stats tests.
 *
 * @package Translation_Stats
 */

/**
 * Translation Stats test case, with helpers shared by the test classes.
 */
abstract class Translation_Stats_TestCase extends WP_UnitTestCase {

	use Translation_Stats_Test_Helpers;


	/**
	 * Retry the translate.WordPress.org API requests again in each test, as in a new page load.
	 */
	public function set_up() {
		parent::set_up();

		$api_retry = new ReflectionProperty( Translation_Stats\Translations_API::class, 'api_retry' );
		// Needed before PHP 8.1, and deprecated since PHP 8.5.
		if ( PHP_VERSION_ID < 80100 ) {
			$api_retry->setAccessible( true );
		}
		$api_retry->setValue( null, true );
	}
}
