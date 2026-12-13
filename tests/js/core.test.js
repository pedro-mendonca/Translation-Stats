/**
 * External dependencies
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import jQuery from 'jquery';

/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';

/**
 * Internal dependencies
 */
import { CORE_STATS_PATH, initCoreStats } from '../../assets/src/js/core';
import { createQueue } from '../../assets/src/js/stats-widget';

vi.mock( '@wordpress/api-fetch', () => ( { default: vi.fn() } ) );

/**
 * Add the WordPress core stats widget to the Updates screen.
 *
 * @param {Object}  options        Options.
 * @param {boolean} options.cached Whether the stats are cached and rendered.
 *
 * @return {Object} The widget, as a jQuery object.
 */
function addWidget( { cached = false } = {} ) {
	document.body.insertAdjacentHTML(
		'beforeend',
		`<div class="wrap"><h2>WordPress translation</h2><div id="translation-stats-core" class="translation-stats-core">
			<div class="translation-stats-title"><p>
				<span class="tstats-update-link">
					<span class="tstats-update-status" aria-live="polite"></span>
					<button class="tstats-update-button" type="button" style="display: none;"></button>
				</span>
			</p></div>
			<div class="translation-stats-content">
				<div class="content">${ cached ? '<div class="translation-stats-content-stats">Cached stats</div>' : '<div class="translation-stats-placeholder">Placeholder</div>' }</div>
				<div class="notice notice-warning translation-stats-loading hidden${ cached ? ' translation-stats-cached' : '' }"><p></p></div>
			</div>
		</div></div>`
	);

	return jQuery( '#translation-stats-core' );
}

/**
 * Wait for the queued requests and their callbacks.
 */
async function flush() {
	for ( let tick = 0; tick < 10; tick++ ) {
		await new Promise( ( resolve ) => setTimeout( resolve, 0 ) );
	}
}

afterEach( () => {
	document.body.innerHTML = '';
	vi.clearAllMocks();
} );

describe( 'initCoreStats', () => {
	it( 'does nothing without the widget', () => {
		expect( initCoreStats( createQueue() ) ).toBe( false );
		expect( apiFetch ).not.toHaveBeenCalled();
	} );

	it( 'loads the stats without cache, and shows the update button', async () => {
		apiFetch.mockResolvedValue( {
			html: '<div>Core stats</div>',
			percent: null,
		} );

		const widget = addWidget();

		expect( initCoreStats( createQueue() ) ).toBe( true );
		expect(
			widget.find( 'button.tstats-update-button' ).css( 'display' )
		).not.toBe( 'none' );

		await flush();

		expect( apiFetch ).toHaveBeenCalledTimes( 1 );
		expect( apiFetch ).toHaveBeenCalledWith( { path: CORE_STATS_PATH } );
		expect( widget.find( 'div.content' ).html() ).toBe(
			'<div>Core stats</div>'
		);
	} );

	it( 'shows the cached stats, and updates them on click', async () => {
		apiFetch.mockResolvedValue( {
			html: '<div>New stats</div>',
			percent: null,
		} );

		const widget = addWidget( { cached: true } );

		initCoreStats( createQueue() );

		await flush();

		expect( apiFetch ).not.toHaveBeenCalled();
		expect( widget.find( 'div.content' ).text() ).toBe( 'Cached stats' );

		widget.find( 'button.tstats-update-button' ).trigger( 'click' );

		await flush();

		expect( apiFetch ).toHaveBeenCalledWith( {
			path: CORE_STATS_PATH + '?force=true',
		} );
		expect( widget.find( 'div.content' ).html() ).toBe(
			'<div>New stats</div>'
		);
	} );

	it( 'shows the REST API error, as the version not found on translate.wordpress.org', async () => {
		apiFetch.mockRejectedValue( {
			code: 'translation_stats_core_not_found',
			message:
				'WordPress 7.3 translation project not found on translate.wordpress.org.',
		} );

		const widget = addWidget();

		initCoreStats( createQueue() );

		await flush();

		const notice = widget.find( 'div.notice.translation-stats-loading' );

		expect( notice.hasClass( 'notice-error' ) ).toBe( true );
		expect( notice.find( 'p' ).text() ).toBe(
			'WordPress 7.3 translation project not found on translate.wordpress.org.'
		);
		expect( widget.find( 'div.content' ).text() ).toBe( 'Placeholder' );
	} );
} );
