<?php
/**
 * Class file for the Translation Stats translate.wordpress.org API.
 *
 * @package Translation_Stats
 *
 * @since 0.8.0
 */

namespace Translation_Stats;

use DateTimeImmutable;
use DateTimeZone;
use WP_Error;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // @codeCoverageIgnore
}

if ( ! class_exists( __NAMESPACE__ . '\Translations_API' ) ) {


	/**
	 * Class Translations_API.
	 */
	class Translations_API {

		/**
		 * The maximum attempts of a translate.WordPress.org API request, with the retries.
		 *
		 * @since 2.2.0
		 *
		 * @var int
		 */
		const API_MAX_ATTEMPTS = 3;

		/**
		 * The maximum seconds to wait for the retries of a translate.WordPress.org API request.
		 *
		 * @since 2.2.0
		 *
		 * @var int
		 */
		const API_MAX_RETRY_TIME = 5;

		/**
		 * Whether to retry the rate limited and unavailable translate.WordPress.org API requests, until the retries fail once in the page load.
		 *
		 * @since 2.2.0
		 *
		 * @var bool
		 */
		private static $api_retry = true;

		/**
		 * Check if plugin is on WordPress.org by checking if ID (from Plugin wp.org info) exists in 'response' or 'no_update' in 'update_plugins' transient.
		 *
		 * @since 0.8.0
		 * @since 1.1.0  Remove method prefix.
		 *
		 * @param string $plugin_file  Plugin ID ( e.g. 'slug/plugin-name.php' ).
		 *
		 * @return bool                Returns 'true' if the plugin exists on WordPress.org.
		 */
		public static function plugin_on_wporg( $plugin_file ) {
			$update_plugins = get_site_transient( 'update_plugins' );

			if ( ! is_object( $update_plugins ) ) {
				return false;
			}

			return ( isset( $update_plugins->response[ $plugin_file ]->id ) || isset( $update_plugins->no_update[ $plugin_file ]->id ) );
		}


		/**
		 * Check if a theme is on WordPress.org, if it exists in 'response' or 'no_update' in the 'update_themes' transient.
		 *
		 * @since 2.0.0
		 *
		 * @param string $theme_slug   Theme slug, its stylesheet directory ( e.g. 'twentytwentyfive' ).
		 *
		 * @return bool   True if the theme exists on WordPress.org.
		 */
		public static function theme_on_wporg( $theme_slug ) {
			$update_themes = get_site_transient( 'update_themes' );

			if ( ! is_object( $update_themes ) ) {
				return false;
			}

			return isset( $update_themes->response[ $theme_slug ] ) || isset( $update_themes->no_update[ $theme_slug ] );
		}


		/**
		 * Get plugin metadata, if the plugin exists on WordPress.org.
		 *
		 * Example:
		 * $plugin_metadata = Translations_API::plugin_metadata( $plugin_file, 'metadata' ) (e.g. 'slug').
		 *
		 * @since 0.8.0
		 * @since 1.1.0  Remove method prefix.
		 *
		 * @param string $plugin_file   Plugin ID ( e.g. 'slug/plugin-name.php' ).
		 * @param string $metadata      Metadata field ( e.g. 'slug' ).
		 *
		 * @return string|null          Returns metadata value from plugin.
		 */
		public static function plugin_metadata( $plugin_file, $metadata ) {
			$update_plugins = get_site_transient( 'update_plugins' );
			// Check if plugin is on WordPress.org.
			if ( ! is_object( $update_plugins ) || ! self::plugin_on_wporg( $plugin_file ) ) {
				// If plugin doesn't have 'slug' key in metadata, get it from its file path.
				if ( 'slug' === $metadata ) {
					return self::get_plugin_slug( $plugin_file );
				}
				return '';
			}
			if ( isset( $update_plugins->response[ $plugin_file ]->$metadata ) ) {
				return $update_plugins->response[ $plugin_file ]->$metadata;
			}
			if ( isset( $update_plugins->no_update[ $plugin_file ]->$metadata ) ) {
				return $update_plugins->no_update[ $plugin_file ]->$metadata;
			}
			return null;
		}


		/**
		 * Get plugin slug from its file path.
		 *
		 * @since 0.9.6
		 * @since 1.1.0  Remove method prefix.
		 *
		 * @param string $plugin_file  Plugin ID ( e.g. 'slug/plugin-name.php' ).
		 *
		 * @return string              Plugin slug.
		 */
		public static function get_plugin_slug( $plugin_file ) {
			if ( false !== strpos( $plugin_file, '/' ) ) {
				$plugin_file_parts = explode( '/', $plugin_file );
			} else {
				$plugin_file_parts = explode( '.', $plugin_file );
			}
			return sanitize_title( $plugin_file_parts[0] );
		}



		/**
		 * Check if the translate.WordPress.org API response is unavailable, without a definitive answer.
		 * Only 200 (found) and 404 (not found) are definitive. Failed requests, rate limits (429) and server errors aren't.
		 *
		 * @since 1.4.0
		 *
		 * @param array|WP_Error $response   The translate.WordPress.org API response.
		 *
		 * @return bool   True if the API is unavailable.
		 */
		public static function is_api_unavailable( $response ) {

			if ( is_wp_error( $response ) ) {
				return true;
			}

			return ! in_array( wp_remote_retrieve_response_code( $response ), array( 200, 404 ), true );
		}


		/**
		 * Get a translate.WordPress.org API URL, and retry if rate limited (429) or unavailable (503), for a few seconds at most.
		 * The failed requests, as timeouts, aren't retried. After the retries fail once, the next requests of the same page load aren't retried.
		 *
		 * Based on the pull request #946 by Koutarou ISHIKAWA (stein2nd).
		 *
		 * @since 2.2.0
		 *
		 * @param string $url   translate.WordPress.org API URL.
		 *
		 * @return array|WP_Error   The translate.WordPress.org API response.
		 */
		public static function remote_get( $url ) {

			$response = wp_remote_get( $url );

			$waited = 0;

			for ( $retry = 1; $retry < self::API_MAX_ATTEMPTS; $retry++ ) {

				if ( ! self::is_api_retryable( $response ) ) {
					break;
				}

				$delay = self::api_retry_delay( $response, $retry );

				// Don't wait longer than the retry time, as the Retry-After of a long rate limit.
				if ( is_null( $delay ) || $waited + $delay > self::API_MAX_RETRY_TIME ) {
					break;
				}

				$waited += $delay;

				/**
				 * Filters the seconds to wait before retrying a translate.WordPress.org API request.
				 * The retry time limit counts the delay before this filter.
				 *
				 * @since 2.2.0
				 *
				 * @param int            $delay      Seconds to wait.
				 * @param int            $retry      Retry number, from 1.
				 * @param array|WP_Error $response   The rate limited or unavailable response.
				 */
				$delay = max( 0, intval( apply_filters( 'translation_stats_api_retry_delay', $delay, $retry, $response ) ) );

				if ( $delay > 0 ) {
					sleep( $delay );
				}

				$response = wp_remote_get( $url );
			}

			// Don't retry the next requests, as the API is still unavailable.
			if ( self::is_api_retryable( $response ) ) {
				self::$api_retry = false;
			}

			return $response;
		}


		/**
		 * Check if the translate.WordPress.org API request can be retried: rate limited (429) or unavailable (503),
		 * unless the retries already failed in this page load.
		 *
		 * @since 2.2.0
		 *
		 * @param array|WP_Error $response   The translate.WordPress.org API response.
		 *
		 * @return bool   True if the request can be retried.
		 */
		public static function is_api_retryable( $response ) {

			if ( ! self::$api_retry || is_wp_error( $response ) ) {
				return false;
			}

			return in_array( wp_remote_retrieve_response_code( $response ), array( 429, 503 ), true );
		}


		/**
		 * Get the seconds to wait before retrying a translate.WordPress.org API request:
		 * the Retry-After header, in seconds or as an HTTP date (e.g. 'Wed, 21 Oct 2026 07:28:00 GMT'), or 1 and 2 seconds.
		 *
		 * @since 2.2.0
		 *
		 * @param array|WP_Error $response   The rate limited or unavailable response.
		 * @param int            $retry      Retry number, from 1.
		 *
		 * @return int|null   Seconds to wait, or null if the request failed or the Retry-After header is invalid.
		 */
		public static function api_retry_delay( $response, $retry ) {

			if ( is_wp_error( $response ) ) {
				return null;
			}

			$retry_after = wp_remote_retrieve_header( $response, 'retry-after' );

			if ( is_array( $retry_after ) ) {
				$retry_after = (string) end( $retry_after );
			}

			$retry_after = trim( $retry_after );

			if ( '' === $retry_after ) {
				return (int) pow( 2, $retry - 1 );
			}

			if ( preg_match( '/^\d+$/', $retry_after ) ) {
				return intval( $retry_after );
			}

			// Only the HTTP date format, as other date formats aren't valid.
			$date = DateTimeImmutable::createFromFormat( 'D, d M Y H:i:s \G\M\T', $retry_after, new DateTimeZone( 'UTC' ) );

			return false === $date ? null : max( 0, $date->getTimestamp() - time() );
		}




		/**
		 * Set the translate.wordpress.org plugins subprojects structure with 'slug' and 'name'.
		 *
		 * @since 0.8.0
		 * @since 1.1.0  Remove method prefix.
		 *
		 * @return array<int, array{slug: string, name: string}>   Returns array of the plugins translation subprojects structure.
		 */
		public static function plugin_subprojects() {
			$subprojects = array(
				array(
					'slug' => 'dev',
					/* translators: Subproject name in translate.wordpress.org, do not translate! */
					'name' => _x( 'Development', 'Subproject name', 'translation-stats' ),
				),
				array(
					'slug' => 'dev-readme',
					/* translators: Subproject name in translate.wordpress.org, do not translate! */
					'name' => _x( 'Development Readme', 'Subproject name', 'translation-stats' ),
				),
				array(
					'slug' => 'stable',
					/* translators: Subproject name in translate.wordpress.org, do not translate! */
					'name' => _x( 'Stable', 'Subproject name', 'translation-stats' ),
				),
				array(
					'slug' => 'stable-readme',
					/* translators: Subproject name in translate.wordpress.org, do not translate! */
					'name' => _x( 'Stable Readme', 'Subproject name', 'translation-stats' ),
				),
			);
			return $subprojects;
		}


		/**
		 * Get the translate.wordpress.org WordPress core subprojects of a version, with 'slug' and 'name'.
		 * The empty slug is the version project itself, with the front end and the shared strings.
		 *
		 * @since 2.2.0
		 *
		 * @param string $name   Name of the version project ( e.g. '7.1.x' ).
		 *
		 * @return array<int, array{slug: string, name: string}>   WordPress core subprojects.
		 */
		public static function core_subprojects( $name ) {
			return array(
				array(
					'slug' => '',
					'name' => $name,
				),
				array(
					'slug' => 'admin',
					/* translators: Subproject name in translate.wordpress.org, do not translate! */
					'name' => _x( 'Administration', 'Subproject name', 'translation-stats' ),
				),
				array(
					'slug' => 'admin/network',
					/* translators: Subproject name in translate.wordpress.org, do not translate! */
					'name' => _x( 'Network Admin', 'Subproject name', 'translation-stats' ),
				),
				array(
					'slug' => 'cc',
					/* translators: Subproject name in translate.wordpress.org, do not translate! */
					'name' => _x( 'Continents & Cities', 'Subproject name', 'translation-stats' ),
				),
			);
		}


		/**
		 * Get the translate site URL.
		 *
		 * Example for WordPress.org plugins URL (normal URL, not API URL):
		 * $url = Translations_API::translate_url( 'plugins', false );
		 *
		 * @since 0.9.0
		 * @since 1.2.0   Renamed from translations_api_url() to translate_url().
		 *                Added 'api' parameter to allow choose 'api' or normal URL.
		 *
		 * @param string $project   Set the project URL you want to get. Defaults to 'plugins'.
		 * @param bool   $api       Set to 'true' to get the API URL. Defaults to false.
		 *
		 * @return string           Returns URL.
		 */
		public static function translate_url( $project = 'plugins', $api = false ) {

			// Set WordPress.org translate site URL.
			$translate_url = 'https://translate.wordpress.org/';

			/**
			 * Filters the translate site URL. Defaults to Translating WordPress.org site.
			 * This allows to override with a private GlotPress install with the same exact WP core structure as https://translate.w.org/projects/wp/
			 * Example: 'https://translate.my-site.com/glotpress/'
			 *
			 * @since 1.2.0
			 */
			$translate_url = apply_filters( 'translation_stats_translate_url', $translate_url );

			// Check if the request is for an API URL.
			if ( true === $api ) {
				// Add the API slug.
				$translate_url .= 'api/';
			}

			// WordPress.org translate known projects slugs.
			$wporg_projects = array(
				'languages' => 'languages/',           // Translating WordPress languages slug (deprecated).
				'wp'        => 'projects/wp/',         // Translating WordPress core slug.
				'plugins'   => 'projects/wp-plugins/', // Translating WordPress plugins slug.
				'themes'    => 'projects/wp-themes/',  // Translating WordPress themes slug.
			);

			// Check if project is one of the known ones.
			if ( array_key_exists( $project, $wporg_projects ) ) {
				// Add project slug to translate URL.
				$translate_url .= $wporg_projects[ $project ];
			}

			return $translate_url;
		}


		/**
		 * Get locale data from wordpress.org and Translation Stats.
		 *
		 * Example:
		 * $locale = Translations_API::locale('pt_PT' );
		 * $locale_english_name = $locale->english_name.
		 *
		 * @since 0.9.0
		 * @since 1.1.0  Use Locale object.
		 *
		 * @param string $wp_locale  Locale ( e.g. 'pt_PT' ).
		 *
		 * @return Locale|null   Return selected Locale object data from Translation Tools and wordpress.org (e.g. 'english_name', 'native_name', 'lang_code_iso_639_1', 'country_code', 'wp_locale', 'slug', etc. ), or null if the Locale doesn't exist.
		 */
		public static function locale( $wp_locale ) {

			// Get wordpress.org Locales.
			$locales = Locales::locales();

			$current_locale = null;

			foreach ( $locales as $locale ) {

				if ( $locale->wp_locale === $wp_locale ) {

					$current_locale = $locale;
					break;

				}
			}

			return $current_locale;
		}
	}
}
