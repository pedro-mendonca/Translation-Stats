/**
 * External dependencies
 */
import { afterEach, describe, expect, it, vi } from 'vitest';

/**
 * Internal dependencies
 */
import {
	blockProjectName,
	debounce,
	blockLanguage,
	localeProjectUrl,
	placeholderSubprojects,
	pluginSubprojects,
	projectName,
	searchOptions,
	searchPath,
	spinIcon,
	coreVersionName,
	coreVersionBranch,
	coreVersionOptions,
	coreVersionSlug,
	loadCoreVersions,
	INSTALLED_SLUG,
	searchHelp,
	searchLabel,
	toggleSubproject,
	typeSubprojects,
	updateRequest,
} from '../../assets/src/blocks/stats/utils';

describe( 'pluginSubprojects', () => {
	it( 'lists the plugin subprojects in the translate.wordpress.org order', () => {
		expect(
			pluginSubprojects().map( ( subproject ) => subproject.slug )
		).toEqual( [ 'dev', 'dev-readme', 'stable', 'stable-readme' ] );
	} );
} );

describe( 'toggleSubproject', () => {
	it( 'adds a subproject in the translate.wordpress.org order', () => {
		expect( toggleSubproject( [ 'stable' ], 'dev', true ) ).toEqual( [
			'dev',
			'stable',
		] );
	} );

	it( 'removes a subproject, and unknown subprojects', () => {
		expect(
			toggleSubproject(
				[ 'stable', 'stable-readme', 'unknown' ],
				'stable',
				false
			)
		).toEqual( [ 'stable-readme' ] );
	} );
} );

describe( 'searchOptions', () => {
	const installed = [ { value: 'hello', label: 'Hello Dolly' } ];
	const found = [
		{ value: 'hello', label: 'Hello Dolly from WordPress.org' },
		{ value: 'woocommerce', label: 'WooCommerce' },
	];

	it( 'lists the installed projects and the projects found, without repeated slugs', () => {
		expect( searchOptions( installed, found, 'hello', '' ) ).toEqual( [
			{ value: 'hello', label: 'Hello Dolly' },
			{ value: 'woocommerce', label: 'WooCommerce' },
		] );
	} );

	it( 'adds the current project, with its name or slug', () => {
		expect(
			searchOptions( installed, [], 'akismet', 'Akismet' )[ 0 ]
		).toEqual( { value: 'akismet', label: 'Akismet' } );
		expect( searchOptions( installed, [], 'akismet', '' )[ 0 ] ).toEqual( {
			value: 'akismet',
			label: 'akismet',
		} );
		expect( searchOptions( installed, [], '', '' ) ).toEqual( installed );
	} );
} );

describe( 'projectName', () => {
	const installed = [ { value: 'hello', label: 'Hello Dolly' } ];
	const found = [ { value: 'woocommerce', label: 'WooCommerce' } ];

	it( 'saves the WordPress.org name only for the projects not installed', () => {
		expect( projectName( installed, found, 'woocommerce' ) ).toBe(
			'WooCommerce'
		);
		expect( projectName( installed, found, 'hello' ) ).toBe( '' );
		expect( projectName( installed, found, 'unknown' ) ).toBe( '' );
	} );
} );

describe( 'searchPath', () => {
	it( 'gets the search REST API path, with the encoded search', () => {
		expect( searchPath( 'themes', 'twenty five&x' ) ).toBe(
			'/translation-stats/v1/block-projects?type=themes&search=twenty%20five%26x'
		);
	} );
} );

describe( 'debounce', () => {
	afterEach( () => {
		vi.useRealTimers();
	} );

	it( 'calls the function once, after it stops being called', () => {
		vi.useFakeTimers();
		const callback = vi.fn();
		const delayed = debounce( callback, 500 );

		delayed( 'w' );
		delayed( 'wo' );
		vi.advanceTimersByTime( 400 );
		delayed( 'woo' );
		vi.advanceTimersByTime( 499 );

		expect( callback ).not.toHaveBeenCalled();

		vi.advanceTimersByTime( 1 );

		expect( callback ).toHaveBeenCalledTimes( 1 );
		expect( callback ).toHaveBeenCalledWith( 'woo' );
	} );
} );

