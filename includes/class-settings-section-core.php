<?php
/**
 * Class file for registering Translation Stats WordPress core settings.
 *
 * @package Translation_Stats
 *
 * @since 2.2.0
 */

namespace Translation_Stats;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // @codeCoverageIgnore
}

if ( ! class_exists( __NAMESPACE__ . '\Settings_Section_Core' ) ) {

	/**
	 * Class Settings_Section_Core.
	 */
	class Settings_Section_Core extends Settings_Section {


		/**
		 * Data for the WordPress core section.
		 *
		 * @since 2.2.0
		 *
		 * @return array   Array of settings section data.
		 */
		public function section() {

			return array(
				'id'          => 'core', // Match the section ID from the settings pages of get_settings_pages().
				'title'       => __( 'WordPress', 'translation-stats' ),
				'description' => null,  // Added below with custom HTML.
				'page'        => TRANSLATION_STATS_SETTINGS_SECTIONS_PREFIX . 'core',
			);
		}


		/**
		 * Fields for the WordPress core section.
		 *
		 * @since 2.2.0
		 *
		 * @return array   Array of settings section fields.
		 */
		public function fields() {

			return array(
				array(
					'id'          => 'show_core',
					'type'        => 'checkbox',
					'class'       => '',
					'title'       => __( 'Updates screen', 'translation-stats' ),
					'label'       => __( 'Show the WordPress translation stats on the Updates screen', 'translation-stats' ),
					'description' => __( 'The translation stats of the installed WordPress version, below the available translations.', 'translation-stats' ),
					'helper'      => __( 'Need help?', 'translation-stats' ),
					'default'     => true,
				),
			);
		}


		/**
		 * Callback function for the WordPress core section, with the link to the Updates screen.
		 *
		 * @since 2.2.0
		 *
		 * @return void
		 */
		public function render_custom_section() {
			?>
			<p>
				<?php
				printf(
					'%s %s',
					esc_html(
						is_multisite()
							// On multisite, the Updates screen is in the Network Admin, with the settings of the main site.
							? __( 'Show the translation stats of the installed WordPress version on the Updates screen of the Network Admin, with the settings of the main site.', 'translation-stats' )
							: __( 'Show the translation stats of the installed WordPress version on the Updates screen.', 'translation-stats' )
					),
					sprintf(
						'<a href="%1$s">%2$s</a>',
						esc_url( Core::updates_url() ),
						esc_html__( 'View the Updates screen', 'translation-stats' )
					)
				);
				?>
			</p>
			<?php
		}
	}
}
