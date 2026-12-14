<?php
/**
 * Class file for the WordPress core project of the Translation Stats block.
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

if ( ! class_exists( __NAMESPACE__ . '\Stats_Block_Core' ) ) {

	/**
	 * Class Stats_Block_Core.
	 *
	 * The WordPress core project of the Translation Stats block: the latest version project by default, a version project, or the installed version project.
	 */
	class Stats_Block_Core {

		/**
		 * The slug of the WordPress core project of the installed version, that follows the WordPress updates.
		 *
		 * @since 2.2.0
		 *
		 * @var string
		 */
		const INSTALLED_SLUG = 'installed';

		/**
		 * Get the WordPress core project of the block, from the cached version projects, without requests to translate.WordPress.org:
		 * the latest version project, 'dev', by default, a version project, or the installed version project, that follows the WordPress updates.
		 * A version branch still in development, without its version project yet, is the Development project ( e.g. '7.2.x' while 'dev' is '7.2.x - Development' ).
		 * Until the version projects are loaded in the background, the installed version project has no slug and the installed version name.
		 *
		 * @since 2.2.0
		 *
		 * @param string $slug   Version project slug ( e.g. 'dev' or '7.1.x' ), 'installed' for the installed version, or empty for the latest version.
		 *
		 * @return Core_Project|null   The WordPress core project, or null if the installed version isn't on translate.WordPress.org.
		 */
		public static function project( $slug = '' ) {

			if ( self::INSTALLED_SLUG === $slug ) {
				return self::installed_project();
			}

			$slug     = self::is_version_slug( $slug ) ? $slug : 'dev';
			$versions = Core_Project::cached_versions() ?? array();

			// The version branch in development, pinned before its version project is created, after the release of the next version.
			if ( ! isset( $versions[ $slug ] ) && isset( $versions['dev'] ) && Core_Project::version_branch( $versions['dev'] ) === $slug ) {
				$slug = 'dev';
			}

			return new Core_Project( $slug, $versions[ $slug ] ?? ( 'dev' === $slug ? __( 'Development', 'translation-stats' ) : $slug ) );
		}

		/**
		 * Get the WordPress core project of the block, with the version projects loaded from translate.WordPress.org, to load its stats:
		 * the installed version project, with the version projects refreshed when getting new stats or if not found, as after a WordPress release,
		 * or the version project, as a version branch in development is pinned to the Development project until its version project is created.
		 *
		 * @since 2.2.0
		 *
		 * @param mixed  $slug           Block slug: version project slug, 'installed' for the installed version, or empty for the latest version.
		 * @param Locale $locale         Locale object.
		 * @param bool   $force_update   True: Refresh the version projects. False: Use the cached version projects.
		 *
		 * @return Core_Project|WP_Error|null   The WordPress core project, null if the installed version isn't on translate.WordPress.org,
		 *                                      or WP_Error if translate.WordPress.org is unavailable.
		 */
		public static function loaded_project( $slug, $locale, $force_update ) {

			$slug = is_string( $slug ) ? $slug : '';

			if ( self::INSTALLED_SLUG === $slug ) {
				return Core_Project::installed_project( $locale, $force_update );
			}

			if ( $force_update ) {
				Core_Project::refresh_versions();
			}

			$versions = Core_Project::versions();

			if ( is_wp_error( $versions ) ) {
				return $versions;
			}

			return self::project( $slug );
		}

		/**
		 * Get the WordPress core project of the installed version, from the cached version projects.
		 * Until the version projects are loaded in the background, a project without slug, with the installed version name.
		 *
		 * @since 2.2.0
		 *
		 * @return Core_Project|null   The installed version project, or null if the installed version isn't on translate.WordPress.org.
		 */
		private static function installed_project() {

			if ( Core_Project::not_found() ) {
				return null;
			}

			$project = is_null( Core_Project::cached_versions() ) ? null : Core_Project::installed();

			if ( $project instanceof Core_Project ) {
				return $project;
			}

			return ( new Core_Project( '', self::installed_name() ) )->with_installed();
		}

		/**
		 * Check if a slug is of a WordPress core version project on translate.WordPress.org: 'dev', or a version branch ( e.g. '7.1.x' ).
		 *
		 * @since 2.2.0
		 *
		 * @param string $slug   Version project slug.
		 *
		 * @return bool   True if a version project slug.
		 */
		private static function is_version_slug( $slug ) {
			return 1 === preg_match( Core_Project::VERSION_SLUG_PATTERN, $slug );
		}

		/**
		 * Get the project slug of the block stats loading and REST API URL: 'installed' for the installed WordPress version, that follows the WordPress updates.
		 *
		 * @since 2.2.0
		 *
		 * @param Project $project   The plugin, theme or WordPress core project.
		 *
		 * @return string   Project slug, or 'installed' for the installed WordPress version.
		 */
		public static function block_slug( $project ) {
			return $project instanceof Core_Project && $project->is_installed() ? self::INSTALLED_SLUG : $project->get_slug();
		}

		/**
		 * Get the installed WordPress version name ( e.g. 'WordPress 7.2' ).
		 *
		 * @since 2.2.0
		 *
		 * @return string   WordPress version name.
		 */
		public static function installed_name() {
			return sprintf(
				/* translators: %s: WordPress version ( e.g. '7.2' ), or version project name ( e.g. '7.1.x' or '7.2.x - Development' ). */
				__( 'WordPress %s', 'translation-stats' ),
				get_bloginfo( 'version' )
			);
		}

		/**
		 * Get the WordPress core project name: the installed version name, or the version project name.
		 *
		 * @since 2.2.0
		 *
		 * @param Core_Project $project   The WordPress core project.
		 *
		 * @return string   Project name ( e.g. 'WordPress 7.2' or 'WordPress 7.1.x' ).
		 */
		public static function project_name( $project ) {

			if ( $project->is_installed() ) {
				return self::installed_name();
			}

			return sprintf(
				/* translators: %s: WordPress version ( e.g. '7.2' ), or version project name ( e.g. '7.1.x' or '7.2.x - Development' ). */
				__( 'WordPress %s', 'translation-stats' ),
				$project->get_name()
			);
		}
	}
}
