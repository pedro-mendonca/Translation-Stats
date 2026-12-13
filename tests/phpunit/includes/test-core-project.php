<?php
/**
 * Class Core_Project Test.
 *
 * @package Translation_Stats
 */

use Translation_Stats\Core_Project;


/**
 * Core_Project test case.
 */
class Test_Core_Project extends Translation_Stats_TestCase {


	/**
	 * The WordPress core version projects on translate.WordPress.org, as in the API.
	 *
	 * @var array
	 */
	const VERSIONS = array(
		'sub_projects' => array(
			array(
				'slug' => 'dev',
				'name' => '7.2.x - Development',
			),
			array(
				'slug' => '7.1.x',
				'name' => '7.1.x',
			),
			array(
				'slug' => '7.0.x',
				'name' => '7.0.x',
			),
			// Not version projects, as on translate.wordpress.org.
			array(
				'slug' => '6.3.x-broken',
				'name' => '1 6.3.x (to be deleted)',
			),
			array(
				'slug' => 'archive',
				'name' => '0 Archive',
			),
		),
	);


	/**
	 * Test the WordPress core project type, subprojects, paths and transients.
	 */
	public function test_project() {

		$project = new Core_Project( 'dev', '7.2.x - Development' );
		$locale  = $this->get_locale( 'pt_PT', 'pt' );

		$this->assertSame( 'wp', $project->get_type() );
		$this->assertSame( 'dev', $project->get_slug() );
		$this->assertSame( '7.2.x - Development', $project->get_name() );
		$this->assertSame( array( '', 'admin', 'admin/network', 'cc' ), wp_list_pluck( $project->get_subprojects(), 'slug' ) );
		$this->assertSame( array( '7.2.x - Development', 'Administration', 'Network Admin', 'Continents & Cities' ), wp_list_pluck( $project->get_subprojects(), 'name' ) );
		$this->assertSame( 'dev/admin/network', $project->get_path( 'admin/network' ) );
		$this->assertSame( 'https://translate.wordpress.org/projects/wp/dev/admin/pt/default', $project->translate_url( 'admin', $locale ) );
		$this->assertSame( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'dev_cc_pt_PT', $project->subproject_stats_transient( $locale, 'cc' ) );

		// The name defaults to the slug.
		$this->assertSame( '7.1.x', ( new Core_Project( '7.1.x' ) )->get_name() );

		// A fixed version project, or the installed version project, that follows the WordPress updates.
		$this->assertFalse( $project->is_installed() );
		$this->assertTrue( $project->with_installed()->is_installed() );
		$this->assertFalse( $project->is_installed() );
	}


	/**
	 * Test the WordPress core version projects and subprojects on translate.WordPress.org.
	 *
	 * @group wordpress-translate-api
	 */
	public function test_api() {

		$versions = Core_Project::versions();

		if ( is_wp_error( $versions ) ) {
			$this->markTestSkipped( 'Translate WordPress API unavailable: ' . $versions->get_error_message() );
		}

		// The Development project, named with its version branch.
		$this->assertArrayHasKey( 'dev', $versions );
		$this->assertMatchesRegularExpression( '/^\d+\.\d+\.x /', $versions['dev'] );

		$project = new Core_Project( 'dev', $versions['dev'] );

		foreach ( $project->get_subprojects() as $subproject ) {

			$response = $project->api_get( $subproject['slug'] );

			if ( Translation_Stats\Translations_API::is_api_unavailable( $response ) ) {
				$this->markTestSkipped( 'Translate WordPress API unavailable.' );
			}

			$this->assertSame( 200, wp_remote_retrieve_response_code( $response ), $subproject['slug'] );
		}
	}


