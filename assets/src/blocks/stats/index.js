/**
 * WordPress dependencies
 */
import { registerBlockType } from '@wordpress/blocks';

/**
 * Internal dependencies
 */
import metadata from './block.json';
import Edit from './edit';
import icon from './icon';
import './style.scss';

registerBlockType( metadata.name, {
	icon,
	edit: Edit,
} );
