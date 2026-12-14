/**
 * WordPress dependencies
 */
import { __, _x, sprintf } from '@wordpress/i18n';

/**
 * The slug of the WordPress core project of the installed version, that follows the WordPress updates.
 *
 * @since 2.2.0
 *
 * @type {string}
 */
export const INSTALLED_SLUG = 'installed';

/**
 * Get the plugin subprojects on translate.wordpress.org.
 *
 * @since 2.1.0
 *
 * @return {Array<{slug: string, name: string}>} Subprojects.
 */
export function pluginSubprojects() {
	return [
		{
			slug: 'dev',
			name: _x( 'Development', 'Subproject name', 'translation-stats' ),
		},
		{
			slug: 'dev-readme',
			name: _x(
				'Development Readme',
				'Subproject name',
				'translation-stats'
			),
		},
		{
			slug: 'stable',
			name: _x( 'Stable', 'Subproject name', 'translation-stats' ),
		},
		{
			slug: 'stable-readme',
			name: _x( 'Stable Readme', 'Subproject name', 'translation-stats' ),
		},
	];
}

/**
 * Get the subprojects to select of a project type: the plugin subprojects, or the WordPress core subprojects.
 *
 * @since 2.2.0
 *
 * @param {string}                                                           type Project type, 'plugins', 'themes' or 'wp'.
 * @param {{name: string, subprojects: Array<{slug: string, name: string}>}} core Installed WordPress version name and subprojects.
 *
 * @return {Array<{slug: string, name: string}>} Subprojects, empty for the themes.
 */
export function typeSubprojects( type, core ) {
	if ( 'wp' === type ) {
		return core.subprojects;
	}

	return 'plugins' === type ? pluginSubprojects() : [];
}

/**
 * Add or remove a subproject from the selected subprojects, keeping the translate.wordpress.org order.
 *
 * @since 2.1.0
 * @since 2.2.0 Added the subprojects to select, as the WordPress core subprojects.
 *
 * @param {string[]}                            selected    Selected subprojects slugs.
 * @param {string}                              slug        Subproject slug.
 * @param {boolean}                             checked     True to add the subproject, false to remove it.
 * @param {Array<{slug: string, name: string}>} subprojects Subprojects to select. Defaults to the plugin subprojects.
 *
 * @return {string[]} Selected subprojects slugs.
 */
export function toggleSubproject( selected, slug, checked, subprojects ) {
	return ( subprojects || pluginSubprojects() )
		.map( ( subproject ) => subproject.slug )
		.filter( ( subprojectSlug ) =>
			subprojectSlug === slug
				? checked
				: selected.includes( subprojectSlug )
		);
}

/**
 * Get the options of the projects search: the current project, the installed projects, and the projects found on WordPress.org.
 *
 * @since 2.1.0
 *
 * @param {Array<{value: string, label: string}>} installed Installed plugins or themes.
 * @param {Array<{value: string, label: string}>} found     Projects found on WordPress.org.
 * @param {string}                                slug      Current project slug.
 * @param {string}                                name      Current project name.
 *
 * @return {Array<{value: string, label: string}>} Search options, without repeated slugs.
 */
export function searchOptions( installed, found, slug, name ) {
	const options = [ ...installed, ...found ];

	if ( slug && ! options.some( ( option ) => option.value === slug ) ) {
		options.unshift( { value: slug, label: name || slug } );
	}

	return options.filter(
		( option, index ) =>
			options.findIndex( ( other ) => other.value === option.value ) ===
			index
	);
}

/**
 * Get the name to save of the selected project: the WordPress.org name of a project not installed,
 * as the block shows the installed projects name.
 *
 * @since 2.1.0
 *
 * @param {Array<{value: string, label: string}>} installed Installed plugins or themes.
 * @param {Array<{value: string, label: string}>} found     Projects found on WordPress.org.
 * @param {string}                                slug      Selected project slug.
 *
 * @return {string} Project name, or empty for the installed projects.
 */
export function projectName( installed, found, slug ) {
	if ( installed.some( ( project ) => project.value === slug ) ) {
		return '';
	}

	const project = found.find( ( option ) => option.value === slug );

	return project ? project.label : '';
}

