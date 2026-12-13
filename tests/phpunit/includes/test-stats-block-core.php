<?php
/**
 * Class Test_Stats_Block_Core
 *
 * @package Translation_Stats
 */

use Translation_Stats\Core_Project;
use Translation_Stats\Stats_Block;
use Translation_Stats\Stats_Block_Attributes;
use Translation_Stats\Stats_Block_Cache;
use Translation_Stats\Stats_Block_Core;

/**
 * Test the Translation Stats block with the WordPress core project of the installed version.
 */
class Test_Stats_Block_Core extends Translation_Stats_TestCase {


	/**
	 * The block attributes of the WordPress core project in pt_PT.
	 *
	 * @var array<string, string>
	 */
	const ATTRIBUTES = array(
		'type'     => 'wp',
		'slug'     => 'installed',
		'language' => 'pt_PT',
	);


	/**
	 * The installed version branch ( e.g. '7.2.x' ).
	 *
	 * @var string
	 */
	private $branch;


	/**
	 * Set the installed version branch for each test.
	 */
	public function set_up() {
		parent::set_up();
		$this->branch = (string) Core_Project::version_branch( (string) get_bloginfo( 'version' ) );
	}


	/**
	 * Remove the scheduled stats loading after each test.
	 */
	public function tear_down() {
		wp_unschedule_hook( Stats_Block_Cache::REFRESH_HOOK );
		parent::tear_down();
	}


	/**
	 * Mock the translate.WordPress.org API, with the same body for all the requests: the version projects, with the installed version as Development, and the stats.
	 *
	 * @param int $percent   Percent translated.
	 */
	private function mock_core_api( $percent = 95 ) {
		$this->mock_translate_api(
			200,
			array(
				'sub_projects'     => array(
					array(
						'slug' => 'dev',
						'name' => $this->branch . ' - Development',
					),
					array(
						'slug' => '5.0.x',
						'name' => '5.0.x',
					),
				),
				'translation_sets' => array(
					array(
						'locale'             => 'pt',
						'slug'               => 'default',
						'percent_translated' => $percent,
						'current_count'      => $percent,
						'waiting_count'      => 0,
						'fuzzy_count'        => 0,
						'untranslated_count' => 100 - $percent,
					),
				),
			)
		);
	}


	/**
	 * Get the requests to translate.wordpress.org, without the request of the available translations on api.wordpress.org.
	 *
	 * @return array<int, string>   Requested URLs.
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
	 * Test the block WordPress core project: the installed version, from the cached version projects, without requests.
	 */
	public function test_project() {

		$this->mock_core_api();

		// Without the cached version projects, the installed version project without slug, with the installed version name, until loaded.
		$project = Stats_Block_Attributes::project( self::ATTRIBUTES );
		$this->assertInstanceOf( Core_Project::class, $project );
		$this->assertTrue( $project->is_installed() );
		$this->assertSame( '', $project->get_slug() );
		$this->assertSame( 'WordPress ' . get_bloginfo( 'version' ), $project->get_name() );

		// Not a version project slug, the latest version project.
		$this->assertSame( 'dev', Stats_Block_Attributes::project( array_merge( self::ATTRIBUTES, array( 'slug' => 'akismet' ) ) )->get_slug() );
		$this->assertSame( 'dev', Stats_Block_Attributes::project( array_merge( self::ATTRIBUTES, array( 'slug' => '7.1.x/../x' ) ) )->get_slug() );

		// A version project, without the cached version projects, named with its slug.
		$fixed = Stats_Block_Attributes::project( array_merge( self::ATTRIBUTES, array( 'slug' => '7.1.x' ) ) );
		$this->assertFalse( $fixed->is_installed() );
		$this->assertSame( '7.1.x', $fixed->get_slug() );
		$this->assertSame( '7.1.x', $fixed->get_name() );

		// With the cached version projects, the installed version project.
		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', array( 'dev' => $this->branch . ' - Development' ) );
		$project = Stats_Block_Attributes::project( self::ATTRIBUTES );
		$this->assertSame( 'dev', $project->get_slug() );
		$this->assertSame( $this->branch . ' - Development', $project->get_name() );
		$this->assertTrue( $project->is_installed() );

		// The Development version project, as a fixed version, named from the cached version projects.
		$fixed = Stats_Block_Attributes::project( array_merge( self::ATTRIBUTES, array( 'slug' => 'dev' ) ) );
		$this->assertFalse( $fixed->is_installed() );
		$this->assertSame( $this->branch . ' - Development', $fixed->get_name() );

		// Not found in the cached version projects, as after a WordPress release, until refreshed.
		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', array( '5.0.x' => '5.0.x' ) );
		$this->assertSame( '', Stats_Block_Attributes::project( self::ATTRIBUTES )->get_slug() );

		// Not found on translate.wordpress.org, but the fixed version projects.
		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'not_found', get_bloginfo( 'version' ) );
		$this->assertNull( Stats_Block_Attributes::project( self::ATTRIBUTES ) );
		$this->assertSame( '5.0.x', Stats_Block_Attributes::project( array_merge( self::ATTRIBUTES, array( 'slug' => '5.0.x' ) ) )->get_slug() );

