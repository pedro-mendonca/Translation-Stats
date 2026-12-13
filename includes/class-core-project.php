<?php
/**
 * Class file for the Translation Stats WordPress core translation project.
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

if ( ! class_exists( __NAMESPACE__ . '\Core_Project' ) ) {

	/**
	 * Class Core_Project.
	 *
	 * The WordPress core translation project of a version on translate.WordPress.org ( e.g. 'wp/7.1.x' ),
	 * with the Administration, Network Admin and Continents & Cities subprojects.
	 */
	class Core_Project extends Project {


		/**
		 * Name of the version project on translate.WordPress.org ( e.g. '7.2.x - Development' ).
		 *
		 * @var string
		 */
		protected $name;


		/**
		 * The pattern of the WordPress core version project slugs on translate.WordPress.org: 'dev', or a version branch ( e.g. '7.1.x' ).
		 *
		 * @since 2.2.0
		 *
		 * @var string
		 */
		const VERSION_SLUG_PATTERN = '/^(dev|\d+\.\d+\.x)$/D';


		/**
		 * Whether the project is of the installed version, that follows the WordPress updates.
		 *
		 * @var bool
		 */
		protected $installed = false;


		/**
		 * Constructor.
		 *
		 * @since 2.2.0
		 *
		 * @param string $slug   Version project slug ( e.g. 'dev' or '7.1.x' ).
		 * @param string $name   Version project name ( e.g. '7.2.x - Development' ). Defaults to the slug.
		 */
		public function __construct( $slug, $name = '' ) {
			parent::__construct( $slug );
			$this->name = '' === $name ? $slug : $name;
		}


		/**
		 * Get a copy of the project as the installed version project, that follows the WordPress updates.
		 *
		 * @since 2.2.0
		 *
		 * @return Core_Project   The installed version project.
		 */
		public function with_installed() {
			$project            = clone $this;
			$project->installed = true;

			return $project;
		}


		/**
		 * Get the WordPress core translation project of the installed WordPress version, on translate.WordPress.org:
		 * the Development project if it is for the installed version, as the latest released version, or the project of the version branch ( e.g. '7.1.x' ).
		 * The version projects are cached in a transient.
		 *
		 * @since 2.2.0
		 *
		 * @param string $wp_version   WordPress version ( e.g. '7.1.5' or '7.2-RC1' ). Defaults to the installed version.
		 *
		 * @return Core_Project|WP_Error|null   The WordPress core project, null if the version isn't on translate.WordPress.org,
		 *                                      or WP_Error if translate.WordPress.org is unavailable.
		 */
		public static function installed( $wp_version = '' ) {

			if ( '' === $wp_version ) {
				$wp_version = (string) get_bloginfo( 'version' );
			}

			$branch = self::version_branch( $wp_version );

			if ( is_null( $branch ) ) {
				return null;
			}

			$versions = self::versions();

			if ( is_wp_error( $versions ) ) {
				return $versions;
			}

			// The Development project name starts with its version branch ( e.g. '7.2.x - Development' ).
			if ( isset( $versions['dev'] ) && self::version_branch( $versions['dev'] ) === $branch ) {
				return ( new self( 'dev', $versions['dev'] ) )->with_installed();
			}

			if ( isset( $versions[ $branch ] ) ) {
				return ( new self( $branch, $versions[ $branch ] ) )->with_installed();
			}

			return null;
		}


		/**
		 * Get the WordPress core project of the installed version, refreshing the cached version projects when getting new stats
		 * or if the installed version isn't found, as after a WordPress release.
		 * Saves the installed version not found on translate.WordPress.org, to not request it again until the cache expires.
		 *
		 * @since 2.2.0
		 *
		 * @param Locale $locale         Locale object.
		 * @param bool   $force_update   True: Force get new stats. False: Use transients.
		 *
		 * @return Core_Project|WP_Error|null   The WordPress core project, null if the installed version isn't on translate.WordPress.org,
		 *                                      or WP_Error if translate.WordPress.org is unavailable.
		 */
		public static function installed_project( $locale, $force_update ) {

			$versions_cached = ! is_null( self::cached_versions() );

			$project = self::installed();

			if ( $versions_cached && ( is_null( $project ) || ( $project instanceof self && ( $force_update || ! $project->stats_cached( $locale ) ) ) ) ) {
				self::refresh_versions();
				$project = self::installed();
			}

			if ( is_null( $project ) ) {
				set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'not_found', (string) get_bloginfo( 'version' ), Utils::transients_expiration() );
			} elseif ( $project instanceof self ) {
				delete_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'not_found' );
			}

			return $project;
		}


		/**
		 * Check if the installed version was not found on translate.WordPress.org, until the cache expires.
		 *
		 * @since 2.2.0
		 *
		 * @return bool   True if the installed version was not found.
		 */
		public static function not_found() {
			return get_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'not_found' ) === (string) get_bloginfo( 'version' );
		}


		/**
		 * Get the version branch of a WordPress version, or of a version project name, without the patch version and the pre-release.
		 *
		 * @since 2.2.0
		 *
		 * @param string $version   WordPress version ( e.g. '7.1.5' or '7.2-RC1' ), or version project name ( e.g. '7.2.x - Development' ).
		 *
		 * @return string|null   Version branch ( e.g. '7.1.x' ), or null if not a version.
		 */
		public static function version_branch( $version ) {

			if ( ! preg_match( '/^(\d+)\.(\d+)(?![\d])/', $version, $matches ) ) {
				return null;
			}

			return $matches[1] . '.' . $matches[2] . '.x';
		}


		/**
		 * Get the cached WordPress core version projects.
		 *
		 * @since 2.2.0
		 *
		 * @return array<string, string>|null   Version projects names, by slug, or null if not cached.
		 */
		public static function cached_versions() {

			$cached = get_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions' );

			if ( ! is_array( $cached ) ) {
				return null;
			}

			// Only the valid names, of a changed or invalid transient.
			$versions = array();

			foreach ( $cached as $slug => $name ) {
				if ( is_string( $name ) ) {
					$versions[ (string) $slug ] = $name;
				}
			}

			return $versions;
		}


		/**
		 * Delete the cached WordPress core version projects, to get them again from translate.WordPress.org, as after a WordPress release.
		 *
		 * @since 2.2.0
		 *
		 * @return void
		 */
		public static function refresh_versions() {
			delete_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions' );
		}


		/**
		 * Get the WordPress core version projects on translate.WordPress.org, cached in a transient.
		 * An empty list isn't cached, as an unexpected response.
		 *
		 * @since 2.2.0
		 *
		 * @return array<string, string>|WP_Error   Version projects names, by slug ( e.g. 'dev' => '7.2.x - Development', '7.1.x' => '7.1.x' ),
		 *                                          or WP_Error if translate.WordPress.org is unavailable.
		 */
		public static function versions() {

			$versions = self::cached_versions();

			if ( ! is_null( $versions ) ) {
				return $versions;
			}

			$response = Translations_API::remote_get( Translations_API::translate_url( 'wp', true ) );

			if ( Translations_API::is_api_unavailable( $response ) ) {
				// Don't cache, to get the versions again on the next request.
				return new WP_Error(
					'translation_stats_api_unavailable',
					__( 'The translation stats couldn\'t be loaded from translate.wordpress.org. Please try again later.', 'translation-stats' ),
					array( 'status' => 503 )
				);
			}

			$versions = self::parse_versions( wp_remote_retrieve_body( $response ) );

			if ( ! empty( $versions ) ) {
				set_transient( TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX . 'versions', $versions, Utils::transients_expiration() );
			}

			return $versions;
		}


		/**
		 * Get the WordPress core version projects from the translate.WordPress.org API response body: its subprojects,
		 * without the other subprojects, as the archive ( e.g. 'archive' or '6.3.x-broken' ).
		 *
		 * @since 2.2.0
		 *
		 * @param string $body   The translate.WordPress.org API response body of the WordPress core project.
		 *
		 * @return array<string, string>   Version projects names, by slug.
		 */
		public static function parse_versions( $body ) {

			$versions = array();

			$project = json_decode( $body );

			if ( ! is_object( $project ) || ! isset( $project->sub_projects ) || ! is_array( $project->sub_projects ) ) {
				return $versions;
			}

			foreach ( $project->sub_projects as $sub_project ) {
				if ( is_object( $sub_project ) && isset( $sub_project->slug, $sub_project->name ) && is_string( $sub_project->slug ) && is_string( $sub_project->name ) && 1 === preg_match( self::VERSION_SLUG_PATTERN, $sub_project->slug ) ) {
					$versions[ $sub_project->slug ] = $sub_project->name;
				}
			}

			return $versions;
		}


		/**
		 * Check if the project is of the installed version, that follows the WordPress updates, or a fixed version project.
		 *
		 * @since 2.2.0
		 *
		 * @return bool   True if the project is of the installed version.
		 */
		public function is_installed() {
			return $this->installed;
		}


		/**
		 * Get the project type.
		 *
		 * @since 2.2.0
		 *
		 * @return string   Project type.
		 */
		public function get_type() {
			return 'wp';
		}


		/**
		 * Get the version project name on translate.WordPress.org.
		 *
		 * @since 2.2.0
		 *
		 * @return string   Version project name ( e.g. '7.2.x - Development' ).
		 */
		public function get_name() {
			return $this->name;
		}


		/**
		 * Get the WordPress core translation subprojects: the version project itself, Administration, Network Admin, and Continents & Cities.
		 *
		 * @since 2.2.0
		 *
		 * @return array<int, array{slug: string, name: string}>   Subprojects.
		 */
		public function get_subprojects() {
			return Translations_API::core_subprojects( $this->name );
		}


		/**
		 * Get the prefix of the WordPress core transients.
		 *
		 * @since 2.2.0
		 *
		 * @return string   Transients prefix.
		 */
		public function transients_prefix() {
			return TRANSLATION_STATS_TRANSIENTS_CORE_PREFIX;
		}
	}
}
