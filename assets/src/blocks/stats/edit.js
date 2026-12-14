/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import {
	BlockControls,
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	CheckboxControl,
	ComboboxControl,
	Notice,
	PanelBody,
	Placeholder,
	SelectControl,
	TextControl,
	ToggleControl,
	ToolbarButton,
	ToolbarGroup,
} from '@wordpress/components';
import { useEffect, useMemo, useRef, useState } from '@wordpress/element';
import ServerSideRender from '@wordpress/server-side-render';

/**
 * Internal dependencies
 */
import data from './editor-data';
import BlockPlaceholder from './placeholder';
import icon from './icon';
import { watchBlocks } from './refresh';
import {
	debounce,
	projectName,
	searchOptions,
	coreVersionOptions,
	loadCoreVersions,
	searchHelp,
	searchLabel,
	searchPath,
	spinIcon,
	toggleSubproject,
	typeSubprojects,
	updateRequest,
} from './utils';

/**
 * Edit the Translation Stats block, with a server side rendered preview.
 *
 * @since 2.1.0
 *
 * @param {Object}                       props               Block props.
 * @param {Object}                       props.attributes    Block attributes.
 * @param {(attributes: Object) => void} props.setAttributes Set the block attributes.
 *
 * @return {Element} Block edit element.
 */
