/**
 * The block icon: the plugin logo in one color, the stats bars of a project and of a subproject.
 *
 * The logo is drawn on an 8px grid in 128px, with the bars of 10 by 4 and 4 by 4 cells, 1 cell apart, with rounded corners of half a cell.
 * On the 24px grid of the editor icons, each cell is 2px: the bars and the corners fall on whole pixels.
 * The color follows the editor colors, with currentColor.
 *
 * @since 2.2.1
 */
const icon = (
	<svg
		xmlns="http://www.w3.org/2000/svg"
		viewBox="0 0 24 24"
		fill="currentColor"
		aria-hidden="true"
		focusable="false"
	>
		<path d="M3 3h18a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z" />
		<path d="M3 13h6a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1Z" />
	</svg>
);

export default icon;
