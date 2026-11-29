/**
 * External dependencies
 */
import { afterEach, describe, expect, it } from 'vitest';

/**
 * Internal dependencies
 */
import {
	initTableSort,
	pageCollator,
	searchTable,
	sortableColumns,
	sortTable,
} from '../../assets/src/js/table-sort';

/**
 * Add a table of projects, with a checkbox column not sortable, and the name, author and version columns.
 *
 * @param {Array<string[]>} rows Name, author and version of each row.
 *
 * @return {HTMLTableElement} The table.
 */
function addTable( rows ) {
	document.body.innerHTML = `<input id="search" type="search"><button type="button" id="reset">Clean</button>
		<table id="projects">
			<thead><tr>
				<td data-sorter="false"><label class="screen-reader-text">Select All</label><input type="checkbox" /></td>
				<th>Name</th>
				<th>Author</th>
				<th>Version</th>
			</tr></thead>
			<tbody>
				${ rows
					.map(
						( row ) =>
							`<tr><th><label class="screen-reader-text">Select Project</label><input type="checkbox" /></th>${ row
								.map( ( cell ) => `<td>${ cell }</td>` )
								.join( '' ) }</tr>`
					)
					.join( '' ) }
			</tbody>
		</table>`;

	return document.getElementById( 'projects' );
}

/**
 * Get the text of a column of the visible rows.
 *
 * @param {HTMLTableElement} table Table.
 * @param {number}           index Column index.
 *
 * @return {string[]} Cells text.
 */
function column( table, index ) {
	return Array.from( table.tBodies[ 0 ].rows )
		.filter( ( row ) => ! row.hidden )
		.map( ( row ) => row.cells[ index ].textContent );
}

/**
 * Get the sort state of the header cells.
 *
 * @param {HTMLTableElement} table Table.
 *
 * @return {Array<string|null>} The aria-sort of each header cell.
 */
function sortState( table ) {
	return Array.from( table.tHead.rows[ 0 ].cells ).map( ( cell ) =>
		cell.getAttribute( 'aria-sort' )
	);
}

const ROWS = [
	[ 'Hello Dolly', 'Matt Mullenweg', '1.7.10' ],
	[ 'akismet', 'Automattic', '5.3' ],
	[ 'Translation Stats', 'Pedro Mendonça', '1.7.2' ],
];

afterEach( () => {
	document.body.innerHTML = '';
	document.documentElement.lang = '';
} );

describe( 'sortableColumns', () => {
	it( 'gets the header cells without data-sorter="false"', () => {
		expect( sortableColumns( addTable( ROWS ) ) ).toEqual( [ 1, 2, 3 ] );
	} );

	it( 'gets none without a header', () => {
		document.body.innerHTML = '<table><tbody></tbody></table>';

		expect( sortableColumns( document.querySelector( 'table' ) ) ).toEqual(
			[]
		);
	} );
} );

describe( 'pageCollator', () => {
	const NAMES = [ 'Zeta', 'Örn', 'Oskar' ];

	it( 'compares in the language of the page', () => {
		document.documentElement.lang = 'sv-SE';
		expect( [ ...NAMES ].sort( pageCollator().compare ) ).toEqual( [
			'Oskar',
			'Zeta',
			'Örn',
		] );

		document.documentElement.lang = 'en-US';
		expect( [ ...NAMES ].sort( pageCollator().compare ) ).toEqual( [
			'Örn',
			'Oskar',
			'Zeta',
		] );
	} );

	it( 'compares in the browser language without a supported page language', () => {
		document.documentElement.lang = 'not a language';

		expect( pageCollator().compare( 'a', 'B' ) ).toBe( -1 );
	} );
} );

describe( 'sortTable', () => {
	it( 'sorts the rows without case, and the numbers in their numeric order', () => {
		const table = addTable( ROWS );

		sortTable( table, 1, true );
		expect( column( table, 1 ) ).toEqual( [
			'akismet',
			'Hello Dolly',
			'Translation Stats',
		] );

		sortTable( table, 3, false );
		expect( column( table, 3 ) ).toEqual( [ '5.3', '1.7.10', '1.7.2' ] );
	} );

	it( 'does nothing without rows', () => {
		document.body.innerHTML =
			'<table><thead><tr><th>Name</th></tr></thead></table>';

		expect( () =>
			sortTable( document.querySelector( 'table' ), 0, true )
		).not.toThrow();
	} );
} );

describe( 'searchTable', () => {
	it( 'shows only the rows with the text in a sortable column, without case', () => {
		const table = addTable( ROWS );

		searchTable( table, ' AUTOMATTIC ' );
		expect( column( table, 1 ) ).toEqual( [ 'akismet' ] );

		// Not in the columns not sortable, as the screen reader labels of the checkboxes.
		searchTable( table, 'select' );
		expect( column( table, 1 ) ).toEqual( [] );

		searchTable( table, '' );
		expect( column( table, 1 ) ).toHaveLength( 3 );
	} );

	it( 'does nothing without rows', () => {
		document.body.innerHTML =
			'<table><thead><tr><th>Name</th></tr></thead></table>';

		expect( () =>
			searchTable( document.querySelector( 'table' ), 'hello' )
		).not.toThrow();
	} );
} );