/**
 * Get the REST API path of the WordPress.org projects search.
 *
 * @since 2.1.0
 *
 * @param {string} type   Project type, 'plugins' or 'themes'.
 * @param {string} search Search terms.
 *
 * @return {string} REST API path.
 */
export function searchPath( type, search ) {
	return (
		'/translation-stats/v1/block-projects?type=' +
		encodeURIComponent( type ) +
		'&search=' +
		encodeURIComponent( search )
	);
}

/**
 * Delay a function until it stops being called for some time, as when typing.
 *
 * @since 2.1.0
 *
 * @param {(value: string) => void} callback Function to call.
 * @param {number}                  wait     Time to wait, in milliseconds.
 *
 * @return {(value: string) => void} Delayed function.
 */
export function debounce( callback, wait ) {
	let timeout;

	return ( ...args ) => {
		clearTimeout( timeout );
		timeout = setTimeout( () => callback( ...args ), wait );
	};
}

/**
 * Get the REST API request to update the stats of a block from translate.wordpress.org.
 *
 * @since 2.1.0
 *
 * @param {Object}   attributes             Block attributes.
 * @param {string}   attributes.type        Project type, 'plugins' or 'themes'.
 * @param {string}   attributes.slug        Project slug.
 * @param {string}   attributes.language    Language, or empty for the site language.
 * @param {string[]} attributes.subprojects Plugin subprojects slugs.
 *
 * @return {{path: string, method: string, data: Object}} REST API request.
 */
export function updateRequest( attributes ) {
	const request = {
		path: '/translation-stats/v1/block-stats',
		method: 'POST',
	};

	request.data = {
		type: attributes.type,
		slug: attributes.slug,
		language: attributes.language,
		subprojects: attributes.subprojects.join( ',' ),
	};

	return request;
}

/**
 * Spin the icon of a button, as the update button of the admin widgets while updating.
 * Without spinning if the user prefers reduced motion.
 *
 * @since 2.1.0
 *
 * @param {HTMLElement|undefined} button Button with the icon.
 * @param {boolean}               spin   True to spin the icon.
 *
 * @return {(() => void)|undefined} Stop spinning, or undefined if not spinning.
 */
export function spinIcon( button, spin ) {
	const icon = button && button.querySelector( 'svg, .dashicon' );

	if (
		! spin ||
		! icon ||
		! icon.animate ||
		window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
	) {
		return undefined;
	}

	const animation = icon.animate(
		[ { transform: 'rotate(0deg)' }, { transform: 'rotate(360deg)' } ],
		{ duration: 1000, iterations: Infinity }
	);

	return () => animation.cancel();
}

/**
 * Get the project name shown in the block: the block name, the installed plugin or theme name, the installed WordPress version name, or the slug.
 *
 * @since 2.1.1
 * @since 2.2.0 Added the installed WordPress version name.
 *
 * @param {Object}                                attributes      Block attributes.
 * @param {string}                                attributes.type Project type, 'plugins', 'themes' or 'wp'.
 * @param {string}                                attributes.slug Project slug.
 * @param {string}                                attributes.name Project name, or empty for the installed project name.
 * @param {Array<{value: string, label: string}>} installed       Installed plugins or themes.
 * @param {string}                                coreName        Installed WordPress version name.
 *
 * @return {string} Project name.
 */
export function blockProjectName( attributes, installed, coreName ) {
	if ( attributes.name && attributes.name.trim() ) {
		return attributes.name.trim();
	}

	if ( 'wp' === attributes.type ) {
		return INSTALLED_SLUG === attributes.slug
			? coreName
			: sprintf(
					/* translators: %s: WordPress version ( e.g. '7.2' ), or version project name ( e.g. '7.1.x' or '7.2.x - Development' ). */
					__( 'WordPress %s', 'translation-stats' ),
					coreVersionName( attributes.slug || 'dev', installed )
				);
	}

	const project = installed.find(
		( option ) => option.value === attributes.slug
	);

	return project ? project.label : attributes.slug;
}

/**
 * Get the block language: the selected language, or the site language.
 *
 * @since 2.1.1
 *
 * @param {string}                                                            language     Language, or empty for the site language.
 * @param {Array<{value: string, label: string, name: string, slug: string}>} languages    Languages.
 * @param {string}                                                            siteLanguage Site language.
 *
 * @return {{value: string, label: string, name: string, slug: string}|undefined} Language, or undefined if not found.
 */