	/**
	 * Test the WordPress core version projects are loaded from translate.WordPress.org, and cached in a transient.
	 */
	public function test_versions() {

		$this->mock_translate_api( 200, self::VERSIONS );

		$expected = array(
			'dev'   => '7.2.x - Development',
			'7.1.x' => '7.1.x',
			'7.0.x' => '7.0.x',
		);

		$this->assertSame( $expected, Core_Project::versions() );
		$this->assertSame( array( 'https://translate.wordpress.org/api/projects/wp/' ), $this->requested_urls );

		// The second request uses the transient.
		$this->assertSame( $expected, Core_Project::versions() );
		$this->assertCount( 1, $this->requested_urls );
		$this->assertSame( $expected, get_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions' ) );
		$this->assertSame( $expected, Core_Project::cached_versions() );

		// Refreshing gets them again.
		Core_Project::refresh_versions();

		$this->assertNull( Core_Project::cached_versions() );
		$this->assertSame( '7.1.x', Core_Project::installed( '7.1.5' )->get_slug() );
		$this->assertCount( 2, $this->requested_urls );
	}


	/**
	 * Data provider.
	 *
	 * @var array
	 */
	public function provide_test_version_branch() {
		return array(
			'release'           => array( '7.2', '7.2.x' ),
			'minor release'     => array( '7.1.5', '7.1.x' ),
			'release candidate' => array( '7.2-RC1-61234', '7.2.x' ),
			'beta'              => array( '7.3-beta2', '7.3.x' ),
			'two digits'        => array( '7.20.1', '7.20.x' ),
			'project name'      => array( '7.2.x - Development', '7.2.x' ),
			'branch'            => array( '7.1.x', '7.1.x' ),
			'major only'        => array( '7', null ),
			'not a version'     => array( 'Development', null ),
			'empty'             => array( '', null ),
		);
	}


	/**
	 * Test the version branch of a WordPress version or of a version project name.
	 *
	 * @dataProvider provide_test_version_branch
	 *
	 * @param string      $version           WordPress version or version project name.
	 * @param string|null $expected_result   The expected version branch.
	 */
	public function test_version_branch( $version, $expected_result ) {
		$this->assertSame( $expected_result, Core_Project::version_branch( $version ) );
	}


	/**
	 * Test the WordPress core version projects without the expected data, as an empty list.
	 */
	public function test_versions_invalid() {

		$this->mock_translate_api(
			200,
			array(
				'sub_projects' => array(
					array( 'slug' => 'dev' ),
					'7.1.x',
				),
			)
		);

		$this->assertSame( array(), Core_Project::versions() );

		// The empty list isn't cached.
		$this->assertNull( Core_Project::cached_versions() );

		// A cached transient with invalid values.
		set_transient(
			TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions',
			array(
				'dev'   => '7.2.x - Development',
				'7.1.x' => false,
			)
		);

		$this->assertSame( array( 'dev' => '7.2.x - Development' ), Core_Project::versions() );
	}


	/**
	 * Test the WordPress core version projects when translate.WordPress.org is unavailable return an error, which isn't cached.
	 */
	public function test_versions_api_unavailable() {

		$this->mock_translate_api( 503 );

		$versions = Core_Project::versions();

		$this->assertWPError( $versions );
		$this->assertSame( 503, $versions->get_error_data()['status'] );
		$this->assertFalse( get_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions' ) );
		$this->assertWPError( Core_Project::installed( '7.1.5' ) );
	}


	/**
	 * Data provider.
	 *
	 * @var array
	 */
	public function provide_test_installed() {
		return array(
			'latest release'    => array(
				'wp_version'    => '7.2',
				'expected_slug' => 'dev',
				'expected_name' => '7.2.x - Development',
			),
			'latest minor'      => array(
				'wp_version'    => '7.2.1',
				'expected_slug' => 'dev',
				'expected_name' => '7.2.x - Development',
			),
			'release candidate' => array(
				'wp_version'    => '7.2-RC1-61234',
				'expected_slug' => 'dev',
				'expected_name' => '7.2.x - Development',
			),
			'previous version'  => array(
				'wp_version'    => '7.1.5',
				'expected_slug' => '7.1.x',
				'expected_name' => '7.1.x',
			),
			'older version'     => array(
				'wp_version'    => '7.0',
				'expected_slug' => '7.0.x',
				'expected_name' => '7.0.x',
			),
			'not on translate'  => array(
				'wp_version'    => '6.9.4',
				'expected_slug' => null,
				'expected_name' => null,
			),
			'similar version'   => array(
				'wp_version'    => '7.20',
				'expected_slug' => null,
				'expected_name' => null,
			),
			'not a version'     => array(
				'wp_version'    => 'trunk',
				'expected_slug' => null,
				'expected_name' => null,
			),
		);
	}


	/**
	 * Test the WordPress core project of the installed WordPress version: Development if it is for the installed version, or the version branch.
	 *
	 * @dataProvider provide_test_installed
	 *
	 * @param string      $wp_version      WordPress version.
	 * @param string|null $expected_slug   The expected project slug, or null if not found.
	 * @param string|null $expected_name   The expected project name, or null if not found.
	 */
	public function test_installed( $wp_version, $expected_slug, $expected_name ) {

		$this->mock_translate_api( 200, self::VERSIONS );

		$project = Core_Project::installed( $wp_version );

		if ( is_null( $expected_slug ) ) {
			$this->assertNull( $project );
			return;
		}

		$this->assertInstanceOf( Core_Project::class, $project );
		$this->assertSame( $expected_slug, $project->get_slug() );
		$this->assertSame( $expected_name, $project->get_name() );
		$this->assertTrue( $project->is_installed() );
	}


	/**
	 * Test the WordPress core project defaults to the installed WordPress version.
	 */
	public function test_installed_version() {

		$this->mock_translate_api( 200, self::VERSIONS );

		$branch = Core_Project::version_branch( get_bloginfo( 'version' ) );

		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', array( $branch => $branch ) );

		$this->assertSame( $branch, Core_Project::installed()->get_slug() );
	}


	/**
	 * Test the installed version project, with the not found version saved until the cache expires.
	 */
	public function test_installed_project_not_found() {

		$locale = Translation_Stats\Translations_API::locale( 'pt_PT' );

		$this->mock_translate_api( 200, array( 'sub_projects' => array() ) );

		$this->assertNull( Core_Project::installed_project( $locale, false ) );
		$this->assertTrue( Core_Project::not_found() );

		// Found, after a WordPress release.
		$branch = Core_Project::version_branch( get_bloginfo( 'version' ) );

		$this->mock_translate_api(
			200,
			array(
				'sub_projects' => array(
					array(
						'slug' => $branch,
						'name' => $branch,
					),
				),
			)
		);

		$this->assertSame( $branch, Core_Project::installed_project( $locale, false )->get_slug() );
		$this->assertFalse( Core_Project::not_found() );
	}
}
