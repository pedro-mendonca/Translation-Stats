<?php
/**
 * Class file for the Translation Stats WordPress core.
 *
 * @package Translation_Stats
 *
 * @since 2.2.0
 */

namespace Translation_Stats;

use WP_Error;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // @codeCoverageIgnore
}

if ( ! class_exists( __NAMESPACE__ . '\Core' ) ) {

	/**
	 * Class Core.
	 *
	 * Renders the WordPress core translation stats, of the installed WordPress version.
	 */
	class Core {


		/**
		 * Constructor.
		 *
		 * @since 2.2.0
		 */
		public function __construct() {

			// Add the WordPress core translation stats to the Updates screen, below the available translations.
			add_action( 'core_upgrade_preamble', array( $this, 'render_updates_widget' ) );
		}


		/**
		 * Check if the WordPress core translation stats are shown on the Updates screen, as the default without settings.
		 *
		 * @since 2.2.0
		 *
		 * @return bool   True if enabled in the settings.
		 */
		public static function is_enabled() {

			$options = Utils::get_options();

			if ( false === $options ) {
				return true;
			}

			return ! empty( $options['settings']['show_core'] );
		}


		/**
		 * Get the Updates screen URL, in the Network Admin on multisite.
		 *
		 * @since 2.2.0
		 *
		 * @return string   Updates screen URL.
		 */
		public static function updates_url() {
			return is_multisite() ? network_admin_url( 'update-core.php' ) : admin_url( 'update-core.php' );
		}


		/**
		 * Render the WordPress core translation stats widget on the Updates screen, with the cached stats or a placeholder to load them with the REST API.
		 * On multisite, the Updates screen is in the Network Admin, with the settings and language of the main site.
		 *
		 * @since 2.2.0
		 *
		 * @return void
		 */
		public function render_updates_widget() {

			if ( ! self::is_enabled() ) {
				return;
			}

			$locale = Translations_API::locale( Utils::translation_language() );

			// Check if the Locale exists and isn't 'en_US'.
			if ( is_null( $locale ) || 'en_US' === $locale->wp_locale ) {
				return;
			}

			// The installed version project, only if the version projects are cached, to not request them while rendering the screen.
			$project = is_null( Core_Project::cached_versions() ) ? null : Core_Project::installed();
			$project = $project instanceof Core_Project ? $project : null;
			$cached  = ! is_null( $project ) && $project->stats_cached( $locale );

			$url = 'https://translate.wordpress.org/locale/' . $locale->locale_slug . '/wp/' . ( is_null( $project ) ? '' : $project->get_slug() . '/' );

			?>
			<h2><?php esc_html_e( 'WordPress translation', 'translation-stats' ); ?></h2>
			<div id="translation-stats-core" class="translation-stats-core">
				<div class="translation-stats-title">
					<p>
						<?php
						printf(
							wp_kses_post(
								/* translators: %s: Language native name. */
								__( 'Translation for %s', 'translation-stats' )
							),
							'<a href="' . esc_url( $url ) . '" target="_blank">' . esc_html( $locale->native_name ) . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped URL and name.
						);
						Stats_Widget::render_update_button();
						?>
					</p>
				</div>
				<div class="translation-stats-content">
					<div class="content">
						<?php
						if ( $cached ) {
							$this->core_widget_content_stats( $locale, false );
						} else {
							Stats_Widget::render_placeholder(
								is_null( $project )
									? Translations_API::core_subprojects(
										sprintf(
											/* translators: %s: WordPress version. */
											__( 'WordPress %s', 'translation-stats' ),
											get_bloginfo( 'version' )
										)
									)
									: $project->get_subprojects()
							);
						}
						?>
					</div>
					<?php
					// The status notice is hidden, to show errors. The stats without cache are loaded with the REST API.
					Stats_Widget::render_status_notice( $cached );
					?>
				</div>
			</div>
			<?php
		}


		/**
		 * Render the WordPress core translation stats widget content: the stats bar of each subproject of the installed WordPress version.
		 *
		 * @since 2.2.0
		 *
		 * @param Locale $locale         Locale object.
		 * @param bool   $force_update   True: Force get new stats. False: Use transients.
		 *
		 * @return true|WP_Error   True if rendered, or WP_Error if translate.WordPress.org is unavailable or the installed version isn't on it, without rendering.
		 */
		public function core_widget_content_stats( $locale, $force_update ) {

			$versions_cached = ! is_null( Core_Project::cached_versions() );

			$project = Core_Project::installed();

			// Refresh the cached version projects when getting new stats or if the installed version isn't found, as after a WordPress release.
			if ( $versions_cached && ( is_null( $project ) || ( $project instanceof Core_Project && ( $force_update || ! $project->stats_cached( $locale ) ) ) ) ) {
				Core_Project::refresh_versions();
				$project = Core_Project::installed();
			}

			if ( is_wp_error( $project ) ) {
				return $project;
			}

			if ( is_null( $project ) ) {
				return new WP_Error(
					'translation_stats_core_not_found',
					sprintf(
						/* translators: %s: WordPress version. */
						__( 'WordPress %s translation project not found on translate.wordpress.org.', 'translation-stats' ),
						get_bloginfo( 'version' )
					),
					array( 'status' => 404 )
				);
			}

			// Get all the subprojects stats before rendering, to not render partial stats.
			$project_stats = $project->stats( $locale, $force_update );

			if ( is_wp_error( $project_stats ) ) {
				return $project_stats;
			}

			?>
			<div class="translation-stats-content-stats widget-inside" data-slug="<?php echo esc_attr( $project->get_slug() ); ?>">
				<?php
				foreach ( $project->get_subprojects() as $subproject ) {
					Stats_Bar::render( $project, $project_stats[ $subproject['slug'] ], $locale, $subproject['name'], $subproject['slug'], 'div.translation-stats-content-stats' );
				}
				?>
			</div>
			<?php

			return true;
		}
	}
}
