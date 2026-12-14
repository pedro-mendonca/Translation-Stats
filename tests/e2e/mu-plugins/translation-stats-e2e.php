<?php
/**
 * Plugin Name: Translation Stats E2E
 * Description: Mocks the WordPress.org APIs used by Translation Stats in the end-to-end tests, for the same results without network requests.
 *
 * @package Translation_Stats
 */

// Without running WP-Cron on the page loads: the tests run the stats loading in the background with WP-CLI, when expected.
if ( ! defined( 'DISABLE_WP_CRON' ) ) {
	define( 'DISABLE_WP_CRON', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant.
}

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
 * The WordPress.org plugins not installed, found in the WordPress.org search, with their stats.
 */
const TRANSLATION_STATS_E2E_REMOTE_PLUGINS = array(
	'remote-plugin' => array(
		'name'  => 'Remote Plugin',
		'stats' => array(
			'dev'           => 20,
			'dev-readme'    => 10,
			'stable'        => 65,
			'stable-readme' => 45,
		),
	),
);

/**
 * The percent translated of the WordPress.org themes: all the installed themes.
 */
const TRANSLATION_STATS_E2E_THEMES_PERCENT = 95;

/**
 * The percent translated of the installed themes with other stats, by theme slug.
 */
const TRANSLATION_STATS_E2E_THEMES = array(
	'twentytwentyfour' => 62,
);

/**
 * The percent translated of the WordPress core subprojects of the installed version, the Development project, by subproject path, empty for the version project.
 * The other version projects are fully translated.
 */
const TRANSLATION_STATS_E2E_CORE = array(
	''              => 88,
	'admin'         => 75,
	'admin/network' => 60,
	'cc'            => 40,
);


/**
 * Get the WordPress core version projects, as in the translate.wordpress.org API: the installed version is the Development project.
 *
 * @return array<int, array<string, string>>   WordPress core version projects.
 */
function translation_stats_e2e_core_versions() {

	preg_match( '/^(\d+)\.(\d+)/', (string) get_bloginfo( 'version' ), $version );

	return array(
		array(
			'slug' => 'dev',
			'name' => $version[1] . '.' . $version[2] . '.x - Development',
		),
		array(
			'slug' => '5.0.x',
			'name' => '5.0.x',
		),
		// Not a version project, as on translate.wordpress.org.
		array(
			'slug' => 'archive',
			'name' => '0 Archive',
		),
	);
}


/**
 * Get the translation sets of a project, as in the translate.wordpress.org API: Portuguese (Portugal), and German, with the rest of the strings translated.
 *
 * @param int $percent   Percent translated in Portuguese (Portugal).
 *
 * @return array<int, array<string, int|string>>   Translation sets.
 */
function translation_stats_e2e_translation_sets( $percent ) {
	return array(
		translation_stats_e2e_translation_set( $percent, 'Portuguese (Portugal)', 'pt', 'pt_PT' ),
		translation_stats_e2e_translation_set( 100 - $percent, 'German', 'de', 'de_DE' ),
	);
}


/**
 * Get a translation set, as in the translate.wordpress.org API.
 *
 * @param int    $percent     Percent translated.
 * @param string $name        Locale name.
 * @param string $locale      GlotPress Locale slug.
 * @param string $wp_locale   WordPress Locale.
 *
 * @return array<string, int|string>   Translation set.
 */
function translation_stats_e2e_translation_set( $percent, $name, $locale, $wp_locale ) {
	return array(
		'name'               => $name,
		'locale'             => $locale,
		'slug'               => 'default',
		'wp_locale'          => $wp_locale,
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
 * @param int                   $code      Response code.
 * @param array                 $body      Response body, encoded as JSON.
 * @param array<string, string> $headers   Response headers, with lowercase names.
 *
 * @return array<string, mixed>   HTTP API response.
 */
function translation_stats_e2e_response( $code, $body, $headers = array() ) {
	return array(
		'headers'  => $headers,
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
 * Get the translate.wordpress.org API error set by the tests, in the translation_stats_e2e_api option:
 * - code and failures: the status code, as 429 (rate limited) or 503 (unavailable), of the first attempts of each request in the page load,
 *   with a Retry-After of 0 seconds, to retry without waiting.
 * - not_found: the project paths not found (404), as wp-plugins/<slug> with its subprojects, or wp-plugins/<slug>/<subproject>.
 *
 * @param string $url   Request URL.
 *
 * @return false|array<string, mixed>   Error response, or false if none.
 */
function translation_stats_e2e_api_error( $url ) {

	// The request attempts in the page load, by URL.
	static $attempts = array();

	if ( ! preg_match( '#^https://translate\.wordpress\.org/api/projects/(.*?)/?$#', $url, $matches ) ) {
		return false;
	}

	$api = get_option( 'translation_stats_e2e_api' );

	if ( ! is_array( $api ) ) {
		return false;
	}

	foreach ( $api['not_found'] ?? array() as $path ) {
		if ( $matches[1] === $path || 0 === strpos( $matches[1], $path . '/' ) ) {
			return translation_stats_e2e_response( 404, array() );
		}
	}

	$attempts[ $url ] = ( $attempts[ $url ] ?? 0 ) + 1;

	if ( ! empty( $api['code'] ) && $attempts[ $url ] <= intval( $api['failures'] ?? 0 ) ) {
		return translation_stats_e2e_response( intval( $api['code'] ), array(), array( 'retry-after' => '0' ) );
	}

	return false;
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

	$error = translation_stats_e2e_api_error( $url );
	if ( false !== $error ) {
		return $error;
	}

	// The WordPress core version projects, and the stats of the installed version subprojects.
	if ( preg_match( '#^https://translate\.wordpress\.org/api/projects/wp/?(?:(dev|5\.0\.x)/?(.*?))?/?$#', $url, $matches ) ) {

		if ( ! isset( $matches[1] ) ) {
			return translation_stats_e2e_response( 200, array( 'sub_projects' => translation_stats_e2e_core_versions() ) );
		}

		if ( isset( TRANSLATION_STATS_E2E_CORE[ $matches[2] ] ) ) {
			return translation_stats_e2e_response( 200, array( 'translation_sets' => translation_stats_e2e_translation_sets( 'dev' === $matches[1] ? TRANSLATION_STATS_E2E_CORE[ $matches[2] ] : 100 ) ) );
		}

		return translation_stats_e2e_response( 404, array() );
	}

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
		$percent = TRANSLATION_STATS_E2E_THEMES[ $slug ] ?? TRANSLATION_STATS_E2E_THEMES_PERCENT;

		return translation_stats_e2e_response( 200, array( 'translation_sets' => translation_stats_e2e_translation_sets( $percent ) ) );
	}

	// The installed and the not installed plugins, by slug.
	$plugins = TRANSLATION_STATS_E2E_REMOTE_PLUGINS;
	foreach ( TRANSLATION_STATS_E2E_PLUGINS as $plugin ) {
		$plugins[ $plugin['slug'] ] = $plugin;
	}

	foreach ( $plugins as $plugin_slug => $plugin ) {

		if ( $plugin_slug !== $slug ) {
			continue;
		}

		// The plugin project, with its subprojects.
		if ( '' === $subproject ) {
			return translation_stats_e2e_response( 200, array( 'sub_projects' => array_keys( $plugin['stats'] ) ) );
		}

		if ( isset( $plugin['stats'][ $subproject ] ) ) {
			return translation_stats_e2e_response( 200, array( 'translation_sets' => translation_stats_e2e_translation_sets( $plugin['stats'][ $subproject ] ) ) );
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
 * Mock the WordPress core update check, with the installed version as the latest, to skip the update check request on the Updates screen.
 *
 * @return object   WordPress core update data.
 */
function translation_stats_e2e_update_core() {

	$version = (string) get_bloginfo( 'version' );

	return (object) array(
		'last_checked'    => time(),
		'version_checked' => $version,
		'updates'         => array(
			(object) array(
				'response'        => 'latest',
				'download'        => '',
				'locale'          => get_locale(),
				'packages'        => (object) array(),
				'current'         => $version,
				'version'         => $version,
				'php_version'     => PHP_VERSION,
				'mysql_version'   => '5.5.5',
				'new_bundled'     => '',
				'partial_version' => '',
			),
		),
		'translations'    => array(),
	);
}
add_filter( 'pre_site_transient_update_core', 'translation_stats_e2e_update_core' );


/**
 * Set the WordPress translations, as the WordPress.org translations API: Portuguese (Portugal) and German.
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
			array(
				'language'     => 'de_DE',
				'version'      => get_bloginfo( 'version' ),
				'updated'      => '2026-01-01 00:00:00',
				'english_name' => 'German',
				'native_name'  => 'Deutsch',
				'package'      => '',
				'iso'          => array(
					1 => 'de',
				),
				'strings'      => array(
					'continue' => 'Weiter',
				),
			),
		),
	);
}
add_filter( 'translations_api', 'translation_stats_e2e_translations_api', 10, 2 );


/**
 * Search the plugins and themes on WordPress.org, as the WordPress.org plugins and themes APIs: the not installed plugins, and no themes.
 *
 * @param false|object|array $result   Result, or false to request it.
 * @param string             $action   API action.
 * @param object             $args     API arguments, as the search.
 *
 * @return false|object|array   Search results, or the request for other actions.
 */
function translation_stats_e2e_projects_api( $result, $action, $args ) {

	if ( 'query_themes' === $action ) {
		return (object) array(
			'info'   => array( 'results' => 0 ),
			'themes' => array(),
		);
	}

	if ( 'query_plugins' !== $action ) {
		return $result;
	}

	$search  = isset( $args->search ) && is_string( $args->search ) ? $args->search : '';
	$plugins = array();

	foreach ( TRANSLATION_STATS_E2E_REMOTE_PLUGINS as $slug => $plugin ) {
		if ( '' === $search || false !== stripos( $plugin['name'], $search ) ) {
			$plugins[] = array(
				'slug' => $slug,
				'name' => $plugin['name'],
			);
		}
	}

	return (object) array(
		'info'    => array( 'results' => count( $plugins ) ),
		'plugins' => $plugins,
	);
}
add_filter( 'plugins_api', 'translation_stats_e2e_projects_api', 10, 3 );
add_filter( 'themes_api', 'translation_stats_e2e_projects_api', 10, 3 );
