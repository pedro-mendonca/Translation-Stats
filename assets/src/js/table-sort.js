/**
 * Sort and search the settings tables, as the plugins and themes lists.
 *
 * Replaces the tablesorter jQuery plugin: the sortable columns are the header cells without data-sorter="false",
 * with their sort state in aria-sort, and the search shows the rows with the text in any sortable column.
 */

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Get the collator to compare the cells text in the language of the page, as the admin language,
 * with the numbers in their numeric order and without case.
 *
 * @since 2.2.0
 *
 * @return {Intl.Collator} Collator, in the browser language if the page language isn't supported.
 */
export function pageCollator() {
	const options = { numeric: true, sensitivity: 'base' };

	try {
		return new Intl.Collator(
			document.documentElement.lang || undefined,
			options
		);
	} catch {
		return new Intl.Collator( undefined, options );
	}
}

/**
 * Get the text of a row cell.
 *
 * @since 2.2.0
 *
 * @param {HTMLTableRowElement} row    Table row.
 * @param {number}              column Column index.
 *
 * @return {string} Cell text, or empty without the cell.
 */
function cellText( row, column ) {
	const cell = row.cells[ column ];

	return cell ? cell.textContent.trim() : '';
}

/**
 * Get the header cells of a table.
 *
 * @since 2.2.0
 *
 * @param {HTMLTableElement} table Table.
 *
 * @return {HTMLTableCellElement[]} Header cells, or none without a header.
 */
function headerCells( table ) {
	return table.tHead && table.tHead.rows.length
		? Array.from( table.tHead.rows[ 0 ].cells )
		: [];
}

/**
 * Get the indexes of the sortable columns of a table.
 *
 * @since 2.2.0
 *
 * @param {HTMLTableElement} table Table.
 *
 * @return {number[]} Sortable columns indexes.
 */
export function sortableColumns( table ) {
	return headerCells( table )
		.map( ( cell, index ) =>
			'false' === cell.dataset.sorter ? -1 : index
		)
		.filter( ( index ) => index >= 0 );
}

/**
 * Sort the rows of a table by a column, and show the sort state in the header cells.
 *
 * @since 2.2.0
 *
 * @param {HTMLTableElement} table     Table.
 * @param {number}           column    Column index.
 * @param {boolean}          ascending True to sort in ascending order, false in descending order.
 */
export function sortTable( table, column, ascending ) {
	const body = table.tBodies[ 0 ];

	if ( ! body ) {
		return;
	}

	const order = ascending ? 1 : -1;
	const collator = pageCollator();

	Array.from( body.rows )
		.sort(
			( a, b ) =>
				order *
				collator.compare( cellText( a, column ), cellText( b, column ) )
		)
		.forEach( ( row ) => body.appendChild( row ) );

	headerCells( table ).forEach( ( cell, index ) => {
		if ( ! cell.hasAttribute( 'aria-sort' ) ) {
			return;
		}

		let sort = 'none';
		if ( index === column ) {
			sort = ascending ? 'ascending' : 'descending';
		}
		cell.setAttribute( 'aria-sort', sort );
		sortHint( cell, sort );
	} );
}

/**
 * Show the next sort order of a sortable header cell to screen readers, as the WordPress list tables.
 *
 * @since 2.2.0
 *
 * @param {HTMLTableCellElement} header Sortable header cell.
 * @param {string}               sort   Header cell sort state.
 */
function sortHint( header, sort ) {
	let hint = header.querySelector( '.tstats-sort-hint' );

	if ( ! hint ) {
		hint = document.createElement( 'span' );
		hint.className = 'screen-reader-text tstats-sort-hint';
		header.appendChild( hint );
	}

	if ( 'ascending' === sort ) {
		/* translators: Hidden accessibility text. */
		hint.textContent = __( 'Sort descending.', 'translation-stats' );
	} else {
		/* translators: Hidden accessibility text. */
		hint.textContent = __( 'Sort ascending.', 'translation-stats' );
	}
}

/**
 * Show only the rows of a table with the search text in any sortable column, or all the rows without search text.
 *
 * @since 2.2.0
 *
 * @param {HTMLTableElement} table  Table.
 * @param {string}           search Search text.
 */
export function searchTable( table, search ) {
	const query = search.trim().toLocaleLowerCase();
	const columns = sortableColumns( table );

	Array.from( table.tBodies[ 0 ] ? table.tBodies[ 0 ].rows : [] ).forEach(
		( row ) => {
			row.hidden =
				'' !== query &&
				! columns.some( ( column ) =>
					cellText( row, column )
						.toLocaleLowerCase()
						.includes( query )
				);
		}
	);
}

/**
 * Sort a table by a header cell: in ascending order, or in the reverse order if already sorted by it.
 *
 * @since 2.2.0
 *
 * @param {HTMLTableElement}     table  Table.
 * @param {HTMLTableCellElement} header Header cell.
 */
function sortByHeader( table, header ) {
	sortTable(
		table,
		header.cellIndex,
		'ascending' !== header.getAttribute( 'aria-sort' )
	);
}

/**
 * Make a table sortable by its header cells, and searchable, sorted by a column in ascending order.
 *
 * @since 2.2.0
 *
 * @param {HTMLTableElement|null}  table          Table, or null if not in the page.
 * @param {Object}                 options        Options.
 * @param {number}                 options.column Initial sort column index.
 * @param {HTMLInputElement|null}  options.search Search field.
 * @param {HTMLButtonElement|null} options.reset  Search reset button.
 */
export function initTableSort( table, options ) {
	if ( ! table ) {
		return;
	}

	sortableColumns( table ).forEach( ( column ) => {
		const header = headerCells( table )[ column ];

		header.classList.add( 'tstats-sortable' );
		header.tabIndex = 0;
		header.setAttribute( 'aria-sort', 'none' );

		header.addEventListener( 'click', () => {
			sortByHeader( table, header );
			// Without the focus style after clicking, as the keyboard keeps it.
			header.blur();
		} );

		header.addEventListener( 'keydown', ( event ) => {
			if ( 'Enter' === event.key || ' ' === event.key ) {
				event.preventDefault();
				sortByHeader( table, header );
			}
		} );
	} );

	sortTable( table, options.column, true );

	if ( options.search ) {
		const search = options.search;

		search.addEventListener( 'input', () =>
			searchTable( table, search.value )
		);

		// Search with Enter, without submitting the settings form of the field.
		search.addEventListener( 'keydown', ( event ) => {
			if ( 'Enter' === event.key ) {
				event.preventDefault();
				searchTable( table, search.value );
			}
		} );

		// The search text restored by the browser, as after reloading the page.
		searchTable( table, search.value );
	}

	if ( options.reset ) {
		options.reset.addEventListener( 'click', () => {
			if ( options.search ) {
				options.search.value = '';
			}
			searchTable( table, '' );
		} );
	}
}
