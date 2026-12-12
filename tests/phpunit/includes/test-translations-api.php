<?php
/**
 * Class Translations_API Test.
 *
 * @package Translation_Stats
 */

use Translation_Stats\Translations_API;


/**
 * Translations_API test case.
 */
class Test_Translations_API extends Translation_Stats_TestCase {


	/**
	 * Test get plugin slug from its file path.
	 */
	public function test_get_plugin_slug() {

		// Given a complete file path with folder and file.
		$plugin_slug = Translations_API::get_plugin_slug( 'translation-stats/translation-stats.php' );

		$this->assertSame( $plugin_slug, 'translation-stats' );

		// Given just the file name and extension.
		$plugin_slug = Translations_API::get_plugin_slug( 'translation-stats.php' );

		$this->assertSame( $plugin_slug, 'translation-stats' );

		// Given just a slug.
		$plugin_slug = Translations_API::get_plugin_slug( 'Translation Stats' );

		$this->assertSame( $plugin_slug, 'translation-stats' );

		$plugin_slug = Translations_API::get_plugin_slug( 'translation-stats' );

		$this->assertSame( $plugin_slug, 'translation-stats' );
	}








	/**
	 * Test the translate.wordpress.org plugins subprojects structure with 'slug' and 'name'.
	 */
	public function test_plugin_subprojects() {

		$plugin_subprojects = Translations_API::plugin_subprojects();

		$expected = array(
			array(
				'slug' => 'dev',
				/* translators: Subproject name in translate.wordpress.org, do not translate! */
				'name' => _x( 'Development', 'Subproject name', 'translation-stats' ),
			),
			array(
				'slug' => 'dev-readme',
				/* translators: Subproject name in translate.wordpress.org, do not translate! */
				'name' => _x( 'Development Readme', 'Subproject name', 'translation-stats' ),
			),
			array(
				'slug' => 'stable',
				/* translators: Subproject name in translate.wordpress.org, do not translate! */
				'name' => _x( 'Stable', 'Subproject name', 'translation-stats' ),
			),
			array(
				'slug' => 'stable-readme',
				/* translators: Subproject name in translate.wordpress.org, do not translate! */
				'name' => _x( 'Stable Readme', 'Subproject name', 'translation-stats' ),
			),
		);

		$this->assertSame(
			$plugin_subprojects,
			$expected
		);
	}


	/**
	 * Data provider.
	 *
	 * @var array
	 */
	public function provide_test_translate_url() {
		return array(
			// No API.
			array(
				'project'         => 'languages',
				'api'             => false,
				'expected_result' => 'https://translate.wordpress.org/languages/',
			),
			array(
				'project'         => 'wp',
				'api'             => false,
				'expected_result' => 'https://translate.wordpress.org/projects/wp/',
			),
			array(
				'project'         => 'plugins',
				'api'             => false,
				'expected_result' => 'https://translate.wordpress.org/projects/wp-plugins/',
			),
			array(
				'project'         => 'themes',
				'api'             => false,
				'expected_result' => 'https://translate.wordpress.org/projects/wp-themes/',
			),
			array(
				'project'         => 'other',
				'api'             => false,
				'expected_result' => 'https://translate.wordpress.org/',
			),
			array(
				'project'         => '',
				'api'             => false,
				'expected_result' => 'https://translate.wordpress.org/',
			),
			// No API.
			array(
				'project'         => 'languages',
				'api'             => true,
				'expected_result' => 'https://translate.wordpress.org/api/languages/',
			),
			array(
				'project'         => 'wp',
				'api'             => true,
				'expected_result' => 'https://translate.wordpress.org/api/projects/wp/',
			),
			array(
				'project'         => 'plugins',
				'api'             => true,
				'expected_result' => 'https://translate.wordpress.org/api/projects/wp-plugins/',
			),
			array(
				'project'         => 'themes',
				'api'             => true,
				'expected_result' => 'https://translate.wordpress.org/api/projects/wp-themes/',
			),
			array(
				'project'         => 'other',
				'api'             => true,
				'expected_result' => 'https://translate.wordpress.org/api/',
			),
			array(
				'project'         => '',
				'api'             => true,
				'expected_result' => 'https://translate.wordpress.org/api/',
			),
		);
	}


	/**
	 * Test the translate site URL.
	 *
	 * @dataProvider provide_test_translate_url
	 *
	 * @param string $project           The project.
	 * @param bool   $api               Wether to get an API URL.
	 * @param string $expected_result   The expected result for the test.
	 */
	public function test_translate_url( $project, $api, $expected_result ) {

		$translate_url = Translations_API::translate_url( $project, $api );

		$this->assertSame(
			$translate_url,
			$expected_result
		);
	}


