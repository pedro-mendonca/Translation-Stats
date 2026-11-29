<?php
/**
 * Plugin Name: Translation Stats E2E
 * Description: Mocks the WordPress.org APIs used by Translation Stats in the end-to-end tests, for the same results without network requests.
 *
 * @package Translation_Stats
 */

/**
 * The WordPress.org plugins, by plugin file, with their translate.wordpress.org stats: percent translated by subproject.
 */
const TRANSLATION_STATS_E2E_PLUGINS = array(
	'example-plugin/example-plugin.php' => array(
		'slug'  => 'example-plugin',
		'stats' => array(
			'dev'           => 80,
			'dev-readme'    => 60,
			'stable'        => 100,
			'stable-readme' => 90,
		),
	),
	'hello.php'                         => array(
		'slug'  => 'hello-dolly',
		'stats' => array(
			'dev'           => 50,
			'dev-readme'    => 40,
			'stable'        => 70,
			'stable-readme' => 30,
		),
	),
);

/**
 * The percent translated of the WordPress.org themes: all the installed themes.
 */
const TRANSLATION_STATS_E2E_THEMES_PERCENT = 95;


/**
 * Get the translation set of the Portuguese (Portugal) Locale, as in the translate.wordpress.org API.
 *
 * @param int $percent   Percent translated.
 *
 * @return array<string, int|string>   Translation set.
 */
function translation_stats_e2e_translation_set( $percent ) {
	return array(
		'name'               => 'Portuguese (Portugal)',
		'locale'             => 'pt',
		'slug'               => 'default',
		'wp_locale'          => 'pt_PT',
		'current_count'      => $percent,
		'untranslated_count' => 100 - $percent,
		'waiting_count'      => 0,
		'fuzzy_count'        => 0,
		'percent_translated' => $percent,
	);
}


/**
 * Get a mocked HTTP API response.
 *
 * @param int   $code   Response code.
 * @param array $body   Response body, encoded as JSON.
 *
 * @return array<string, mixed>   HTTP API response.
 */
function translation_stats_e2e_response( $code, $body ) {
	return array(
		'headers'  => array(),
		'body'     => (string) wp_json_encode( $body ),
		'response' => array(
			'code'    => $code,
			'message' => get_status_header_desc( $code ),
		),
		'cookies'  => array(),
		'filename' => null,
	);
}


/**
 * Mock the translate.wordpress.org API, and block the other WordPress.org requests.
 *
 * @param false|array|WP_Error $preempt   Response to return instead of the request.
 * @param array                $args      Request arguments.
 * @param string               $url       Request URL.
 *
 * @return false|array|WP_Error   Mocked response, or the request for other sites.
 */
function translation_stats_e2e_http( $preempt, $args, $url ) {

	if ( ! preg_match( '#^https://translate\.wordpress\.org/api/projects/wp-(plugins|themes)/([^/]+)/?([^/]*)/?$#', $url, $matches ) ) {

		// Without the WordPress.org requests, as the update checks: the tests don't depend on the network.
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		if ( 'wordpress.org' === $host || '.wordpress.org' === substr( $host, -14 ) ) {
			return new WP_Error( 'translation_stats_e2e_offline', 'WordPress.org requests are blocked in the end-to-end tests.' );
		}

		return $preempt;
	}

	list( , $type, $slug, $subproject ) = $matches;

	if ( 'themes' === $type ) {
		if ( ! wp_get_theme( $slug )->exists() ) {
			return translation_stats_e2e_response( 404, array() );
		}

		// The theme stats are in the project.
		return translation_stats_e2e_response( 200, array( 'translation_sets' => array( translation_stats_e2e_translation_set( TRANSLATION_STATS_E2E_THEMES_PERCENT ) ) ) );
	}

	foreach ( TRANSLATION_STATS_E2E_PLUGINS as $plugin ) {

		if ( $plugin['slug'] !== $slug ) {
			continue;
		}

		// The plugin project, with its subprojects.
		if ( '' === $subproject ) {
			return translation_stats_e2e_response( 200, array( 'sub_projects' => array_keys( $plugin['stats'] ) ) );
		}

		if ( isset( $plugin['stats'][ $subproject ] ) ) {
			return translation_stats_e2e_response( 200, array( 'translation_sets' => array( translation_stats_e2e_translation_set( $plugin['stats'][ $subproject ] ) ) ) );
		}
	}

	return translation_stats_e2e_response( 404, array() );
}
add_filter( 'pre_http_request', 'translation_stats_e2e_http', 10, 3 );


/**
 * Set the plugins on WordPress.org, without updates, as the plugins update check.
 *
 * @return object   The update_plugins site transient.
 */
function translation_stats_e2e_update_plugins() {

	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	// The installed plugins versions, checked to skip the update check request.
	$checked = wp_list_pluck( get_plugins(), 'Version' );

	$no_update = array();

	foreach ( TRANSLATION_STATS_E2E_PLUGINS as $plugin_file => $plugin ) {
		$no_update[ $plugin_file ] = (object) array(
			'id'     => 'w.org/plugins/' . $plugin['slug'],
			'slug'   => $plugin['slug'],
			'plugin' => $plugin_file,
		);
	}

	return (object) array(
		'last_checked' => time(),
		'checked'      => $checked,
		'response'     => array(),
		'translations' => array(),
		'no_update'    => $no_update,
	);
}
add_filter( 'pre_site_transient_update_plugins', 'translation_stats_e2e_update_plugins' );


/**
 * Set all the installed themes on WordPress.org, without updates, as the themes update check.
 *
 * @return object   The update_themes site transient.
 */
function translation_stats_e2e_update_themes() {

	$checked   = array();
	$no_update = array();

	foreach ( wp_get_themes() as $stylesheet => $theme ) {
		// The installed themes versions, checked to skip the update check request.
		$checked[ $stylesheet ]   = $theme->get( 'Version' );
		$no_update[ $stylesheet ] = array(
			'theme' => $stylesheet,
		);
	}

	return (object) array(
		'last_checked' => time(),
		'checked'      => $checked,
		'response'     => array(),
		'translations' => array(),
		'no_update'    => $no_update,
	);
}
add_filter( 'pre_site_transient_update_themes', 'translation_stats_e2e_update_themes' );


/**
 * Set the WordPress translations, as the WordPress.org translations API: Portuguese (Portugal).
 *
 * @param false|array $result   Translations, or false to request them.
 * @param string      $type     Type of translations.
 *
 * @return false|array   The translations of WordPress, or the request for other types.
 */
function translation_stats_e2e_translations_api( $result, $type ) {

	if ( 'core' !== $type ) {
		return $result;
	}

	return array(
		'translations' => array(
			array(
				'language'     => 'pt_PT',
				'version'      => get_bloginfo( 'version' ),
				'updated'      => '2026-01-01 00:00:00',
				'english_name' => 'Portuguese (Portugal)',
				'native_name'  => 'Português',
				'package'      => '',
				'iso'          => array(
					1 => 'pt',
				),
				'strings'      => array(
					'continue' => 'Continuar',
				),
			),
		),
	);
}
add_filter( 'translations_api', 'translation_stats_e2e_translations_api', 10, 2 );
