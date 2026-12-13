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

		// Without the cached version projects, the version branch with the installed version name, until loaded.
		$project = Stats_Block_Attributes::project( self::ATTRIBUTES );
		$this->assertInstanceOf( Core_Project::class, $project );
		$this->assertSame( $this->branch, $project->get_slug() );
		$this->assertSame( 'WordPress ' . get_bloginfo( 'version' ), $project->get_name() );

		// The slug is ignored.
		$this->assertSame( $this->branch, Stats_Block_Attributes::project( array_merge( self::ATTRIBUTES, array( 'slug' => 'akismet' ) ) )->get_slug() );

		// With the cached version projects, the installed version project.
		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', array( 'dev' => $this->branch . ' - Development' ) );
		$project = Stats_Block_Attributes::project( self::ATTRIBUTES );
		$this->assertSame( 'dev', $project->get_slug() );
		$this->assertSame( $this->branch . ' - Development', $project->get_name() );

		// Not found in the cached version projects, as after a WordPress release, until refreshed.
		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', array( '5.0.x' => '5.0.x' ) );
		$this->assertSame( $this->branch, Stats_Block_Attributes::project( self::ATTRIBUTES )->get_slug() );

		// Not found on translate.wordpress.org.
		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'not_found', get_bloginfo( 'version' ) );
		$this->assertNull( Stats_Block_Attributes::project( self::ATTRIBUTES ) );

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
		$this->assertSame( ',admin,admin/network,cc', $query['subprojects'] );

		$args = array( 'wp', $this->branch, 'pt_PT' );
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

		// The cached stats, without requests.
		$this->requested_urls = array();

		$html = Stats_Block::render( self::ATTRIBUTES );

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

		( new Stats_Block_Cache() )->refresh( 'wp', 'dev', 'pt_PT' );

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

		( new Stats_Block_Cache() )->refresh( 'wp', $this->branch, 'pt_PT' );

		$this->assertSame( array( 'https://translate.wordpress.org/api/projects/wp/' ), $this->translate_requests() );
		$this->assertTrue( Core_Project::not_found() );
		$this->assertSame( '', Stats_Block::render( self::ATTRIBUTES ) );
		$this->assertFalse( wp_next_scheduled( Stats_Block_Cache::REFRESH_HOOK, array( 'wp', $this->branch, 'pt_PT' ) ) );

		// translate.wordpress.org unavailable, without the version projects.
		delete_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'not_found' );
		$this->mock_translate_api( 503 );

		( new Stats_Block_Cache() )->refresh( 'wp', $this->branch, 'pt_PT' );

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
			'slug'        => '',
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
}