export function blockLanguage( language, languages, siteLanguage ) {
	const wpLocale = language || siteLanguage;

	return languages.find( ( option ) => option.value === wpLocale );
}

/**
 * Get the translate.wordpress.org URL of the project in a language.
 *
 * @since 2.1.1
 * @since 2.2.0 The WordPress core projects of the language.
 *
 * @param {Object} attributes      Block attributes.
 * @param {string} attributes.type Project type, 'plugins', 'themes' or 'wp'.
 * @param {string} attributes.slug Project slug.
 * @param {string} localeSlug      Language slug on translate.wordpress.org, as 'pt/default'.
 * @param {Array}  versions        WordPress version projects, for the WordPress core projects.
 *
 * @return {string} translate.wordpress.org URL.
 */
export function localeProjectUrl( attributes, localeSlug, versions = [] ) {
	// The WordPress core version project, or the WordPress core projects for the installed version, known in the server render.
	if ( 'wp' === attributes.type ) {
		return (
			'https://translate.wordpress.org/locale/' +
			localeSlug +
			'/wp/' +
			( INSTALLED_SLUG === attributes.slug
				? ''
				: coreVersionSlug( attributes.slug || 'dev', versions ) )
		);
	}

	return (
		'https://translate.wordpress.org/locale/' +
		localeSlug +
		'/wp-' +
		attributes.type +
		'/' +
		attributes.slug
	);
}

/**
 * Get the stats bars of the block placeholder: the selected plugin or WordPress core subprojects, or the theme project, with the project name.
 *
 * @since 2.1.1
 * @since 2.2.0 The WordPress core subprojects, all of them without any selected, as the server render.
 *
 * @param {Object}                              attributes             Block attributes.
 * @param {string}                              attributes.type        Project type, 'plugins', 'themes' or 'wp'.
 * @param {string[]}                            attributes.subprojects Plugin or WordPress core subprojects slugs.
 * @param {string}                              name                   Project name.
 * @param {Array<{slug: string, name: string}>} coreSubprojects        WordPress core subprojects.
 *
 * @return {Array<{slug: string, name: string}>} Stats bars subprojects.
 */
export function placeholderSubprojects( attributes, name, coreSubprojects ) {
	if ( 'wp' === attributes.type ) {
		const core = coreSubprojects || [];
		const selected = core.filter( ( subproject ) =>
			attributes.subprojects.includes( subproject.slug )
		);
		return selected.length ? selected : core;
	}

	if ( 'themes' === attributes.type ) {
		// The theme project bar, with the project name, as the stats placeholder of the server render.
		const project = { slug: '' };
		project.name = name;
		return [ project ];
	}

	return pluginSubprojects().filter( ( subproject ) =>
		attributes.subprojects.includes( subproject.slug )
	);
}

/**
 * Get the name of a WordPress core version project, from the version projects.
 *
 * @since 2.2.0
 *
 * @param {string}                                slug     Version project slug ( e.g. 'dev' or '7.1.x' ).
 * @param {Array<{value: string, label: string}>} versions Version projects.
 *
 * @return {string} Version project name ( e.g. '7.2.x - Development' ), or the slug if not found.
 */
export function coreVersionName( slug, versions ) {
	const version = versions.find(
		( option ) => option.value === coreVersionSlug( slug, versions )
	);

	if ( version ) {
		return version.label;
	}

	return 'dev' === slug ? __( 'Development', 'translation-stats' ) : slug;
}

/**
 * Get the version branch of a WordPress version project name ( e.g. '7.2.x' of '7.2.x - Development' ).
 *
 * @since 2.2.0
 *
 * @param {string} name Version project name.
 *
 * @return {string|null} Version branch, or null if not a version.
 */
export function coreVersionBranch( name ) {
	const matches = /^(\d+)\.(\d+)(?!\d)/.exec( name );

	return matches ? matches[ 1 ] + '.' + matches[ 2 ] + '.x' : null;
}

