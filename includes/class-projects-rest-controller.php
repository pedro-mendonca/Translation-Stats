<?php
/**
 * Class file for the Translation Stats projects REST API controller.
 *
 * @package Translation_Stats
 *
 * @since 2.0.0
 */

namespace Translation_Stats;

use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // @codeCoverageIgnore
}

if ( ! class_exists( __NAMESPACE__ . '\Projects_REST_Controller' ) ) {

	/**
	 * Class Projects_REST_Controller.
	 *
	 * REST API controller to load the plugins, themes and WordPress core translation stats widget content.
	 */
	class Projects_REST_Controller extends WP_REST_Controller {


		/**
		 * REST API namespace.
		 *
		 * @var string
		 */
		const REST_NAMESPACE = 'translation-stats/v1';

		/**
		 * Capability required to load the translation stats of each project type, to access the screen where they are shown.
		 *
		 * @var array<string, string>
		 */
		const CAPABILITIES = array(
			'plugins' => 'activate_plugins',
			'themes'  => 'switch_themes',
		);

		/**
		 * Capabilities to load the WordPress core translation stats, any of them, as to access the Updates screen where they are shown.
		 *
		 * @var array<int, string>
		 */
		const CORE_CAPABILITIES = array( 'update_core', 'update_plugins', 'update_themes', 'update_languages' );

		/**
		 * Plugins instance, to render the plugins translation stats.
		 *
		 * @var Plugins
		 */
		protected $plugins;

		/**
		 * Themes instance, to render the themes translation stats.
		 *
		 * @var Themes
		 */
		protected $themes;

		/**
		 * WordPress core instance, to render the WordPress core translation stats.
		 *
		 * @var Core
		 */
		protected $core;


		/**
		 * Constructor.
		 *
		 * @since 2.2.0 Added the WordPress core instance.
		 *
		 * @param Plugins   $plugins   Plugins instance, to render the plugins translation stats.
		 * @param Themes    $themes    Themes instance, to render the themes translation stats.
		 * @param Core|null $core      Optional. WordPress core instance, to render the WordPress core translation stats. Defaults to a new instance.
		 */
		public function __construct( $plugins, $themes, $core = null ) {

			$this->plugins   = $plugins;
			$this->themes    = $themes;
			$this->core      = $core ?? new Core();
			$this->namespace = self::REST_NAMESPACE;
			$this->rest_base = '(?P<type>' . implode( '|', array_keys( self::CAPABILITIES ) ) . ')';
		}


		/**
		 * Register the route to load the project translation stats.
		 *
		 * @since 1.4.0   Registered by Plugins::register_rest_routes().
		 * @since 2.0.0   Moved to the REST API controller, for plugins and themes.
		 * @since 2.2.0   Added the WordPress core route, for the installed WordPress version.
		 *
		 * @return void
		 */
		public function register_routes() {

			register_rest_route(
				self::REST_NAMESPACE,
				'/core/stats',
				array(
					array(
						'methods'             => WP_REST_Server::READABLE,
						'callback'            => array( $this, 'get_core_item' ),
						'permission_callback' => array( $this, 'get_core_item_permissions_check' ),
						'args'                => array(
							'force' => array(
								'description' => __( 'Force getting new stats instead of the cached ones.', 'translation-stats' ),
								'type'        => 'boolean',
								'default'     => false,
							),
						),
					),
					'schema' => array( $this, 'get_public_item_schema' ),
				)
			);

			register_rest_route(
				self::REST_NAMESPACE,
				'/' . $this->rest_base . '/(?P<slug>[a-z0-9_-]+)/stats',
				array(
					array(
						'methods'             => WP_REST_Server::READABLE,
						'callback'            => array( $this, 'get_item' ),
						'permission_callback' => array( $this, 'get_item_permissions_check' ),
						'args'                => array(
							'type'  => array(
								'description' => __( 'Project type.', 'translation-stats' ),
								'type'        => 'string',
								'enum'        => array_keys( self::CAPABILITIES ),
							),
							'slug'  => array(
								'description' => __( 'Project slug.', 'translation-stats' ),
								'type'        => 'string',
							),
							'force' => array(
								'description' => __( 'Force getting new stats instead of the cached ones.', 'translation-stats' ),
								'type'        => 'boolean',
								'default'     => false,
							),
						),
					),
					'schema' => array( $this, 'get_public_item_schema' ),
				)
			);
		}


		/**
		 * Check if the user can access the screen where the project translation stats are shown.
		 *
		 * @since 1.4.0   Plugins::rest_permission_check().
		 * @since 2.0.0   Moved to the REST API controller, with the capability of each project type.
		 *
		 * @param WP_REST_Request $request   The REST API request.
		 *
		 * @return true|WP_Error   True if the user can access the projects, otherwise WP_Error.
		 */
		public function get_item_permissions_check( $request ) {

			$type = $request['type'];

			if ( ! is_string( $type ) || ! isset( self::CAPABILITIES[ $type ] ) || ! current_user_can( self::CAPABILITIES[ $type ] ) ) {
				return new WP_Error(
					'rest_forbidden',
					__( 'Sorry, you are not allowed to load these translation stats.', 'translation-stats' ),
					array( 'status' => rest_authorization_required_code() )
				);
			}

			return true;
		}


		/**
		 * Load the project translation stats widget content.
		 *
		 * @since 0.9.4
		 * @since 1.2.0   Renamed from tstats_stats_plugin_widget_content_load() to plugin_widget_content_load().
		 * @since 1.4.0   Use the REST API instead of Ajax, renamed to rest_plugin_widget_content().
		 * @since 2.0.0   Moved to the REST API controller, renamed to get_item(), for plugins and themes.
		 *
		 * @param WP_REST_Request $request   The REST API request.
		 *
		 * @return WP_REST_Response|WP_Error   Response with the widget content HTML, or WP_Error if translate.WordPress.org is unavailable.
		 */
		public function get_item( $request ) {

			$html    = '';
			$percent = null;

			$locale = Translations_API::locale( Utils::translation_language() );

			if ( ! is_null( $locale ) ) {

				$slug  = is_string( $request['slug'] ) ? $request['slug'] : '';
				$force = (bool) $request['force'];

				ob_start();
				if ( 'themes' === $request['type'] ) {
					$result = $this->themes->theme_widget_content_stats( $slug, $locale, $force );
				} else {
					$result = $this->plugins->plugin_widget_content_stats( $slug, $locale, $force );
				}
				$html = (string) ob_get_clean();

				if ( is_wp_error( $result ) ) {
					return $result;
				}

				// The percent translated of the theme, for the theme card badge.
				if ( 'themes' === $request['type'] ) {
					$percent = $this->themes->percent_translated( $slug, $locale );
				}
			}

			return rest_ensure_response(
				array(
					'html'    => $html,
					'percent' => $percent,
				)
			);
		}


		/**
		 * Check if the user can access the Updates screen, where the WordPress core translation stats are shown.
		 *
		 * @since 2.2.0
		 *
		 * @return true|WP_Error   True if the user can access the WordPress core stats, otherwise WP_Error.
		 */
		public function get_core_item_permissions_check() {

			foreach ( self::CORE_CAPABILITIES as $capability ) {
				if ( current_user_can( $capability ) ) {
					return true;
				}
			}

			return new WP_Error(
				'rest_forbidden',
				__( 'Sorry, you are not allowed to load these translation stats.', 'translation-stats' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}


		/**
		 * Load the WordPress core translation stats widget content, of the installed WordPress version.
		 *
		 * @since 2.2.0
		 *
		 * @param WP_REST_Request $request   The REST API request.
		 *
		 * @return WP_REST_Response|WP_Error   Response with the widget content HTML, or WP_Error if translate.WordPress.org is unavailable or the version isn't on it.
		 */
		public function get_core_item( $request ) {

			$html = '';

			$locale = Translations_API::locale( Utils::translation_language() );

			if ( ! is_null( $locale ) ) {

				ob_start();
				$result = $this->core->core_widget_content_stats( $locale, (bool) $request['force'] );
				$html   = (string) ob_get_clean();

				if ( is_wp_error( $result ) ) {
					return $result;
				}
			}

			return rest_ensure_response(
				array(
					'html'    => $html,
					'percent' => null,
				)
			);
		}


		/**
		 * Get the project translation stats response schema.
		 *
		 * @since 2.0.0
		 *
		 * @return array<string, mixed>   Response schema.
		 */
		public function get_item_schema() {

			if ( $this->schema ) {
				return $this->add_additional_fields_schema( $this->schema );
			}

			$this->schema = array(
				'$schema'    => 'http://json-schema.org/draft-04/schema#',
				'title'      => 'translation-stats-project-stats',
				'type'       => 'object',
				'properties' => array(
					'html'    => array(
						'description' => __( 'Translation stats widget content HTML.', 'translation-stats' ),
						'type'        => 'string',
						'context'     => array( 'view' ),
						'readonly'    => true,
					),
					'percent' => array(
						'description' => __( 'Percent translated of the theme, or null for plugins and WordPress core.', 'translation-stats' ),
						'type'        => array( 'integer', 'null' ),
						'context'     => array( 'view' ),
						'readonly'    => true,
					),
				),
			);

			return $this->add_additional_fields_schema( $this->schema );
		}
	}
}
