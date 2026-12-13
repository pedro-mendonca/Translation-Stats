/**
 * External dependencies
 */
import jQuery from 'jquery';

/**
 * Internal dependencies
 */
import { createQueue, loadWidgetStats } from './stats-widget';

/** @typedef {import('./stats-widget').Queue} Queue */

/**
 * REST API route path of the WordPress core stats, of the installed version.
 *
 * @since 2.2.0
 *
 * @type {string}
 */
export const CORE_STATS_PATH = '/translation-stats/v1/core/stats';

/**
 * Initialize the WordPress core stats widget of the Updates screen: load the stats without cache, and update them on click.
 *
 * @since 2.2.0
 *
 * @param {Queue} queue Queue to add the requests. Defaults to a new queue.
 *
 * @return {boolean} True if the widget was found.
 */
export function initCoreStats( queue = createQueue() ) {
	const widget = jQuery( '#translation-stats-core' );

	if ( ! widget.length ) {
		return false;
	}

	const button = widget.find( 'button.tstats-update-button' );

	button.on( 'click', function () {
		loadWidgetStats( widget, CORE_STATS_PATH, true, queue );
	} );

	// Load the stats without cache, with the placeholder rendered.
	if (
		! widget.find(
			'div.translation-stats-loading.translation-stats-cached'
		).length
	) {
		loadWidgetStats( widget, CORE_STATS_PATH, false, queue );
	}

	// Show the update button, disabled and dimmed while loading the stats without cache.
	button.show();

	return true;
}