/**
 * Get the version project slug of a WordPress version: the Development project for the version branch in development,
 * pinned before its version project is created ( e.g. 'dev' for '7.2.x' while 'dev' is '7.2.x - Development' ), as the server render.
 *
 * @since 2.2.0
 *
 * @param {string}                                slug     Version project slug ( e.g. 'dev' or '7.1.x' ).
 * @param {Array<{value: string, label: string}>} versions Version projects.
 *
 * @return {string} Version project slug.
 */
export function coreVersionSlug( slug, versions ) {
	const dev = versions.find( ( option ) => 'dev' === option.value );

	if (
		dev &&
		! versions.some( ( option ) => option.value === slug ) &&
		coreVersionBranch( dev.label ) === slug
	) {
		return 'dev';
	}

	return slug;
}

/**
 * Get the WordPress version options of the block settings: the latest version, the default, the installed version, that follows the WordPress updates,
 * the version branch in development, to pin before its version project is created, and the other version projects.
 *
 * @since 2.2.0
 *
 * @param {Array<{value: string, label: string}>} versions Version projects.
 * @param {string}                                coreName Installed WordPress version name ( e.g. 'WordPress 7.2' ).
 *
 * @return {Array<{value: string, label: string}>} Version options.
 */
export function coreVersionOptions( versions, coreName ) {
	const dev = versions.find( ( option ) => 'dev' === option.value );
	const branch = dev ? coreVersionBranch( dev.label ) : null;
	const pinned =
		branch && ! versions.some( ( option ) => option.value === branch )
			? [ { value: branch, label: branch } ]
			: [];

	return [
		{
			value: 'dev',
			label: sprintf(
				/* translators: %s: Latest WordPress version project name ( e.g. '7.3.x - Development' ). */
				__( 'Latest (%s)', 'translation-stats' ),
				coreVersionName( 'dev', versions )
			),
		},
		{
			value: INSTALLED_SLUG,
			label: sprintf(
				/* translators: %s: Installed WordPress version name ( e.g. 'WordPress 7.2' ). */
				__( 'Installed version (%s)', 'translation-stats' ),
				coreName
			),
		},
		...pinned,
		...versions.filter( ( version ) => 'dev' !== version.value ),
	];
}

/**
 * Get the label of the project search field of a project type.
 *
 * @since 2.2.0
 *
 * @param {string} type Project type, 'plugins', 'themes' or 'wp'.
 *
 * @return {string} Search field label.
 */
export function searchLabel( type ) {
	if ( 'wp' === type ) {
		return __( 'Version', 'translation-stats' );
	}

	return 'themes' === type
		? __( 'Theme', 'translation-stats' )
		: __( 'Plugin', 'translation-stats' );
}

/**
 * Get the help of the project search field of a project type.
 *
 * @since 2.2.0
 *
 * @param {string} type Project type, 'plugins', 'themes' or 'wp'.
 *
 * @return {string} Search field help.
 */
export function searchHelp( type ) {
	if ( 'wp' === type ) {
		return __(
			'The latest version, the installed version, or search the WordPress versions on translate.wordpress.org.',
			'translation-stats'
		);
	}

	return 'themes' === type
		? __(
				'Search the installed themes, or the themes on WordPress.org.',
				'translation-stats'
			)
		: __(
				'Search the installed plugins, or the plugins on WordPress.org.',
				'translation-stats'
			);
}

/**
 * The request of the WordPress version projects, shared by the blocks of the editor.
 *
 * @type {Promise<Array<{value: string, label: string}>>|null}
 */
let coreVersionsRequest = null;

/**
 * Load the WordPress version projects on translate.wordpress.org, once for all the blocks of the editor, or again after a failed request.
 *
 * @since 2.2.0
 *
 * @param {(options: {path: string}) => Promise<Array<{value: string, label: string}>>} fetch The REST API fetch, as apiFetch.
 *
 * @return {Promise<Array<{value: string, label: string}>>} Version projects.
 */
export function loadCoreVersions( fetch ) {
	if ( ! coreVersionsRequest ) {
		coreVersionsRequest = fetch( {
			path: '/translation-stats/v1/block-core-versions',
		} ).catch( ( error ) => {
			coreVersionsRequest = null;
			throw error;
		} );
	}

	return coreVersionsRequest;
}
