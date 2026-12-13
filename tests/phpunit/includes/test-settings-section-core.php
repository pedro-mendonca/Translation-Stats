<?php
/**
 * Class Settings_Section_Core Test.
 *
 * @package Translation_Stats
 */

use Translation_Stats\Core;
use Translation_Stats\Settings_Section_Core;


/**
 * Settings_Section_Core test case.
 */
class Test_Settings_Section_Core extends Translation_Stats_TestCase {


	/**
	 * Test the WordPress core section, in the WordPress tab.
	 */
	public function test_section() {

		$section = new Settings_Section_Core();

		$this->assertSame(
			array(
				'id'          => 'core',
				'title'       => 'WordPress',
				'description' => null,
				'page'        => TRANSLATION_STATS_SETTINGS_SECTIONS_PREFIX . 'core',
			),
			$section->section()
		);
	}


	/**
	 * Test the WordPress core section field, to show the stats on the Updates screen, checked by default.
	 */
	public function test_fields() {

		$section = new Settings_Section_Core();

		$fields = $section->fields();

		$this->assertCount( 1, $fields );
		$this->assertSame( 'show_core', $fields[0]['id'] );
		$this->assertSame( 'checkbox', $fields[0]['type'] );
		$this->assertTrue( $fields[0]['default'] );
	}


	/**
	 * Test the WordPress core section renders the field and the link to the Updates screen.
	 */
	public function test_render_section() {

		global $wp_settings_fields;

		$this->set_settings( array( 'show_core' => true ) );

		$section = new Settings_Section_Core();

		ob_start();
		$section->render_section();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( '<a href="' . esc_url( Core::updates_url() ) . '">View the Updates screen</a>', $html );
		$this->assertStringContainsString( is_multisite() ? 'on the Updates screen of the Network Admin, with the settings of the main site.' : 'on the Updates screen.', $html );

		// The checkbox field.
		$this->assertArrayHasKey( 'show_core', $wp_settings_fields[ TRANSLATION_STATS_SETTINGS_SECTIONS_PREFIX . 'core' ]['core'] );

		ob_start();
		do_settings_fields( TRANSLATION_STATS_SETTINGS_SECTIONS_PREFIX . 'core', 'core' );
		$fields = (string) ob_get_clean();

		$this->assertStringContainsString( 'name="tstats_settings[settings][show_core]"', $fields );
		$this->assertStringContainsString( "checked='checked'", $fields );
		$this->assertStringContainsString( 'Show the WordPress translation stats on the Updates screen', $fields );
	}
}