describe( 'updateRequest', () => {
	it( 'gets the REST API request to update the block stats', () => {
		expect(
			updateRequest( {
				type: 'plugins',
				slug: 'hello-dolly',
				language: '',
				subprojects: [ 'stable', 'stable-readme' ],
				showName: true,
			} )
		).toEqual( {
			path: '/translation-stats/v1/block-stats',
			method: 'POST',
			data: {
				type: 'plugins',
				slug: 'hello-dolly',
				language: '',
				subprojects: 'stable,stable-readme',
			},
		} );
	} );
} );

describe( 'spinIcon', () => {
	/**
	 * Get a button with an icon that can be animated.
	 *
	 * @return {Object} The button, and the icon animation cancel mock.
	 */
	function button() {
		document.body.innerHTML =
			'<button><svg class="dashicon"></svg></button>';
		const cancel = vi.fn();
		const icon = document.querySelector( 'svg' );
		icon.animate = vi.fn( () => ( { cancel } ) );
		return { element: document.querySelector( 'button' ), icon, cancel };
	}

	afterEach( () => {
		document.body.innerHTML = '';
	} );

	it( 'spins the icon until stopped', () => {
		window.matchMedia = vi.fn( () => ( { matches: false } ) );
		const { element, icon, cancel } = button();

		const stop = spinIcon( element, true );

		expect( icon.animate ).toHaveBeenCalledWith(
			[ { transform: 'rotate(0deg)' }, { transform: 'rotate(360deg)' } ],
			{ duration: 1000, iterations: Infinity }
		);

		stop();

		expect( cancel ).toHaveBeenCalled();
	} );

	it( "doesn't spin when not updating, without the button, or with reduced motion", () => {
		window.matchMedia = vi.fn( () => ( { matches: true } ) );
		const { element, icon } = button();

		expect( spinIcon( element, false ) ).toBeUndefined();
		expect( spinIcon( undefined, true ) ).toBeUndefined();
		expect( spinIcon( element, true ) ).toBeUndefined();
		expect( icon.animate ).not.toHaveBeenCalled();
	} );
} );

describe( 'blockProjectName', () => {
	const installed = [ { value: 'hello-dolly', label: 'Hello Dolly' } ];

	it( 'gets the block name, the installed project name, or the slug', () => {
		expect(
			blockProjectName(
				{ slug: 'hello-dolly', name: ' Dolly ' },
				installed
			)
		).toBe( 'Dolly' );
		expect(
			blockProjectName( { slug: 'hello-dolly', name: ' ' }, installed )
		).toBe( 'Hello Dolly' );
		expect(
			blockProjectName( { slug: 'akismet', name: '' }, installed )
		).toBe( 'akismet' );
	} );
} );

describe( 'blockLanguage', () => {
	const portuguese = {
		value: 'pt_PT',
		label: 'Português (pt_PT)',
		name: 'Português',
		slug: 'pt/default',
	};
	const german = {
		value: 'de_DE',
		label: 'Deutsch (de_DE)',
		name: 'Deutsch',
		slug: 'de/default',
	};

	it( 'gets the block language, or the site language', () => {
		expect(
			blockLanguage( 'de_DE', [ portuguese, german ], 'pt_PT' )
		).toBe( german );
		expect( blockLanguage( '', [ portuguese, german ], 'pt_PT' ) ).toBe(
			portuguese
		);
		expect(
			blockLanguage( '', [ portuguese, german ], 'en_US' )
		).toBeUndefined();
	} );
} );

describe( 'localeProjectUrl', () => {
	it( 'gets the translate.wordpress.org URL of the project in a language', () => {
		expect(
			localeProjectUrl(
				{ type: 'themes', slug: 'twentytwentyfive' },
				'pt/ao90'
			)
		).toBe(
			'https://translate.wordpress.org/locale/pt/ao90/wp-themes/twentytwentyfive'
		);
	} );
} );

describe( 'placeholderSubprojects', () => {
	it( 'gets the selected plugin subprojects, in the translate.wordpress.org order', () => {
		expect(
			placeholderSubprojects(
				{
					type: 'plugins',
					subprojects: [ 'stable-readme', 'dev' ],
				},
				'Hello Dolly'
			).map( ( subproject ) => subproject.slug )
		).toEqual( [ 'dev', 'stable-readme' ] );
	} );

	it( 'gets the theme project, with the project name', () => {
		expect(
			placeholderSubprojects(
				{ type: 'themes', subprojects: [ 'stable' ] },
				'Twenty Twenty-Five'
			)
		).toEqual( [ { slug: '', name: 'Twenty Twenty-Five' } ] );
	} );
} );