	/**
	 * Test get the plugin metadata from the plugins updates transient, with or without available update, or from the plugin file if not on WordPress.org.
	 */
	public function test_plugin_metadata() {

		$update_plugins = new stdClass();

		$update_plugins->response  = array(
			'akismet/akismet.php' => (object) array(
				'id'          => 'w.org/plugins/akismet',
				'slug'        => 'akismet',
				'new_version' => '99.0',
			),
		);
		$update_plugins->no_update = array(
			'hello.php' => (object) array(
				'id'   => 'w.org/plugins/hello-dolly',
				'slug' => 'hello-dolly',
			),
		);

		set_site_transient( 'update_plugins', $update_plugins );

		// Plugin with available update.
		$this->assertTrue( Translations_API::plugin_on_wporg( 'akismet/akismet.php' ) );
		$this->assertSame( '99.0', Translations_API::plugin_metadata( 'akismet/akismet.php', 'new_version' ) );

		// Plugin without available update.
		$this->assertSame( 'hello-dolly', Translations_API::plugin_metadata( 'hello.php', 'slug' ) );
		$this->assertNull( Translations_API::plugin_metadata( 'hello.php', 'new_version' ) );

		// Plugin not on WordPress.org, with the slug from the plugin file.
		$this->assertFalse( Translations_API::plugin_on_wporg( 'other/other.php' ) );
		$this->assertSame( 'other', Translations_API::plugin_metadata( 'other/other.php', 'slug' ) );
		$this->assertSame( '', Translations_API::plugin_metadata( 'other/other.php', 'new_version' ) );
	}


	/**
	 * Test if a theme is on WordPress.org, from the themes updates transient, with or without available update.
	 */
	public function test_theme_on_wporg() {

		delete_site_transient( 'update_themes' );

		$this->assertFalse( Translations_API::theme_on_wporg( 'twentytwentyfive' ) );

		set_site_transient(
			'update_themes',
			(object) array(
				'response'  => array( 'twentytwentyfour' => array( 'new_version' => '99.0' ) ),
				'no_update' => array( 'twentytwentyfive' => array( 'new_version' => '1.0' ) ),
			)
		);

		$this->assertTrue( Translations_API::theme_on_wporg( 'twentytwentyfour' ) );
		$this->assertTrue( Translations_API::theme_on_wporg( 'twentytwentyfive' ) );
		$this->assertFalse( Translations_API::theme_on_wporg( 'other-theme' ) );
	}


	/**
	 * Mock the translate.WordPress.org API with a response for each request, the last one repeated, and log the retry delays.
	 *
	 * @param array<int, int|WP_Error> $responses     Response codes, or errors, in order.
	 * @param string                   $retry_after   Retry-After header of the responses.
	 *
	 * @return object   The requests count and the delays, updated with the requests.
	 */
	private function mock_api_responses( $responses, $retry_after = '' ) {

		$log = (object) array(
			'requests' => 0,
			'delays'   => array(),
		);

		remove_all_filters( 'pre_http_request' );

		add_filter(
			'pre_http_request',
			function () use ( $log, $responses, $retry_after ) {

				$response = $responses[ min( $log->requests, count( $responses ) - 1 ) ];

				++$log->requests;

				if ( is_wp_error( $response ) ) {
					return $response;
				}

				return array(
					'headers'  => '' === $retry_after ? array() : array( 'retry-after' => $retry_after ),
					'body'     => '{}',
					'response' => array(
						'code'    => $response,
						'message' => get_status_header_desc( $response ),
					),
					'cookies'  => array(),
					'filename' => null,
				);
			}
		);

		// Log the delays before the tests bootstrap filter skips the waits.
		add_filter(
			'translation_stats_api_retry_delay',
			function ( $delay ) use ( $log ) {
				$log->delays[] = $delay;
				return $delay;
			},
			5
		);

		return $log;
	}


	/**
	 * Data provider.
	 *
	 * @var array
	 */
	public function provide_test_remote_get() {
		return array(
			'found'                    => array(
				'responses'         => array( 200 ),
				'expected_code'     => 200,
				'expected_requests' => 1,
				'expected_delays'   => array(),
			),
			'not found'                => array(
				'responses'         => array( 404 ),
				'expected_code'     => 404,
				'expected_requests' => 1,
				'expected_delays'   => array(),
			),
			'rate limited, then found' => array(
				'responses'         => array( 429, 200 ),
				'expected_code'     => 200,
				'expected_requests' => 2,
				'expected_delays'   => array( 1 ),
			),
			'unavailable, then found'  => array(
				'responses'         => array( 503, 503, 200 ),
				'expected_code'     => 200,
				'expected_requests' => 3,
				'expected_delays'   => array( 1, 2 ),
			),
			'unavailable'              => array(
				'responses'         => array( 503 ),
				'expected_code'     => 503,
				'expected_requests' => 3,
				'expected_delays'   => array( 1, 2 ),
			),
			'server error'             => array(
				'responses'         => array( 500, 200 ),
				'expected_code'     => 500,
				'expected_requests' => 1,
				'expected_delays'   => array(),
			),
		);
	}