describe( 'initTableSort', () => {
	/**
	 * Make the table sortable, by the name.
	 *
	 * @return {HTMLTableElement} The table.
	 */
	function init() {
		const table = addTable( ROWS );

		initTableSort( table, {
			column: 1,
			search: document.getElementById( 'search' ),
			reset: document.getElementById( 'reset' ),
		} );

		return table;
	}

	it( 'sorts by the initial column, with the sort state in the sortable header cells', () => {
		const table = init();

		expect( column( table, 1 ) ).toEqual( [
			'akismet',
			'Hello Dolly',
			'Translation Stats',
		] );
		expect( sortState( table ) ).toEqual( [
			null,
			'ascending',
			'none',
			'none',
		] );

		const headers = table.tHead.rows[ 0 ].cells;
		expect( headers[ 0 ].classList.contains( 'tstats-sortable' ) ).toBe(
			false
		);
		expect( headers[ 1 ].classList.contains( 'tstats-sortable' ) ).toBe(
			true
		);
		expect( headers[ 1 ].tabIndex ).toBe( 0 );
	} );

	it( 'sorts by a header cell when clicked, in the reverse order if already sorted by it', () => {
		const table = init();
		const name = table.tHead.rows[ 0 ].cells[ 1 ];
		const author = table.tHead.rows[ 0 ].cells[ 2 ];

		name.focus();
		name.click();

		expect( column( table, 1 ) ).toEqual( [
			'Translation Stats',
			'Hello Dolly',
			'akismet',
		] );
		expect( sortState( table ) ).toEqual( [
			null,
			'descending',
			'none',
			'none',
		] );
		// Without the focus style after clicking.
		expect( document.activeElement ).not.toBe( name );

		author.click();

		expect( column( table, 2 ) ).toEqual( [
			'Automattic',
			'Matt Mullenweg',
			'Pedro Mendonça',
		] );
		expect( sortState( table ) ).toEqual( [
			null,
			'none',
			'ascending',
			'none',
		] );

		// The header cells not sortable don't sort.
		table.tHead.rows[ 0 ].cells[ 0 ].click();
		expect( sortState( table )[ 2 ] ).toBe( 'ascending' );
	} );

	it( 'shows the next sort order of the sortable header cells to screen readers', () => {
		const table = init();
		const headers = table.tHead.rows[ 0 ].cells;
		/**
		 * Get the screen reader hint of a header cell.
		 *
		 * @param {number} index Column index.
		 *
		 * @return {string|null} Hint text, or null without hint.
		 */
		const hint = ( index ) => {
			const span = headers[ index ].querySelector(
				'.screen-reader-text.tstats-sort-hint'
			);
			return span ? span.textContent : null;
		};

		expect( hint( 0 ) ).toBeNull();
		expect( hint( 1 ) ).toBe( 'Sort descending.' );
		expect( hint( 2 ) ).toBe( 'Sort ascending.' );

		headers[ 1 ].click();

		expect( hint( 1 ) ).toBe( 'Sort ascending.' );
		expect(
			headers[ 1 ].querySelectorAll( '.tstats-sort-hint' )
		).toHaveLength( 1 );
	} );

	it( 'sorts with the Enter and Space keys, keeping the focus', () => {
		const table = init();
		const name = table.tHead.rows[ 0 ].cells[ 1 ];
		const key = ( value ) =>
			name.dispatchEvent(
				new window.KeyboardEvent( 'keydown', {
					key: value,
					cancelable: true,
				} )
			);

		name.focus();

		expect( key( 'Enter' ) ).toBe( false );
		expect( name.getAttribute( 'aria-sort' ) ).toBe( 'descending' );

		expect( key( ' ' ) ).toBe( false );
		expect( name.getAttribute( 'aria-sort' ) ).toBe( 'ascending' );

		// Other keys don't sort, and keep their default action.
		expect( key( 'Tab' ) ).toBe( true );
		expect( name.getAttribute( 'aria-sort' ) ).toBe( 'ascending' );
		expect( document.activeElement ).toBe( name );
	} );

	it( 'searches with Enter, without submitting the form', () => {
		const table = init();
		const search = document.getElementById( 'search' );
		const key = ( value ) =>
			search.dispatchEvent(
				new window.KeyboardEvent( 'keydown', {
					key: value,
					cancelable: true,
				} )
			);

		search.value = 'dolly';

		expect( key( 'Enter' ) ).toBe( false );
		expect( column( table, 1 ) ).toEqual( [ 'Hello Dolly' ] );

		// Other keys keep their default action.
		expect( key( 'a' ) ).toBe( true );
	} );

	it( 'searches the text restored by the browser', () => {
		const table = addTable( ROWS );
		const search = document.getElementById( 'search' );
		search.value = 'akismet';

		initTableSort( table, { column: 1, search, reset: null } );

		expect( column( table, 1 ) ).toEqual( [ 'akismet' ] );
	} );

	it( 'searches when typing, and shows all the rows when reset', () => {
		const table = init();
		const search = document.getElementById( 'search' );

		search.value = 'stats';
		search.dispatchEvent( new Event( 'input' ) );

		expect( column( table, 1 ) ).toEqual( [ 'Translation Stats' ] );

		document.getElementById( 'reset' ).click();

		expect( search.value ).toBe( '' );
		expect( column( table, 1 ) ).toHaveLength( 3 );
	} );

	it( 'works without the search field and the reset button', () => {
		const table = addTable( ROWS );

		initTableSort( table, { column: 2, search: null, reset: null } );

		// The reset button only, shows all the rows.
		const other = addTable( ROWS );
		other.tBodies[ 0 ].rows[ 0 ].hidden = true;
		initTableSort( other, {
			column: 1,
			search: null,
			reset: document.getElementById( 'reset' ),
		} );
		document.getElementById( 'reset' ).click();
		expect( column( other, 1 ) ).toHaveLength( 3 );

		expect( column( table, 2 ) ).toEqual( [
			'Automattic',
			'Matt Mullenweg',
			'Pedro Mendonça',
		] );
	} );

	it( 'does nothing without the table', () => {
		expect( () =>
			initTableSort( null, { column: 1, search: null, reset: null } )
		).not.toThrow();
	} );
} );
