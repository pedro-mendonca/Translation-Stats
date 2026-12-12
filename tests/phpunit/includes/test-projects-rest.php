<?php
/**
 * Class Projects REST API Test.
 *
 * @package Translation_Stats
 */

/**
 * Projects REST API test case, for plugins, themes and WordPress core.
 */
class Test_Projects_REST extends Translation_Stats_TestCase {


	/**
	 * The plugin translation stats route.
	 *
	 * @var string
	 */
	const ROUTE = '/translation-stats/v1/plugins/translation-stats/stats';


	/**
	 * The theme translation stats route.
	 *
	 * @var string
	 */
	const THEME_ROUTE = '/translation-stats/v1/themes/twentytwentyfive/stats';


	/**
	 * The WordPress core translation stats route.
	 *
	 * @var string
	 */
	const CORE_ROUTE = '/translation-stats/v1/core/stats';


	/**
	 * Set up the REST server, the settings and the API mock for each test.
	 */
	public function set_up() {
		parent::set_up();

		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );

		$this->set_settings(
			array( 'translation_language' => 'pt_PT' ),
			array(
				'translation-stats' => array(
					'enabled' => 'true',
					'stable'  => 'true',
				),
			)
		);

		$this->mock_translate_api(
			200,
			array(
				'translation_sets' => array(
					array(
						'locale'             => 'pt',
						'slug'               => 'default',
						'percent_translated' => 95,
						'current_count'      => 95,
						'waiting_count'      => 0,
						'fuzzy_count'        => 0,
						'untranslated_count' => 5,
					),
				),
			)
		);
	}


	/**
	 * Reset the REST server after each test.
	 */
	public function tear_down() {
		global $wp_rest_server;
		$wp_rest_server = null;
		parent::tear_down();
	}


	/**
	 * Log in a user with a role, as super admin on multisite for administrators.
	 *
	 * @param string $role   User role.
	 */
	private function login( $role ) {

		$user_id = self::factory()->user->create( array( 'role' => $role ) );

		if ( is_multisite() && 'administrator' === $role ) {
			grant_super_admin( $user_id );
		}

		wp_set_current_user( $user_id );
	}


	/**
	 * Request the plugin translation stats.
	 *
	 * @param string $route   The route to request.
	 * @param array  $params  The request query parameters.
	 *
	 * @return WP_REST_Response  The response.
	 */
	private function request( $route = self::ROUTE, $params = array() ) {

		$request = new WP_REST_Request( 'GET', $route );
		$request->set_query_params( $params );

		return rest_do_request( $request );
	}


	/**
	 * Test the route is registered.
	 */
	public function test_register_route() {

		$this->assertArrayHasKey( '/translation-stats/v1/(?P<type>plugins|themes)/(?P<slug>[a-z0-9_-]+)/stats', rest_get_server()->get_routes() );
		$this->assertArrayHasKey( self::CORE_ROUTE, rest_get_server()->get_routes() );
	}


	/**
	 * Test the route is registered by the REST controller, and the plugins don't register it.
	 */
	public function test_register_route_controller() {

		$translation_stats = new Translation_Stats\Translation_Stats();

		$this->assertSame( 10, has_action( 'rest_api_init', array( $translation_stats, 'register_rest_routes' ) ) );
		$this->assertFalse( has_action( 'rest_api_init', array( new Translation_Stats\Plugins(), 'register_rest_routes' ) ) );
		$this->assertInstanceOf( WP_REST_Controller::class, new Translation_Stats\Projects_REST_Controller( new Translation_Stats\Plugins(), new Translation_Stats\Themes(), new Translation_Stats\Core() ) );

		// Compatible with the constructor before the WordPress core instance.
		$this->assertInstanceOf( WP_REST_Controller::class, new Translation_Stats\Projects_REST_Controller( new Translation_Stats\Plugins(), new Translation_Stats\Themes() ) );
	}


	/**
	 * Test the route schema describes the response.
	 */
	public function test_route_schema() {

		$response = rest_do_request( new WP_REST_Request( 'OPTIONS', self::ROUTE ) );

		$schema = $response->get_data()['schema'];

		$this->assertSame( 'translation-stats-project-stats', $schema['title'] );
		$this->assertSame( 'string', $schema['properties']['html']['type'] );
		$this->assertTrue( $schema['properties']['html']['readonly'] );

		// The schema is built once, and then reused.
		$controller = new Translation_Stats\Projects_REST_Controller( new Translation_Stats\Plugins(), new Translation_Stats\Themes(), new Translation_Stats\Core() );

		$this->assertSame( $controller->get_item_schema(), $controller->get_item_schema() );
	}


	/**
	 * Data provider.
	 *
	 * @var array
	 */
	public function provide_test_request_denied() {
		return array(
			'logged out'                  => array(
				'role'   => null,
				'status' => 401,
			),
			'user without plugins access' => array(
				'role'   => 'subscriber',
				'status' => 403,
			),
		);
	}


	/**
	 * Test the request is denied without permission, before requesting the API.
	 *
	 * @dataProvider provide_test_request_denied
	 *
	 * @param string|null $role     User role, or null if logged out.
	 * @param int         $status   Expected response status.
	 */
	public function test_request_denied( $role, $status ) {

		if ( null !== $role ) {
			$this->login( $role );
		}

		$response = $this->request();

		$this->assertSame( $status, $response->get_status() );
		$this->assertSame( array(), $this->requested_urls );
		$this->assertFalse( get_transient( TRANSLATION_STATS_TRANSIENTS_PLUGINS_PREFIX . 'translation-stats_stable_pt_PT' ) );
	}


	/**
	 * Data provider.
	 *
	 * @var array
	 */
	public function provide_test_request_invalid_route() {
		return array(
			'invalid slug' => array( '/translation-stats/v1/plugins/Translation%20Stats/stats' ),
			'invalid type' => array( '/translation-stats/v1/core/translation-stats/stats' ),
		);
	}


	/**
	 * Test the request with an invalid project type or slug doesn't match the route.
	 *
	 * @dataProvider provide_test_request_invalid_route
	 *
	 * @param string $route   The route to request.
	 */
	public function test_request_invalid_route( $route ) {

		$this->login( 'administrator' );

		$response = $this->request( $route );

		$this->assertSame( 404, $response->get_status() );
		$this->assertSame( array(), $this->requested_urls );
	}


	/**
	 * Test the plugin translation stats are returned with permission.
	 */
	public function test_request_allowed() {

		$this->login( 'administrator' );

		$response = $this->request();

		$this->assertSame( 200, $response->get_status() );
		$this->assertContains( 'https://translate.wordpress.org/api/projects/wp-plugins/translation-stats/stable', $this->requested_urls );
		$this->assertStringContainsString( 'translation-stats-content-stats', $response->get_data()['html'] );
		$this->assertStringContainsString( '95%', $response->get_data()['html'] );

		// No percent for the plugins, with subprojects.
		$this->assertNull( $response->get_data()['percent'] );
	}


	/**
	 * Test the request returns an error when translate.WordPress.org is unavailable, without caching it.
	 */
	public function test_request_api_unavailable() {

		$this->login( 'administrator' );

		$this->mock_translate_api( 429 );

		$response = $this->request();

		$this->assertSame( 503, $response->get_status() );
		$this->assertSame( 'translation_stats_api_unavailable', $response->get_data()['code'] );
		$this->assertFalse( get_transient( TRANSLATION_STATS_TRANSIENTS_PLUGINS_PREFIX . 'translation-stats_stable_pt_PT' ) );
	}


	/**
	 * Test the stats are cached, unless forcing the update.
	 */
	public function test_request_force_update() {

		$this->login( 'administrator' );

		// Count only the stats requests, not the core available translations requests.
		$count_stats_requests = function () {
			return count( preg_grep( '#^https://translate\.wordpress\.org/#', $this->requested_urls ) );
		};

		$this->request();

		$requests = $count_stats_requests();

		$this->assertGreaterThan( 0, $requests );

		// Cached stats.
		$this->request( self::ROUTE, array( 'force' => 'false' ) );

		$this->assertSame( $requests, $count_stats_requests() );

		// Forced update.
		$this->request( self::ROUTE, array( 'force' => 'true' ) );

		$this->assertSame( 2 * $requests, $count_stats_requests() );
	}


	/**
	 * Test the plugins page script uses the REST API, without the Ajax nonce.
	 */
	public function test_plugins_page_script() {

		$translation_stats = new Translation_Stats\Translation_Stats();
		$translation_stats->register_plugin_scripts( 'plugins.php' );

		$this->assertContains( 'wp-api-fetch', wp_scripts()->registered['translation-stats-plugins']->deps );
		$this->assertStringNotContainsString( 'nonce', (string) wp_scripts()->get_data( 'translation-stats-plugins', 'data' ) );
	}


	/**
	 * Data provider.
	 *
	 * @var array
	 */
	public function provide_test_theme_request_denied() {
		return array(
			'logged out'                 => array(
				'role'   => null,
				'status' => 401,
			),
			'user without themes access' => array(
				'role'   => 'editor',
				'status' => 403,
			),
		);
	}


	/**
	 * Test the theme request is denied without permission to switch themes, before requesting the API.
	 *
	 * @dataProvider provide_test_theme_request_denied
	 *
	 * @param string|null $role     User role, or null if logged out.
	 * @param int         $status   Expected response status.
	 */
	public function test_theme_request_denied( $role, $status ) {

		if ( null !== $role ) {
			$this->login( $role );
		}

		$response = $this->request( self::THEME_ROUTE );

		$this->assertSame( $status, $response->get_status() );
		$this->assertSame( array(), $this->requested_urls );
	}


	/**
	 * Test the theme translation stats are returned with permission, from the theme project.
	 */
	public function test_theme_request_allowed() {

		$this->login( 'administrator' );

		$response = $this->request( self::THEME_ROUTE );

		$this->assertSame( 200, $response->get_status() );
		$this->assertContains( 'https://translate.wordpress.org/api/projects/wp-themes/twentytwentyfive', $this->requested_urls );
		$this->assertStringContainsString( 'data-slug="twentytwentyfive"', $response->get_data()['html'] );
		$this->assertStringContainsString( '95%', $response->get_data()['html'] );

		// The percent translated, for the theme card.
		$this->assertSame( 95, $response->get_data()['percent'] );
	}


	/**
	 * Test the theme request returns an error when translate.WordPress.org is unavailable.
	 */
	public function test_theme_request_api_unavailable() {

		$this->login( 'administrator' );

		$this->mock_translate_api( 503 );

		$response = $this->request( self::THEME_ROUTE );

		$this->assertSame( 503, $response->get_status() );
		$this->assertSame( 'translation_stats_api_unavailable', $response->get_data()['code'] );
	}

	/**
	 * Get the requested translate.WordPress.org URLs, without the WordPress translations list of the locales.
	 *
	 * @return array<int, string>   The requested translate.WordPress.org URLs.
	 */
	private function translate_requests() {
		return array_values(
			array_filter(
				$this->requested_urls,
				function ( $url ) {
					return 0 === strpos( $url, 'https://translate.wordpress.org/' );
				}
			)
		);
	}


	/**
	 * Set the WordPress core version projects of translate.WordPress.org, cached and in the API, with the installed version.
	 * The API mock returns the version projects and the stats for all the requests.
	 *
	 * @param array<string, string> $cached   The cached version projects, by slug. Defaults to the installed version.
	 *
	 * @return string   The installed version branch ( e.g. '7.1.x' ).
	 */
	private function set_core_versions( $cached = null ) {

		$branch = Translation_Stats\Core_Project::version_branch( get_bloginfo( 'version' ) );

		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', $cached ?? array( $branch => $branch ) );

		$this->mock_translate_api(
			200,
			array(
				'sub_projects'     => array(
					array(
						'slug' => 'dev',
						'name' => '99.0.x - Development',
					),
					array(
						'slug' => $branch,
						'name' => $branch,
					),
				),
				'translation_sets' => array(
					array(
						'locale'             => 'pt',
						'slug'               => 'default',
						'percent_translated' => 95,
						'current_count'      => 95,
						'waiting_count'      => 0,
						'fuzzy_count'        => 0,
						'untranslated_count' => 5,
					),
				),
			)
		);

		return $branch;
	}


	/**
	 * Data provider.
	 *
	 * @var array
	 */
	public function provide_test_core_request_denied() {
		return array(
			'logged out' => array(
				'role'   => '',
				'status' => 401,
			),
			'editor'     => array(
				'role'   => 'editor',
				'status' => 403,
			),
		);
	}


	/**
	 * Test the WordPress core translation stats require a user who can access the Updates screen.
	 *
	 * @dataProvider provide_test_core_request_denied
	 *
	 * @param string $role     User role, or empty for logged out.
	 * @param int    $status   The expected response status.
	 */
	public function test_core_request_denied( $role, $status ) {

		if ( '' !== $role ) {
			$this->login( $role );
		}

		$response = $this->request( self::CORE_ROUTE );

		$this->assertSame( $status, $response->get_status() );
		$this->assertSame( array(), $this->requested_urls );
	}


	/**
	 * Test the WordPress core translation stats are returned with permission, for each subproject of the installed version.
	 */
	public function test_core_request_allowed() {

		$this->login( 'administrator' );

		$branch = $this->set_core_versions();

		$response = $this->request( self::CORE_ROUTE );

		$this->assertSame( 200, $response->get_status() );
		// The version projects are refreshed with the new stats.
		$this->assertSame(
			array(
				'https://translate.wordpress.org/api/projects/wp/',
				'https://translate.wordpress.org/api/projects/wp/' . $branch,
				'https://translate.wordpress.org/api/projects/wp/' . $branch . '/admin',
				'https://translate.wordpress.org/api/projects/wp/' . $branch . '/admin/network',
				'https://translate.wordpress.org/api/projects/wp/' . $branch . '/cc',
			),
			$this->translate_requests()
		);
		$this->assertStringContainsString( 'data-slug="' . $branch . '"', $response->get_data()['html'] );
		$this->assertSame( 4, substr_count( $response->get_data()['html'], '<span class="subproject-bar__percentage">95%</span>' ) );
		$this->assertStringContainsString( 'Continents &amp; Cities', $response->get_data()['html'] );
		$this->assertNull( $response->get_data()['percent'] );

		// The cached stats, without refreshing the version projects.
		$this->requested_urls = array();

		$this->assertSame( 200, $this->request( self::CORE_ROUTE )->get_status() );
		$this->assertSame( array(), $this->translate_requests() );

		// Forcing the update refreshes the version projects.
		$this->assertSame( 200, $this->request( self::CORE_ROUTE, array( 'force' => true ) )->get_status() );
		$this->assertSame( 'https://translate.wordpress.org/api/projects/wp/', $this->translate_requests()[0] );
		$this->assertCount( 5, $this->translate_requests() );
	}


	/**
	 * Test the cached version projects are refreshed when the installed version moved, as after a WordPress release.
	 */
	public function test_core_request_versions_refreshed() {

		$this->login( 'administrator' );

		// Cached before the release: the installed version is still Development.
		$branch = Translation_Stats\Core_Project::version_branch( get_bloginfo( 'version' ) );
		$this->set_core_versions( array( 'dev' => $branch . ' - Development' ) );

		$response = $this->request( self::CORE_ROUTE );

		// After the release: the installed version has its branch, and Development is the next version.
		$this->assertSame( 200, $response->get_status() );
		$this->assertStringContainsString( 'data-slug="' . $branch . '"', $response->get_data()['html'] );
		$this->assertNotContains( 'https://translate.wordpress.org/api/projects/wp/dev', $this->translate_requests() );
		$this->assertSame( $branch, get_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions' )[ $branch ] );
	}


	/**
	 * Test the WordPress core request returns an error when translate.WordPress.org is unavailable, for the stats or the version projects.
	 */
	public function test_core_request_api_unavailable() {

		$this->login( 'administrator' );

		$this->set_core_versions();
		$this->mock_translate_api( 503 );

		$response = $this->request( self::CORE_ROUTE );

		$this->assertSame( 503, $response->get_status() );
		$this->assertSame( 'translation_stats_api_unavailable', $response->get_data()['code'] );

		// Without the cached version projects.
		delete_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions' );

		$response = $this->request( self::CORE_ROUTE );

		$this->assertSame( 503, $response->get_status() );
		$this->assertSame( 'translation_stats_api_unavailable', $response->get_data()['code'] );
		$this->assertContains( 'https://translate.wordpress.org/api/projects/wp/', $this->translate_requests() );

		// The version projects available, and the stats unavailable, after the API mock.
		$branch = $this->set_core_versions();

		add_filter(
			'pre_http_request',
			function ( $preempt, $args, $url ) {
				if ( 'https://translate.wordpress.org/api/projects/wp/' === $url ) {
					return $preempt;
				}
				return array(
					'headers'  => array(),
					'body'     => '',
					'response' => array(
						'code'    => 503,
						'message' => 'Service Unavailable',
					),
					'cookies'  => array(),
					'filename' => null,
				);
			},
			20,
			3
		);

		$response = $this->request( self::CORE_ROUTE );

		$this->assertSame( 503, $response->get_status() );
		$this->assertSame( 'translation_stats_api_unavailable', $response->get_data()['code'] );
		$this->assertFalse( get_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . $branch . '_pt_PT' ) );
	}


	/**
	 * Test the WordPress core request returns an error when the installed version isn't on translate.WordPress.org.
	 */
	public function test_core_request_not_found() {

		$this->login( 'administrator' );

		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', array( '5.0.x' => '5.0.x' ) );

		$response = $this->request( self::CORE_ROUTE );

		// Not found after refreshing the version projects, without the stats requests.
		$this->assertSame( 404, $response->get_status() );
		$this->assertSame( 'translation_stats_core_not_found', $response->get_data()['code'] );
		$this->assertSame( array( 'https://translate.wordpress.org/api/projects/wp/' ), $this->translate_requests() );
	}
}
