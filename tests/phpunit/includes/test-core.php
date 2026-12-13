<?php
/**
 * Class Core Test.
 *
 * @package Translation_Stats
 */

use Translation_Stats\Core;
use Translation_Stats\Core_Project;


/**
 * Core test case.
 */
class Test_Core extends Translation_Stats_TestCase {


	/**
	 * Set the settings, with the WordPress core translation stats shown in Portuguese.
	 *
	 * @param array $settings   Settings to merge.
	 */
	private function set_core_settings( $settings = array() ) {
		$this->set_settings(
			array_merge(
				array(
					'translation_language' => 'pt_PT',
					'show_core'            => true,
				),
				$settings
			)
		);
	}


	/**
	 * Cache the WordPress core version projects, with the installed version.
	 *
	 * @return string   The installed version branch ( e.g. '7.1.x' ).
	 */
	private function cache_core_versions() {

		$branch = Core_Project::version_branch( get_bloginfo( 'version' ) );

		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', array( $branch => $branch ) );

		return $branch;
	}


	/**
	 * Remove the wordpress.org Locales, loaded by the tests.
	 */
	public function tear_down() {
		unset( $GLOBALS['translation_stats_locales'] );
		parent::tear_down();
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
	 * Render the Updates screen widget.
	 *
	 * @return string   The widget HTML.
	 */
	private function render_updates_widget() {

		$core = new Core();

		ob_start();
		$core->render_updates_widget();

		return (string) ob_get_clean();
	}


	/**
	 * Test the widget is added to the Updates screen, below the available translations.
	 */
	public function test_construct() {

		$core = new Core();

		$this->assertSame( 10, has_action( 'core_upgrade_preamble', array( $core, 'render_updates_widget' ) ) );
	}


	/**
	 * Test the WordPress core translation stats are shown by default, and as in the settings.
	 */
	public function test_is_enabled() {

		// Without settings, as the default.
		delete_option( TRANSLATION_STATS_WP_OPTION );
		$this->assertTrue( Core::is_enabled() );

		$this->set_settings( array( 'show_core' => true ) );
		$this->assertTrue( Core::is_enabled() );

		$this->set_settings( array( 'show_core' => false ) );
		$this->assertFalse( Core::is_enabled() );

		// Saved settings without the setting, unchecked.
		$this->set_settings();
		$this->assertFalse( Core::is_enabled() );
	}


	/**
	 * Test the Updates screen URL, in the Network Admin on multisite.
	 */
	public function test_updates_url() {
		$this->assertSame( is_multisite() ? network_admin_url( 'update-core.php' ) : admin_url( 'update-core.php' ), Core::updates_url() );
		$this->assertStringEndsWith( is_multisite() ? '/wp-admin/network/update-core.php' : '/wp-admin/update-core.php', Core::updates_url() );
	}


	/**
	 * Test the widget isn't rendered if disabled in the settings, or for English (United States).
	 */
	public function test_render_updates_widget_hidden() {

		$this->mock_translate_api( 200, array() );

		$this->set_core_settings( array( 'show_core' => false ) );
		$this->assertSame( '', $this->render_updates_widget() );

		$this->set_core_settings( array( 'translation_language' => 'en_US' ) );
		$this->assertSame( '', $this->render_updates_widget() );

		$this->assertSame( array(), $this->translate_requests() );
	}


	/**
	 * Test the widget without the cached version projects: a placeholder, to load the stats with the REST API, without requests to render the screen.
	 */
	public function test_render_updates_widget_versions_not_cached() {

		$this->set_core_settings();
		$this->mock_translate_api( 200, array() );

		$html = $this->render_updates_widget();

		$this->assertStringContainsString( '<h2>WordPress translation</h2>', $html );
		$this->assertStringContainsString( 'id="translation-stats-core"', $html );
		$this->assertStringContainsString( '<a href="https://translate.wordpress.org/locale/pt/default/wp/" target="_blank">Português</a>', $html );
		$this->assertStringContainsString( 'tstats-update-button', $html );

		// The placeholder, with the installed version name and the subprojects.
		$this->assertStringContainsString( 'translation-stats-placeholder', $html );
		$this->assertStringContainsString( '<span class="subproject-bar__name">WordPress ' . get_bloginfo( 'version' ) . '</span>', $html );
		$this->assertStringContainsString( '<span class="subproject-bar__name">Continents &amp; Cities</span>', $html );
		$this->assertStringContainsString( '<div class="content__subproject admin-network">', $html );

		// The status notice, to load the stats.
		$this->assertStringContainsString( 'translation-stats-loading', $html );
		$this->assertStringNotContainsString( 'translation-stats-cached', $html );

		$this->assertSame( array(), $this->translate_requests() );
	}


	/**
	 * Test the widget with the cached version projects, without the cached stats: a placeholder with the installed version project.
	 */
	public function test_render_updates_widget_stats_not_cached() {

		$this->set_core_settings();
		$this->mock_translate_api( 200, array() );

		$branch = $this->cache_core_versions();

		$html = $this->render_updates_widget();

		$this->assertStringContainsString( '<a href="https://translate.wordpress.org/locale/pt/default/wp/' . $branch . '/" target="_blank">Português</a>', $html );
		$this->assertStringContainsString( 'translation-stats-placeholder', $html );
		$this->assertStringContainsString( '<span class="subproject-bar__name">' . $branch . '</span>', $html );
		$this->assertStringNotContainsString( 'translation-stats-cached', $html );

		$this->assertSame( array(), $this->translate_requests() );
	}


	/**
	 * Test the widget with the installed version not found in the cached version projects: a placeholder, to show the error with the REST API.
	 */
	public function test_render_updates_widget_version_not_found() {

		$this->set_core_settings();
		$this->mock_translate_api( 200, array() );

		set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', array( '5.0.x' => '5.0.x' ) );

		$html = $this->render_updates_widget();

		$this->assertStringContainsString( 'https://translate.wordpress.org/locale/pt/default/wp/"', $html );
		$this->assertStringContainsString( '<span class="subproject-bar__name">WordPress ' . get_bloginfo( 'version' ) . '</span>', $html );
		$this->assertStringNotContainsString( 'translation-stats-cached', $html );

		$this->assertSame( array(), $this->translate_requests() );
	}


	/**
	 * Test the widget with the cached stats, rendered without requests.
	 */
	public function test_render_updates_widget_cached() {

		$this->set_core_settings();

		$branch = $this->cache_core_versions();

		// Cache the stats.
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

		$this->assertNotWPError( Core_Project::installed()->stats( Translation_Stats\Translations_API::locale( 'pt_PT' ), false ) );

		$this->requested_urls = array();

		$html = $this->render_updates_widget();

		$this->assertStringNotContainsString( 'translation-stats-placeholder', $html );
		$this->assertStringContainsString( 'data-slug="' . $branch . '"', $html );
		$this->assertSame( 4, substr_count( $html, '<span class="subproject-bar__percentage">95%</span>' ) );
		$this->assertStringContainsString( '<div class="content__subproject admin-network">', $html );
		$this->assertStringContainsString( 'translation-stats-cached', $html );

		$this->assertSame( array(), $this->translate_requests() );
	}
}
