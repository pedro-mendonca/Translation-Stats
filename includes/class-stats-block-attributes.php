<?php
/**
 * Class file for the Translation Stats block attributes.
 *
 * @package Translation_Stats
 *
 * @since 2.1.0
 */

namespace Translation_Stats;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // @codeCoverageIgnore
}

if ( ! class_exists( __NAMESPACE__ . '\Stats_Block_Attributes' ) ) {

	/**
	 * Class Stats_Block_Attributes.
	 *
	 * The project, language and subprojects of the Translation Stats block, from its attributes.
	 *
	 * @phpstan-type BlockAttributes array{type?: mixed, slug?: mixed, name?: mixed, language?: mixed, subprojects?: mixed, showName?: mixed, showTitle?: mixed, showCounts?: mixed}
	 */
	class Stats_Block_Attributes {

		/**
		 * Get the project of the block.
		 *
		 * @since 2.1.0
		 * @since 2.2.0 The WordPress core project of the installed version.
		 *
		 * @param BlockAttributes $attributes   Block attributes.
		 *
		 * @return Project|null   The plugin, theme or WordPress core project, or null without slug, or if the installed WordPress version isn't on translate.WordPress.org.
		 */
		public static function project( $attributes ) {

			if ( 'wp' === ( $attributes['type'] ?? 'plugins' ) ) {
				return self::core_project( isset( $attributes['slug'] ) && is_string( $attributes['slug'] ) ? $attributes['slug'] : '' );
			}

			$slug = isset( $attributes['slug'] ) && is_string( $attributes['slug'] ) ? sanitize_title( $attributes['slug'] ) : '';

			if ( '' === $slug ) {
				return null;
			}

			$type = $attributes['type'] ?? 'plugins';

			return 'themes' === $type ? new Theme_Project( $slug ) : new Plugin_Project( $slug );
		}

		/**
		 * Get the WordPress core project of the block: a version project, or the installed version project, from the cached version projects, without requests to translate.WordPress.org.
		 * Until the version projects are loaded in the background, the installed version project without slug, with the installed version name.
		 *
		 * @since 2.2.0
		 *
		 * @param string $slug   Version project slug ( e.g. 'dev' or '7.1.x' ), or empty for the installed version.
		 *
		 * @return Core_Project|null   The WordPress core project, or null if the installed version isn't on translate.WordPress.org.
		 */
		public static function core_project( $slug = '' ) {

			if ( self::is_version_slug( $slug ) ) {
				return new Core_Project( $slug, Core_Project::cached_versions()[ $slug ] ?? $slug );
			}

			if ( Core_Project::not_found() ) {
				return null;
			}

			$project = is_null( Core_Project::cached_versions() ) ? null : Core_Project::installed();

			if ( $project instanceof Core_Project ) {
				return $project;
			}

			return ( new Core_Project( '', self::core_name() ) )->with_installed();
		}

		/**
		 * Get the project slug of the block stats loading and REST API URL: empty for the installed WordPress version, that follows the WordPress updates.
		 *
		 * @since 2.2.0
		 *
		 * @param Project $project   The plugin, theme or WordPress core project.
		 *
		 * @return string   Project slug, or empty for the installed WordPress version.
		 */
		public static function block_slug( $project ) {
			return $project instanceof Core_Project && $project->is_installed() ? '' : $project->get_slug();
		}

		/**
		 * Get the installed WordPress version name ( e.g. 'WordPress 7.2' ).
		 *
		 * @since 2.2.0
		 *
		 * @return string   WordPress version name.
		 */
		public static function core_name() {
			return sprintf(
				/* translators: %s: WordPress version. */
				__( 'WordPress %s', 'translation-stats' ),
				get_bloginfo( 'version' )
			);
		}

		/**
		 * Get the project name: the block name, the installed plugin or theme name, or the slug.
		 *
		 * @since 2.1.0
		 * @since 2.2.0 The installed plugins by their slug on WordPress.org, and the installed WordPress version name.
		 *
		 * @param Project         $project      The plugin or theme project.
		 * @param BlockAttributes $attributes   Block attributes.
		 *
		 * @return string   Project name.
		 */
		public static function project_name( $project, $attributes ) {

			if ( isset( $attributes['name'] ) && is_string( $attributes['name'] ) && '' !== trim( $attributes['name'] ) ) {
				return trim( $attributes['name'] );
			}

			if ( $project instanceof Core_Project ) {
				return self::core_project_name( $project );
			}

			if ( 'themes' === $project->get_type() ) {
				$theme = wp_get_theme( $project->get_slug() );
				return $theme->exists() ? (string) $theme->get( 'Name' ) : $project->get_slug();
			}

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php'; // @codeCoverageIgnore
			}

			foreach ( get_plugins() as $plugin_file => $plugin ) {
				if ( self::plugin_slug( $plugin_file ) === $project->get_slug() ) {
					return $plugin['Name'];
				}
			}

			return $project->get_slug();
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
			return 1 === preg_match( '/^(dev|\d+\.\d+\.x)$/D', $slug );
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
		private static function core_project_name( $project ) {

			if ( $project->is_installed() ) {
				return self::core_name();
			}

			return sprintf(
				/* translators: %s: WordPress version project name ( e.g. '7.1.x' ). */
				__( 'WordPress %s', 'translation-stats' ),
				$project->get_name()
			);
		}

		/**
		 * Get the slug of an installed plugin on WordPress.org, as in the Plugins screen, or from its file path if not on WordPress.org.
		 * The plugin folder or file name can be different, as Hello Dolly in hello.php.
		 *
		 * @since 2.2.0
		 *
		 * @param string $plugin_file   Plugin file, relative to the plugins directory.
		 *
		 * @return string   Plugin slug.
		 */
		public static function plugin_slug( $plugin_file ) {

			$slug = Translations_API::plugin_metadata( $plugin_file, 'slug' );

			return is_string( $slug ) && '' !== $slug ? $slug : Translations_API::get_plugin_slug( $plugin_file );
		}

		/**
		 * Get the translate.wordpress.org URL of the project in the Locale.
		 *
		 * @since 2.1.0
		 *
		 * @param Project $project   The plugin or theme project.
		 * @param Locale  $locale    The Locale.
		 *
		 * @return string   Project URL in the Locale, as the language link of the plugins and themes widgets.
		 */
		public static function locale_project_url( $project, $locale ) {
			return 'https://translate.wordpress.org/locale/' . $locale->locale_slug . '/' . ( 'wp' === $project->get_type() ? 'wp' : 'wp-' . $project->get_type() ) . '/' . $project->get_slug();
		}

		/**
		 * Get the WordPress.org Locale of the block language, without loading the available translations from WordPress.org.
		 *
		 * @since 2.1.0
		 *
		 * @param BlockAttributes $attributes   Block attributes.
		 *
		 * @return Locale|null   The Locale, or null if not found.
		 */
		public static function locale( $attributes ) {

			$wp_locale = isset( $attributes['language'] ) && is_string( $attributes['language'] ) && '' !== $attributes['language'] ? $attributes['language'] : get_locale();

			foreach ( Locales::instance()->locales as $locale ) {
				if ( 'en' !== $locale->slug && $locale->wp_locale === $wp_locale ) {
					return $locale;
				}
			}

			return null;
		}

		/**
		 * Get the subprojects to show: the selected plugin or WordPress core subprojects, or the theme project, with the block project name.
		 *
		 * @since 2.1.0
		 * @since 2.2.0 The WordPress core subprojects, all of them without any selected.
		 *
		 * @param Project         $project      The plugin or theme project.
		 * @param BlockAttributes $attributes   Block attributes.
		 *
		 * @return list<array{slug: string, name: string}>   Subprojects.
		 */
		public static function subprojects( $project, $attributes ) {

			// The theme project bar, with the block project name, as the theme may not be installed.
			if ( 'themes' === $project->get_type() ) {
				return array(
					array(
						'slug' => '',
						'name' => self::project_name( $project, $attributes ),
					),
				);
			}

			$selected = isset( $attributes['subprojects'] ) && is_array( $attributes['subprojects'] ) ? $attributes['subprojects'] : array( 'stable', 'stable-readme' );

			$subprojects = array_values(
				array_filter(
					$project->get_subprojects(),
					function ( $subproject ) use ( $selected ) {
						return in_array( $subproject['slug'], $selected, true );
					}
				)
			);

			// All the WordPress core subprojects, without any of them selected, as with the plugins subprojects default.
			if ( empty( $subprojects ) && 'wp' === $project->get_type() ) {
				return array_values( $project->get_subprojects() );
			}

			return $subprojects;
		}

		/**
		 * Get the block ID, to scope the stats bars width, from the project and language.
		 * Unique also in the block editor, that renders each block in its own request.
		 * Blocks with the same project and language have the same bars width.
		 *
		 * @since 2.1.0
		 *
		 * @param Project $project   The plugin or theme project.
		 * @param Locale  $locale    The Locale.
		 *
		 * @return string   Block ID.
		 */
		public static function block_id( $project, $locale ) {
			return 'translation-stats-block-' . substr( md5( implode( '/', Stats_Block_Cache::refresh_args( $project, $locale ) ) ), 0, 12 );
		}
	}
}
