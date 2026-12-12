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