export default function Edit( { attributes, setAttributes } ) {
	const type = attributes.type;
	const slug = attributes.slug;
	const name = attributes.name;
	const language = attributes.language;
	const subprojects = attributes.subprojects;
	const showName = attributes.showName;
	const showTitle = attributes.showTitle;
	const showCounts = attributes.showCounts;

	const projects = 'themes' === type ? data.themes : data.plugins;

	// The WordPress core project is the latest version without slug, a version project, or the installed version.
	const isCore = 'wp' === type;
	const hasProject = isCore || !! slug;
	const selectable = typeSubprojects( type, data.core );

	// Projects found on WordPress.org.
	const [ found, setFound ] = useState( [] );

	// WordPress core version projects on translate.wordpress.org, the cached ones until loaded.
	const [ versions, setVersions ] = useState( data.core.versions );
	useEffect( () => {
		if ( ! isCore ) {
			return;
		}
		loadCoreVersions( apiFetch )
			.then( ( loaded ) => {
				// Also for the stats placeholder, with the version project name.
				data.core.versions = loaded;
				setVersions( loaded );
			} )
			.catch( () => {} );
	}, [ isCore ] );

	// Updating the stats from translate.wordpress.org, the updates count to render the preview again, and the update error.
	const [ updating, setUpdating ] = useState( false );
	const [ updates, setUpdates ] = useState( 0 );
	const [ updateError, setUpdateError ] = useState( '' );

	// Show the stats loading in the background as soon as they are cached, as in the frontend.
	const preview = useRef();
	useEffect(
		() => watchBlocks( preview.current, { attempts: 100 } ),
		[ type, slug ]
	);

	// Spin the update button icon while updating, as the admin widgets update button.
	const updateButton = useRef();
	useEffect( () => spinIcon( updateButton.current, updating ), [ updating ] );

	// Update the stats, as the update button of the admin widgets.
	const update = () => {
		setUpdating( true );
		setUpdateError( '' );
		apiFetch( updateRequest( attributes ) )
			.then( () => setUpdates( updates + 1 ) )
			.catch( ( error ) =>
				setUpdateError(
					( error && error.message ) ||
						__(
							'An error occurred while updating.',
							'translation-stats'
						)
				)
			)
			.finally( () => setUpdating( false ) );
	};

	// Search WordPress.org when the typing stops, from 2 characters.
	const search = useMemo(
		() =>
			debounce( ( value ) => {
				if ( value.trim().length < 2 ) {
					return;
				}
				apiFetch( { path: searchPath( type, value.trim() ) } )
					.then( setFound )
					.catch( () => setFound( [] ) );
			}, 500 ),
		[ type ]
	);

	return (
		<div { ...useBlockProps() }>
			{ hasProject && (
				<BlockControls>
					<ToolbarGroup>
						<ToolbarButton
							icon="update"
							label={ __(
								'Update translation stats',
								'translation-stats'
							) }
							ref={ updateButton }
							disabled={ updating }
							onClick={ update }
						/>
					</ToolbarGroup>
				</BlockControls>
			) }
			<InspectorControls>
				<PanelBody title={ __( 'Project', 'translation-stats' ) }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Type', 'translation-stats' ) }
						value={ type }
						options={ [
							{
								value: 'plugins',
								label: __( 'Plugin', 'translation-stats' ),
							},
							{
								value: 'themes',
								label: __( 'Theme', 'translation-stats' ),
							},
							{
								value: 'wp',
								label: __( 'WordPress', 'translation-stats' ),
							},
						] }
						onChange={ ( value ) => {
							const changed = {
								type: value,
								slug: '',
								name: '',
							};
							// All the WordPress core subprojects, and the plugins default subprojects when changing from WordPress.
							if ( 'wp' === value ) {
								changed.subprojects = data.core.subprojects.map(
									( subproject ) => subproject.slug
								);
							} else if ( isCore ) {
								changed.subprojects = [
									'stable',
									'stable-readme',
								];
							}
							setFound( [] );
							setAttributes( changed );
						} }
						help={
							isCore
								? __(
										'The translation stats of WordPress: the latest version, a version on translate.wordpress.org, or the installed version.',
										'translation-stats'
									)
								: undefined
						}
					/>
					{ /* With the space below of the other fields, as the search field has none. */ }
					<div style={ { marginBottom: '24px' } }>
						<ComboboxControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ searchLabel( type ) }
							help={ searchHelp( type ) }
							value={ isCore ? slug || 'dev' : slug }
							options={
								isCore
									? searchOptions(
											coreVersionOptions(
												versions,
												data.core.name
											),
											[],
											slug,
											''
										)
									: searchOptions(
											projects,
											found,
											slug,
											name
										)
							}
							onFilterValueChange={ isCore ? () => {} : search }
							onChange={ ( value ) =>
								setAttributes( {
									// The latest WordPress version, the default, without slug.
									slug:
										isCore && 'dev' === value
											? ''
											: value || '',
									name:
										value && ! isCore
											? projectName(
													projects,
													found,
													value
												)
											: '',
								} )
							}
						/>
					</div>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Language', 'translation-stats' ) }
						value={ language }
						options={ [
							{
								value: '',
								label: __(
									'Site language',
									'translation-stats'
								),
							},
							...data.languages,
						] }
						onChange={ ( value ) =>
							setAttributes( { language: value } )
						}
					/>
				</PanelBody>
				{ selectable.length > 0 && (
					<PanelBody
						title={ __( 'Subprojects', 'translation-stats' ) }
					>
						{ selectable.map( ( subproject ) => (
							<CheckboxControl
								__nextHasNoMarginBottom
								key={ subproject.slug }
								label={ subproject.name }
								checked={ subprojects.includes(
									subproject.slug
								) }
								onChange={ ( checked ) =>
									setAttributes( {
										subprojects: toggleSubproject(
											subprojects,
											subproject.slug,
											checked,
											selectable
										),
									} )
								}
							/>
						) ) }
					</PanelBody>
				) }
				<PanelBody title={ __( 'Display', 'translation-stats' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show the project name',
							'translation-stats'
						) }
						checked={ showName }
						onChange={ ( value ) =>
							setAttributes( { showName: value } )
						}
					/>
					{ showName && (
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Name', 'translation-stats' ) }
							help={
								isCore
									? __(
											'Leave empty to use the WordPress version name.',
											'translation-stats'
										)
									: __(
											'Leave empty to use the name of the installed plugin or theme, or the slug.',
											'translation-stats'
										)
							}
							value={ name }
							onChange={ ( value ) =>
								setAttributes( { name: value } )
							}
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show the language', 'translation-stats' ) }
						checked={ showTitle }
						onChange={ ( value ) =>
							setAttributes( { showTitle: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show the strings count',
							'translation-stats'
						) }
						checked={ showCounts }
						onChange={ ( value ) =>
							setAttributes( { showCounts: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			{ updateError && (
				<Notice status="error" onRemove={ () => setUpdateError( '' ) }>
					{ updateError }
				</Notice>
			) }
			{ hasProject ? (
				// The moving stripes while updating, and rendered again when updated.
				// The stats placeholder while rendering, and the stats loading in the background shown when cached.
				<div
					ref={ preview }
					className={ updating ? 'tstats-block-updating' : '' }
				>
					<ServerSideRender
						key={ updates }
						block="translation-stats/stats"
						attributes={ attributes }
						LoadingResponsePlaceholder={ BlockPlaceholder }
					/>
				</div>
			) : (
				<Placeholder
					icon={ icon }
					label={ __( 'Translation Stats', 'translation-stats' ) }
					instructions={ __(
						'Select a plugin, a theme or WordPress in the block settings, to show its translation stats from translate.wordpress.org.',
						'translation-stats'
					) }
				/>
			) }
		</div>
	);
}