const core = {
	name: 'WordPress 7.2',
	subprojects: [
		{ slug: '', name: 'WordPress 7.2' },
		{ slug: 'admin', name: 'Administration' },
		{ slug: 'admin/network', name: 'Network Admin' },
		{ slug: 'cc', name: 'Continents & Cities' },
	],
};

describe( 'WordPress core project', () => {
	it( 'gets the subprojects to select of each project type', () => {
		expect( typeSubprojects( 'wp', core ) ).toBe( core.subprojects );
		expect(
			typeSubprojects( 'plugins', core ).map(
				( subproject ) => subproject.slug
			)
		).toEqual( [ 'dev', 'dev-readme', 'stable', 'stable-readme' ] );
		expect( typeSubprojects( 'themes', core ) ).toEqual( [] );
	} );

	it( 'toggles the WordPress core subprojects, in the translate.wordpress.org order', () => {
		expect(
			toggleSubproject( [ 'cc' ], '', true, core.subprojects )
		).toEqual( [ '', 'cc' ] );
		expect(
			toggleSubproject(
				[ '', 'admin', 'admin/network', 'cc' ],
				'admin/network',
				false,
				core.subprojects
			)
		).toEqual( [ '', 'admin', 'cc' ] );
	} );

	it( 'gets the installed WordPress version name, or the block name', () => {
		expect(
			blockProjectName(
				{ type: 'wp', slug: 'installed', name: '' },
				[],
				core.name
			)
		).toBe( 'WordPress 7.2' );
		expect(
			blockProjectName(
				{ type: 'wp', slug: '', name: ' My site ' },
				[],
				core.name
			)
		).toBe( 'My site' );
	} );

	it( 'gets the translate.wordpress.org URL of the WordPress core projects in a language, for the installed version', () => {
		expect(
			localeProjectUrl( { type: 'wp', slug: 'installed' }, 'pt/default' )
		).toBe( 'https://translate.wordpress.org/locale/pt/default/wp/' );
	} );

	it( 'defaults to the latest WordPress version project', () => {
		const versions = [ { value: 'dev', label: '7.3.x - Development' } ];

		expect(
			localeProjectUrl( { type: 'wp', slug: '' }, 'pt/default' )
		).toBe( 'https://translate.wordpress.org/locale/pt/default/wp/dev' );
		expect(
			blockProjectName(
				{ type: 'wp', slug: '', name: '' },
				versions,
				core.name
			)
		).toBe( 'WordPress 7.3.x - Development' );

		// Until the version projects load.
		expect(
			blockProjectName(
				{ type: 'wp', slug: '', name: '' },
				[],
				core.name
			)
		).toBe( 'WordPress Development' );
	} );

	it( 'lists the latest and the installed versions first in the WordPress version options', () => {
		const versions = [
			{ value: 'dev', label: '7.3.x - Development' },
			{ value: '7.2.x', label: '7.2.x' },
		];

		expect( coreVersionOptions( versions, 'WordPress 7.2' ) ).toEqual( [
			{ value: 'dev', label: 'Latest (7.3.x - Development)' },
			{
				value: INSTALLED_SLUG,
				label: 'Installed version (WordPress 7.2)',
			},
			{ value: '7.3.x', label: '7.3.x' },
			{ value: '7.2.x', label: '7.2.x' },
		] );

		// Until the version projects load.
		expect( coreVersionOptions( [], 'WordPress 7.2' )[ 0 ].label ).toBe(
			'Latest (Development)'
		);
	} );

	it( 'gets the translate.wordpress.org URL of a WordPress version project in a language', () => {
		expect(
			localeProjectUrl( { type: 'wp', slug: '7.1.x' }, 'pt/default' )
		).toBe( 'https://translate.wordpress.org/locale/pt/default/wp/7.1.x' );
	} );

	it( 'gets the WordPress version project name, or the block name', () => {
		const versions = [
			{ value: 'dev', label: '7.2.x - Development' },
			{ value: '7.1.x', label: '7.1.x' },
		];

		expect( coreVersionName( 'dev', versions ) ).toBe(
			'7.2.x - Development'
		);
		expect( coreVersionName( '6.9.x', versions ) ).toBe( '6.9.x' );
		expect(
			blockProjectName(
				{ type: 'wp', slug: 'dev', name: '' },
				versions,
				core.name
			)
		).toBe( 'WordPress 7.2.x - Development' );
	} );

	it( 'pins the version branch in development, before its version project is created', () => {
		const versions = [
			{ value: 'dev', label: '7.2.x - Development' },
			{ value: '7.1.x', label: '7.1.x' },
		];

		expect( coreVersionBranch( '7.2.x - Development' ) ).toBe( '7.2.x' );
		expect( coreVersionBranch( 'Development' ) ).toBeNull();
		expect(
			coreVersionOptions( versions, 'WordPress 7.2' ).map(
				( option ) => option.value
			)
		).toEqual( [ 'dev', INSTALLED_SLUG, '7.2.x', '7.1.x' ] );
		expect( coreVersionSlug( '7.2.x', versions ) ).toBe( 'dev' );
		expect( coreVersionSlug( '7.1.x', versions ) ).toBe( '7.1.x' );
		expect(
			blockProjectName(
				{ type: 'wp', slug: '7.2.x', name: '' },
				versions,
				core.name
			)
		).toBe( 'WordPress 7.2.x - Development' );
		expect(
			localeProjectUrl(
				{ type: 'wp', slug: '7.2.x' },
				'pt/default',
				versions
			)
		).toBe( 'https://translate.wordpress.org/locale/pt/default/wp/dev' );

		// After the release of the next version, its version project.
		const released = [
			{ value: 'dev', label: '7.3.x - Development' },
			{ value: '7.2.x', label: '7.2.x' },
			{ value: '7.1.x', label: '7.1.x' },
		];

		expect(
			coreVersionOptions( released, 'WordPress 7.2' ).map(
				( option ) => option.value
			)
		).toEqual( [ 'dev', INSTALLED_SLUG, '7.3.x', '7.2.x', '7.1.x' ] );
		expect(
			localeProjectUrl(
				{ type: 'wp', slug: '7.2.x' },
				'pt/default',
				released
			)
		).toBe( 'https://translate.wordpress.org/locale/pt/default/wp/7.2.x' );
	} );

	it( 'loads the WordPress version projects once for all the blocks, or again after a failed request', async () => {
		const versions = [ { value: 'dev', label: '7.2.x - Development' } ];
		const failing = vi.fn().mockRejectedValue( new Error( 'Offline' ) );

		await expect( loadCoreVersions( failing ) ).rejects.toThrow(
			'Offline'
		);

		const fetch = vi.fn().mockResolvedValue( versions );

		expect( await loadCoreVersions( fetch ) ).toBe( versions );
		expect( await loadCoreVersions( fetch ) ).toBe( versions );
		expect( fetch ).toHaveBeenCalledTimes( 1 );
		expect( fetch ).toHaveBeenCalledWith( {
			path: '/translation-stats/v1/block-core-versions',
		} );
	} );

	it( 'gets the search field label and help of each project type', () => {
		expect( searchLabel( 'wp' ) ).toBe( 'Version' );
		expect( searchLabel( 'themes' ) ).toBe( 'Theme' );
		expect( searchLabel( 'plugins' ) ).toBe( 'Plugin' );
		expect( searchHelp( 'wp' ) ).toContain( 'The latest version' );
		expect( searchHelp( 'themes' ) ).toContain( 'themes' );
		expect( searchHelp( 'plugins' ) ).toContain( 'plugins' );
	} );

	it( 'gets the selected WordPress core subprojects, or all of them without any selected', () => {
		expect(
			placeholderSubprojects(
				{ type: 'wp', subprojects: [ 'cc', '' ] },
				'WordPress 7.2',
				core.subprojects
			).map( ( subproject ) => subproject.slug )
		).toEqual( [ '', 'cc' ] );
		expect(
			placeholderSubprojects(
				{ type: 'wp', subprojects: [ 'stable' ] },
				'WordPress 7.2',
				core.subprojects
			)
		).toBe( core.subprojects );
	} );
} );