	/**
	 * Test the translate.WordPress.org API requests are retried only if rate limited or unavailable, waiting 1 and 2 seconds.
	 *
	 * @dataProvider provide_test_remote_get
	 *
	 * @param array<int, int> $responses           The mocked API response codes, in order.
	 * @param int             $expected_code       The expected response code.
	 * @param int             $expected_requests   The expected requests.
	 * @param array<int, int> $expected_delays     The expected delays before the retries.
	 */
	public function test_remote_get( $responses, $expected_code, $expected_requests, $expected_delays ) {

		$log = $this->mock_api_responses( $responses );

		$response = Translations_API::remote_get( 'https://translate.wordpress.org/api/projects/wp-plugins/translation-stats/stable' );

		$this->assertSame( $expected_code, wp_remote_retrieve_response_code( $response ) );
		$this->assertSame( $expected_requests, $log->requests );
		$this->assertSame( $expected_delays, $log->delays );
	}


	/**
	 * Test the failed requests, as timeouts, aren't retried.
	 */
	public function test_remote_get_error() {

		$log = $this->mock_api_responses( array( new WP_Error( 'http_request_failed', 'Connection timed out.' ), 200 ) );

		$this->assertWPError( Translations_API::remote_get( 'https://translate.wordpress.org/api/projects/wp-plugins/translation-stats/stable' ) );
		$this->assertSame( 1, $log->requests );
	}


	/**
	 * Test the next requests aren't retried after the retries fail, until the next page load.
	 */
	public function test_remote_get_retries_once() {

		$log = $this->mock_api_responses( array( 503 ) );

		Translations_API::remote_get( 'https://translate.wordpress.org/api/projects/wp-plugins/translation-stats/dev' );

		$this->assertSame( Translations_API::API_MAX_ATTEMPTS, $log->requests );

		$response = Translations_API::remote_get( 'https://translate.wordpress.org/api/projects/wp-plugins/translation-stats/stable' );

		$this->assertSame( 503, wp_remote_retrieve_response_code( $response ) );
		$this->assertSame( Translations_API::API_MAX_ATTEMPTS + 1, $log->requests );
	}


	/**
	 * Test the retries follow the Retry-After header, without waiting longer than the maximum retry time: 3 seconds, but not 3 more.
	 */
	public function test_remote_get_retry_after() {

		$log = $this->mock_api_responses( array( 429 ), '3' );

		Translations_API::remote_get( 'https://translate.wordpress.org/api/projects/wp-plugins/translation-stats/stable' );

		$this->assertSame( 2, $log->requests );
		$this->assertSame( array( 3 ), $log->delays );
	}


	/**
	 * Test a long rate limit returns the response without retrying.
	 */
	public function test_remote_get_long_retry_after() {

		$log = $this->mock_api_responses( array( 429, 200 ), '120' );

		$response = Translations_API::remote_get( 'https://translate.wordpress.org/api/projects/wp-plugins/translation-stats/stable' );

		$this->assertSame( 429, wp_remote_retrieve_response_code( $response ) );
		$this->assertSame( 1, $log->requests );
		$this->assertSame( array(), $log->delays );
	}


	/**
	 * Test the delay before a retry: the Retry-After header in seconds or as an HTTP date, the last one if sent twice, or 1 and 2 seconds.
	 */
	public function test_api_retry_delay() {

		$response = function ( $retry_after ) {
			return array(
				'headers'  => '' === $retry_after ? array() : array( 'retry-after' => $retry_after ),
				'body'     => '',
				'response' => array(
					'code'    => 429,
					'message' => 'Too Many Requests',
				),
			);
		};

		$this->assertSame( 1, Translations_API::api_retry_delay( $response( '' ), 1 ) );
		$this->assertSame( 2, Translations_API::api_retry_delay( $response( '' ), 2 ) );
		$this->assertSame( 4, Translations_API::api_retry_delay( $response( '4' ), 1 ) );
		$this->assertSame( 0, Translations_API::api_retry_delay( $response( gmdate( 'D, d M Y H:i:s', time() - 60 ) . ' GMT' ), 1 ) );
		$this->assertEqualsWithDelta( 60, Translations_API::api_retry_delay( $response( gmdate( 'D, d M Y H:i:s', time() + 60 ) . ' GMT' ), 1 ), 2 );
		$this->assertSame( 4, Translations_API::api_retry_delay( $response( array( '9', '4' ) ), 1 ) );

		// Invalid values, as other date formats.
		$this->assertNull( Translations_API::api_retry_delay( $response( 'soon' ), 1 ) );
		$this->assertNull( Translations_API::api_retry_delay( $response( '1.5' ), 1 ) );
		$this->assertNull( Translations_API::api_retry_delay( $response( '-1' ), 1 ) );
		$this->assertNull( Translations_API::api_retry_delay( $response( 'tomorrow' ), 1 ) );
		$this->assertNull( Translations_API::api_retry_delay( $response( gmdate( 'Y-m-d H:i:s', time() + 60 ) ), 1 ) );
		$this->assertNull( Translations_API::api_retry_delay( new WP_Error( 'http_request_failed', 'Connection timed out.' ), 1 ) );
	}
}