		// Not found for other version.
		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'not_found', '5.0' );
		$this->assertInstanceOf( Core_Project::class, Stats_Block_Attributes::project( self::ATTRIBUTES ) );

		$this->assertSame( array(), $this->translate_requests() );
	}


	/**
	 * Test the block WordPress core project name, URL and subprojects.
	 */
	public function test_project_attributes() {

		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', array( 'dev' => $this->branch . ' - Development' ) );

		$project = Stats_Block_Attributes::project( self::ATTRIBUTES );
		$locale  = Stats_Block_Attributes::locale( self::ATTRIBUTES );

		$this->assertSame( 'WordPress ' . get_bloginfo( 'version' ), Stats_Block_Attributes::project_name( $project, self::ATTRIBUTES ) );
		$this->assertSame( 'My site', Stats_Block_Attributes::project_name( $project, array_merge( self::ATTRIBUTES, array( 'name' => ' My site ' ) ) ) );
		$this->assertSame( 'https://translate.wordpress.org/locale/pt/default/wp/dev', Stats_Block_Attributes::locale_project_url( $project, $locale ) );
		$this->assertSame( 'installed', Stats_Block_Core::block_slug( $project ) );

		// A fixed version project.
		$fixed = Stats_Block_Attributes::project( array_merge( self::ATTRIBUTES, array( 'slug' => 'dev' ) ) );
		$this->assertSame( 'WordPress ' . $this->branch . ' - Development', Stats_Block_Attributes::project_name( $fixed, self::ATTRIBUTES ) );
		$this->assertSame( 'dev', Stats_Block_Core::block_slug( $fixed ) );

		// The installed version project not loaded yet: the WordPress projects of the language.
		delete_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions' );
		$this->assertSame( 'https://translate.wordpress.org/locale/pt/default/wp/', Stats_Block_Attributes::locale_project_url( Stats_Block_Attributes::project( self::ATTRIBUTES ), $locale ) );

		// All the subprojects, without any selected, as the plugins default subprojects.
		$this->assertSame( array( '', 'admin', 'admin/network', 'cc' ), wp_list_pluck( Stats_Block_Attributes::subprojects( $project, self::ATTRIBUTES ), 'slug' ) );
		$this->assertCount( 4, Stats_Block_Attributes::subprojects( $project, array_merge( self::ATTRIBUTES, array( 'subprojects' => array( 'stable' ) ) ) ) );

		// The selected subprojects.
		$this->assertSame( array( '', 'cc' ), wp_list_pluck( Stats_Block_Attributes::subprojects( $project, array_merge( self::ATTRIBUTES, array( 'subprojects' => array( 'cc', '' ) ) ) ), 'slug' ) );
	}


	/**
	 * Test the block without the cached stats: the placeholder, and the version projects and stats loaded in the background.
	 */
	public function test_render_loads_in_background() {

		$this->mock_core_api();

		$html = Stats_Block::render( self::ATTRIBUTES );

		$this->assertStringContainsString( 'translation-stats-placeholder', $html );
		$this->assertStringContainsString( '<strong>WordPress ' . get_bloginfo( 'version' ) . '</strong>', $html );
		$this->assertStringContainsString( '<div class="content__subproject admin-network">', $html );
		$this->assertSame( array(), $this->translate_requests() );

		// The REST API URL of the cached stats.
		$this->assertSame( 1, preg_match( '/data-tstats-refresh="([^"]+)"/', $html, $matches ) );
		parse_str( (string) wp_parse_url( html_entity_decode( $matches[1] ), PHP_URL_QUERY ), $query );
		$this->assertSame( 'wp', $query['type'] );
		$this->assertSame( 'installed', $query['slug'] );
		$this->assertSame( ',admin,admin/network,cc', $query['subprojects'] );
		$this->assertStringContainsString( 'data-slug=""', $html );
		$this->assertStringContainsString( 'href="https://translate.wordpress.org/locale/pt/default/wp/"', $html );

		$args = array( 'wp', 'installed', 'pt_PT' );
		$this->assertIsInt( wp_next_scheduled( Stats_Block_Cache::REFRESH_HOOK, $args ) );

		// Loaded in the background: the version projects, and the installed version stats.
		( new Stats_Block_Cache() )->refresh( ...$args );

		$this->assertSame(
			array(
				'https://translate.wordpress.org/api/projects/wp/',
				'https://translate.wordpress.org/api/projects/wp/dev',
				'https://translate.wordpress.org/api/projects/wp/dev/admin',
				'https://translate.wordpress.org/api/projects/wp/dev/admin/network',
				'https://translate.wordpress.org/api/projects/wp/dev/cc',
			),
			$this->translate_requests()
		);

		// The cached stats of the REST API, with the project slug to set the bars width.
		$this->requested_urls = array();

		$request = new WP_REST_Request( 'GET', '/translation-stats/v1/block-stats' );
		$request->set_query_params( $query );
		$data = rest_get_server()->dispatch( $request )->get_data();

		$this->assertSame( 'cached', $data['status'] );
		$this->assertSame( 'dev', $data['slug'] );
		$this->assertStringContainsString( '[data-slug="dev"] div.subproject.admin-network', $data['html'] );

		// The cached stats, with the same block ID, without requests.
		$html = Stats_Block::render( self::ATTRIBUTES );

		$this->assertStringContainsString( 'data-tstats-block="' . $query['id'] . '"', $html );

		$this->assertStringNotContainsString( 'translation-stats-placeholder', $html );
		$this->assertStringContainsString( 'data-slug="dev"', $html );
		$this->assertSame( 4, substr_count( $html, '<span class="subproject-bar__percentage">95%</span>' ) );
		$this->assertStringContainsString( 'https://translate.wordpress.org/locale/pt/default/wp/dev', $html );
		$this->assertStringContainsString( '<span class="subproject-bar__name">' . $this->branch . ' - Development</span>', $html );
		$this->assertSame( array(), $this->translate_requests() );
	}


	/**
	 * Test the background loading refreshes the cached version projects after a WordPress release, with the stats expired.
	 */
	public function test_refresh_after_release() {

		$this->mock_translate_api(
			200,
			array(
				'sub_projects'     => array(
					array(
						'slug' => 'dev',
						'name' => '99.0.x - Development',
					),
					array(
						'slug' => $this->branch,
						'name' => $this->branch,
					),
				),
				'translation_sets' => array(),
			)
		);

		// Cached before the release: the installed version is still Development.
		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', array( 'dev' => $this->branch . ' - Development' ) );

		( new Stats_Block_Cache() )->refresh( 'wp', 'installed', 'pt_PT' );

		$this->assertSame( 'https://translate.wordpress.org/api/projects/wp/', $this->translate_requests()[0] );
		$this->assertContains( 'https://translate.wordpress.org/api/projects/wp/' . $this->branch . '/admin', $this->translate_requests() );
		$this->assertNotContains( 'https://translate.wordpress.org/api/projects/wp/dev/admin', $this->translate_requests() );
		$this->assertSame( $this->branch, Stats_Block_Attributes::project( self::ATTRIBUTES )->get_slug() );
	}


	/**
	 * Test the installed version not found on translate.wordpress.org: the block isn't rendered, until the cache expires.
	 */
	public function test_render_not_found() {

		$this->mock_translate_api( 200, array( 'sub_projects' => array() ) );

		( new Stats_Block_Cache() )->refresh( 'wp', 'installed', 'pt_PT' );

		$this->assertSame( array( 'https://translate.wordpress.org/api/projects/wp/' ), $this->translate_requests() );
		$this->assertTrue( Core_Project::not_found() );
		$this->assertSame( '', Stats_Block::render( self::ATTRIBUTES ) );
		$this->assertFalse( wp_next_scheduled( Stats_Block_Cache::REFRESH_HOOK, array( 'wp', 'installed', 'pt_PT' ) ) );

		// translate.wordpress.org unavailable, without the version projects.
		delete_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'not_found' );
		$this->mock_translate_api( 503 );

		( new Stats_Block_Cache() )->refresh( 'wp', 'installed', 'pt_PT' );

		$this->assertFalse( Core_Project::not_found() );
		$this->assertFalse( get_transient( Stats_Block_Cache::LOADING_TRANSIENT ) );
	}


	/**
	 * Test the REST API routes with the WordPress core project: the cached stats, and the update in the block editor.
	 */
	public function test_rest() {

		$this->mock_core_api( 10 );

		$params = array(
			'type'        => 'wp',
			'slug'        => 'installed',
			'language'    => 'pt_PT',
			'subprojects' => ',admin,admin/network,cc',
		);

		// Not cached.
		$request = new WP_REST_Request( 'GET', '/translation-stats/v1/block-stats' );
		$request->set_query_params( array_merge( $params, array( 'id' => 'translation-stats-block-7' ) ) );
		$this->assertSame( 'queued', rest_get_server()->dispatch( $request )->get_data()['status'] );
		$this->assertSame( array(), $this->translate_requests() );

		// Updated in the block editor, with the version projects refreshed.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );

		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', array( 'dev' => $this->branch . ' - Development' ) );

		$this->mock_core_api( 95 );

		$update = new WP_REST_Request( 'POST', '/translation-stats/v1/block-stats' );
		$update->set_body_params( $params );
		$response = rest_get_server()->dispatch( $update );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( array( 'status' => 'updated' ), $response->get_data() );
		$this->assertSame( 'https://translate.wordpress.org/api/projects/wp/', $this->translate_requests()[0] );
		$this->assertCount( 5, $this->translate_requests() );

		// The cached stats.
		$data = rest_get_server()->dispatch( $request )->get_data();
		$this->assertSame( 'cached', $data['status'] );
		$this->assertSame( 4, substr_count( $data['html'], '95%</span>' ) );

		// Not found.
		$this->mock_translate_api( 200, array( 'sub_projects' => array() ) );
		$response = rest_get_server()->dispatch( $update );
		$this->assertSame( 404, $response->get_status() );
		$this->assertSame( 'translation_stats_block_not_found', $response->get_data()['code'] );

		// translate.wordpress.org unavailable.
		delete_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'not_found' );
		$this->mock_translate_api( 503 );
		$response = rest_get_server()->dispatch( $update );
		$this->assertSame( 503, $response->get_status() );
		$this->assertSame( 'translation_stats_api_unavailable', $response->get_data()['code'] );
	}


	/**
	 * Test the block editor data, with the installed WordPress version name and subprojects.
	 */
	public function test_editor_data() {

		$core = Stats_Block::editor_data()['core'];

		$this->assertSame( 'WordPress ' . get_bloginfo( 'version' ), $core['name'] );
		$this->assertSame( array( '', 'admin', 'admin/network', 'cc' ), wp_list_pluck( $core['subprojects'], 'slug' ) );
		$this->assertSame( 'WordPress ' . get_bloginfo( 'version' ), $core['subprojects'][0]['name'] );
	}


	/**
	 * Test the block with a fixed WordPress version project: loaded in the background with the version projects, for its name, and not refreshed after a WordPress release.
	 * A version branch older than the installed one, never the version branch in development.
	 */
	public function test_fixed_version() {

		$this->mock_core_api( 70 );

		$attributes = array_merge( self::ATTRIBUTES, array( 'slug' => '5.0.x' ) );

		$html = Stats_Block::render( $attributes );

		$this->assertStringContainsString( 'translation-stats-placeholder', $html );
		$this->assertStringContainsString( '<strong>WordPress 5.0.x</strong>', $html );
		$this->assertStringContainsString( 'href="https://translate.wordpress.org/locale/pt/default/wp/5.0.x"', $html );

		$args = array( 'wp', '5.0.x', 'pt_PT' );
		$this->assertIsInt( wp_next_scheduled( Stats_Block_Cache::REFRESH_HOOK, $args ) );

		( new Stats_Block_Cache() )->refresh( ...$args );

		$this->assertSame(
			array(
				'https://translate.wordpress.org/api/projects/wp/',
				'https://translate.wordpress.org/api/projects/wp/5.0.x',
				'https://translate.wordpress.org/api/projects/wp/5.0.x/admin',
				'https://translate.wordpress.org/api/projects/wp/5.0.x/admin/network',
				'https://translate.wordpress.org/api/projects/wp/5.0.x/cc',
			),
			$this->translate_requests()
		);

		$html = Stats_Block::render( array_merge( $attributes, array( 'subprojects' => array( 'admin' ) ) ) );

		$this->assertStringContainsString( 'data-slug="5.0.x"', $html );
		$this->assertSame( array( '70%' ), $this->percentages( $html ) );

		// Updated in the block editor, with the version projects refreshed.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );
		$this->mock_core_api( 80 );

		$update = new WP_REST_Request( 'POST', '/translation-stats/v1/block-stats' );
		$update->set_body_params(
			array(
				'type'        => 'wp',
				'slug'        => '5.0.x',
				'language'    => 'pt_PT',
				'subprojects' => 'admin',
			)
		);

		$this->assertSame( 200, rest_get_server()->dispatch( $update )->get_status() );
		$this->assertSame(
			array(
				'https://translate.wordpress.org/api/projects/wp/',
				'https://translate.wordpress.org/api/projects/wp/5.0.x/admin',
			),
			$this->translate_requests()
		);
	}


	/**
	 * Get the percentages of the stats bars.
	 *
	 * @param string $html   Block HTML.
	 *
	 * @return array<int, string>   Percentages.
	 */
	private function percentages( $html ) {
		preg_match_all( '#<span class="subproject-bar__percentage">([^<]+)</span>#', $html, $matches );
		return $matches[1];
	}


	/**
	 * Test the block loads the installed version project and its stats right away, if filtered.
	 */
	public function test_render_loads_right_away_if_filtered() {

		$this->mock_core_api();

		add_filter( 'translation_stats_block_load_stats', '__return_true' );

		$html = Stats_Block::render( self::ATTRIBUTES );

		$this->assertStringNotContainsString( 'translation-stats-placeholder', $html );
		$this->assertStringContainsString( 'data-slug="dev"', $html );
		$this->assertSame( array( '95%', '95%', '95%', '95%' ), $this->percentages( $html ) );
		$this->assertSame( 'https://translate.wordpress.org/api/projects/wp/', $this->translate_requests()[0] );
		$this->assertFalse( wp_next_scheduled( Stats_Block_Cache::REFRESH_HOOK, array( 'wp', 'installed', 'pt_PT' ) ) );

		// Not found on translate.wordpress.org.
		delete_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions' );
		$this->mock_translate_api( 200, array( 'sub_projects' => array() ) );

		$this->assertSame( '', Stats_Block::render( self::ATTRIBUTES ) );

		remove_all_filters( 'translation_stats_block_load_stats' );
	}


	/**
	 * Test the REST API route of the WordPress core version projects, for the users who can edit posts.
	 */
	public function test_rest_core_versions() {

		$this->mock_core_api();

		$request = new WP_REST_Request( 'GET', '/translation-stats/v1/block-core-versions' );

		$this->assertSame( 401, rest_get_server()->dispatch( $request )->get_status() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );

		$response = rest_get_server()->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame(
			array(
				array(
					'value' => 'dev',
					'label' => $this->branch . ' - Development',
				),
				array(
					'value' => '5.0.x',
					'label' => '5.0.x',
				),
			),
			$response->get_data()
		);

		// The cached version projects, in the editor data.
		$this->assertSame( $response->get_data(), Stats_Block::editor_data()['core']['versions'] );

		// translate.wordpress.org unavailable.
		delete_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions' );
		$this->mock_translate_api( 503 );

		$this->assertSame( 503, rest_get_server()->dispatch( $request )->get_status() );
	}


	/**
	 * Test the block WordPress version project slugs: 'dev' or a version branch, 'installed' for the installed version, else the latest version project.
	 */
	public function test_version_slugs() {

		foreach ( array( 'dev', '7.1.x', '10.0.x', '5.0.x' ) as $slug ) {
			$this->assertSame( $slug, Stats_Block_Attributes::project( array_merge( self::ATTRIBUTES, array( 'slug' => $slug ) ) )->get_slug(), $slug );
		}

		foreach ( array( '', 'akismet', '7.1', '7.x', 'dev/admin', '7.1.x/admin', ' 7.1.x', "7.1.x\n", 'Installed' ) as $slug ) {
			$project = Stats_Block_Attributes::project( array_merge( self::ATTRIBUTES, array( 'slug' => $slug ) ) );
			$this->assertSame( 'dev', $project->get_slug(), $slug );
			$this->assertFalse( $project->is_installed(), $slug );
		}

		$this->assertTrue( Stats_Block_Attributes::project( self::ATTRIBUTES )->is_installed() );
	}


	/**
	 * Test the block defaults to the latest WordPress version project, 'dev', loaded in the background with the version projects, for its name.
	 */
	public function test_latest_version_default() {

		$this->mock_core_api();

		$attributes = array(
			'type'     => 'wp',
			'language' => 'pt_PT',
		);

		// Until the version projects load.
		$html = Stats_Block::render( $attributes );

		$this->assertStringContainsString( '<strong>WordPress Development</strong>', $html );
		$this->assertStringContainsString( 'data-slug="dev"', $html );
		$this->assertStringContainsString( 'href="https://translate.wordpress.org/locale/pt/default/wp/dev"', $html );

		$args = array( 'wp', 'dev', 'pt_PT' );
		$this->assertIsInt( wp_next_scheduled( Stats_Block_Cache::REFRESH_HOOK, $args ) );

		( new Stats_Block_Cache() )->refresh( ...$args );

		$this->assertSame(
			array(
				'https://translate.wordpress.org/api/projects/wp/',
				'https://translate.wordpress.org/api/projects/wp/dev',
				'https://translate.wordpress.org/api/projects/wp/dev/admin',
				'https://translate.wordpress.org/api/projects/wp/dev/admin/network',
				'https://translate.wordpress.org/api/projects/wp/dev/cc',
			),
			$this->translate_requests()
		);

		// The stats, with the version project name, without requests.
		$this->requested_urls = array();

		$html = Stats_Block::render( $attributes );

		$this->assertStringContainsString( '<strong>WordPress ' . $this->branch . ' - Development</strong>', $html );
		$this->assertSame( array( '95%', '95%', '95%', '95%' ), $this->percentages( $html ) );
		$this->assertSame( array(), $this->translate_requests() );

		// The installed version, the same version project, but with other stats loading.
		$this->assertStringContainsString( 'translation-stats-content-stats', Stats_Block::render( self::ATTRIBUTES ) );
	}


	/**
	 * Test the block pins the version branch in development: the Development project until its version project is created, after the release of the next version.
	 */
	public function test_pinned_version_in_development() {

		$prefix = TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX;

		// In development.
		set_transient(
			$prefix . 'versions',
			array(
				'dev'   => '7.2.x - Development',
				'7.1.x' => '7.1.x',
			)
		);

		$project = Stats_Block_Core::project( '7.2.x' );

		$this->assertSame( 'dev', $project->get_slug() );
		$this->assertSame( '7.2.x - Development', $project->get_name() );
		$this->assertFalse( $project->is_installed() );
		$this->assertSame( 'dev', Stats_Block_Core::block_slug( $project ) );

		// Not the version branch in development.
		$this->assertSame( '7.3.x', Stats_Block_Core::project( '7.3.x' )->get_slug() );

		// After the release of the next version, the version project, while the latest version moves on.
		set_transient(
			$prefix . 'versions',
			array(
				'dev'   => '7.3.x - Development',
				'7.2.x' => '7.2.x',
				'7.1.x' => '7.1.x',
			)
		);

		$this->assertSame( '7.2.x', Stats_Block_Core::project( '7.2.x' )->get_slug() );
		$this->assertSame( 'dev', Stats_Block_Core::project( '' )->get_slug() );
		$this->assertSame( '7.3.x - Development', Stats_Block_Core::project( '' )->get_name() );
	}


	/**
	 * Test the block pinned to the version branch in development loads the Development project stats, without the version projects cached,
	 * and not the version branch project, created after the release of the next version.
	 */
	public function test_pinned_version_loaded_without_cached_versions() {

		$this->mock_core_api();

		$attributes = array_merge( self::ATTRIBUTES, array( 'slug' => $this->branch ) );

		Stats_Block::render( $attributes );

		$args = array( 'wp', $this->branch, 'pt_PT' );
		$this->assertIsInt( wp_next_scheduled( Stats_Block_Cache::REFRESH_HOOK, $args ) );

		( new Stats_Block_Cache() )->refresh( ...$args );

		$this->assertSame(
			array(
				'https://translate.wordpress.org/api/projects/wp/',
				'https://translate.wordpress.org/api/projects/wp/dev',
				'https://translate.wordpress.org/api/projects/wp/dev/admin',
				'https://translate.wordpress.org/api/projects/wp/dev/admin/network',
				'https://translate.wordpress.org/api/projects/wp/dev/cc',
			),
			$this->translate_requests()
		);

		$html = Stats_Block::render( $attributes );

		$this->assertStringContainsString( '<strong>WordPress ' . $this->branch . ' - Development</strong>', $html );
		$this->assertStringContainsString( 'data-slug="dev"', $html );
		$this->assertSame( array( '95%', '95%', '95%', '95%' ), $this->percentages( $html ) );

		// Loaded right away, if filtered.
		delete_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions' );
		add_filter( 'translation_stats_block_load_stats', '__return_true' );

		$this->assertStringContainsString( 'data-slug="dev"', Stats_Block::render( $attributes ) );

		remove_all_filters( 'translation_stats_block_load_stats' );
	}


	/**
	 * Test the block WordPress core project without translate.wordpress.org: not loaded, and not updated in the block editor.
	 */
	public function test_loaded_project_unavailable() {

		$this->mock_translate_api( 503 );

		$locale = Stats_Block_Attributes::locale( self::ATTRIBUTES );

		$this->assertWPError( Stats_Block_Core::loaded_project( '', $locale, false ) );
		$this->assertWPError( Stats_Block_Core::loaded_project( '7.1.x', $locale, true ) );
		// Without the stats loading.
		$this->requested_urls = array();

		( new Stats_Block_Cache() )->refresh( 'wp', '7.1.x', 'pt_PT' );

		$this->assertSame( array( 'https://translate.wordpress.org/api/projects/wp/' ), $this->translate_requests() );
	}
}
