import apiFetch from '@wordpress/api-fetch';
import {
	InspectorControls,
	BlockControls,
	PanelColorSettings,
	AlignmentControl,
	MediaPlaceholder,
	MediaUpload,
	MediaUploadCheck,
	useBlockProps
} from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import {
	BaseControl,
	Button,
	ButtonGroup,
	HorizontalRule,
	PanelBody,
	Placeholder,
	RangeControl,
	SelectControl,
	Spinner,
	TextControl,
	ToggleControl,
	TreeSelect,
	ColorPalette,
	Tooltip,
	Modal,
	ToolbarGroup,
	ToolbarButton
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useState, useEffect } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, _n, sprintf} from '@wordpress/i18n';
import { groupBy } from 'lodash';
import ServerSideRender from '@wordpress/server-side-render';

/**
 * Internal dependencies
 */
import fontFamilies from './fonts';
import {
	textTransformOptions,
	fontWeightOptions,
	fontFamilyOptions,
} from './typography-settings.js';
import {
	borderStyleOptions
} from './style-settings.js';
import {
	buttonsIcon,
	clickIcon,
	contentIcon,
	filterIcon,
	itemsIcon,
	layoutIcon,
	overlayIcon,
	titleIcon,
	shortcodeIcon,
	layoutColumnsIcon,
	layoutOverlayIcon,
	layoutMasonryIcon,
	layoutEccentricIcon,
	sourcePostsIcon,
	sourceImagesIcon
} from '../../icons';

/**
 * Module Constants
 */
const {
    setting_options,
	is_pro,
	plugin_url,
	project_modal
} = wpzoomPortfolioBlock;

// Tells PRO that its play icon has a place in the Click & Lightbox panel (a PRO older than this adds its own panel).
wpzoomPortfolioBlock.lightboxControls = true;

// What a click on a PRO option shows in the free version.
const PRO_PREVIEWS = {
	eccentric: {
		title: __( 'Unlock the Eccentric Layout', 'wpzoom-portfolio' ),
		image: 'eccentric-preview.jpg',
		alt: __( 'Eccentric Layout Preview', 'wpzoom-portfolio' ),
		text: __( 'The Eccentric layout is a PRO feature. Upgrade to WPZOOM Portfolio PRO to unlock it, along with video portfolios, hover effects and more.', 'wpzoom-portfolio' ),
		campaign: 'eccentric-layout'
	},
	modal: {
		title: __( 'Open Projects in a Modal', 'wpzoom-portfolio' ),
		image: 'project-modal-preview.jpg',
		alt: __( 'A project open in a modal', 'wpzoom-portfolio' ),
		text: __( 'With WPZOOM Portfolio PRO, projects open over your portfolio without a page load: the video at the top, the details and content below, and Previous / Next to browse. It works with any theme.', 'wpzoom-portfolio' ),
		campaign: 'project-modal'
	}
};

function buildTermsTree( flatTerms ) {
	const flatTermsWithParentAndChildren = flatTerms.map( ( term ) => {
		return {
			children: [],
			parent: null,
			...term,
		};
	} );

	const termsByParent = groupBy( flatTermsWithParentAndChildren, 'parent' );
	if ( termsByParent.null && termsByParent.null.length ) {
		return flatTermsWithParentAndChildren;
	}
	const fillWithChildren = ( terms ) => {
		return terms.map( ( term ) => {
			const children = termsByParent[ term.id ];
			return {
				...term,
				children:
					children && children.length
						? fillWithChildren( children )
						: [],
			};
		} );
	};

	return fillWithChildren( termsByParent[ '0' ] || [] );
}

function dynamicSort( property ) {
	var sortOrder = 1;

	if ( property[0] === '-' ) {
		sortOrder = -1;
		property = property.substr( 1 );
	}

	return function( a, b ) {
		if ( sortOrder == -1 ) {
			return b[ property ].localeCompare( a[ property ] );
		} else {
			return a[ property ].localeCompare( b[ property ] );
		}
	}
}

function PortfolioEdit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps();
	const isPro = is_pro || false;

	const { taxonomyList, categoriesList } = useSelect( ( select ) => {
		const { getEntityRecords } = select( 'core' );

		var cats = [];
		var taxonomies = [];

		var cats1 = getEntityRecords( 'taxonomy', 'portfolio', { per_page: -1, hide_empty: false } );
		if ( Array.isArray( cats1 ) ) taxonomies.push( ...cats1 );

		var cats2 = getEntityRecords( 'taxonomy', 'category', { per_page: -1, hide_empty: false } );
		if ( Array.isArray( cats2 ) ) cats.push( ...cats2 );

		cats.sort( dynamicSort( 'name' ) );
		cats.unshift( { id: -1, name: __( 'All', 'wpzoom-portfolio' ) } );

		taxonomies.sort( dynamicSort( 'name' ) );
		taxonomies.unshift( { id: -1, name: __( 'All', 'wpzoom-portfolio' ) } );

		return {
			taxonomyList: taxonomies,
			categoriesList: cats,
		};
	} );

	const [ imageSizes, setImageSizes ] = useState( [] );
	const [ showProModal, setShowProModal ] = useState( '' );

	useEffect( () => {
		let isMounted = true;

		apiFetch( { path: '/wpzoom-blocks/v1/image-sizes' } )
			.then( ( sizes ) => {
				if ( isMounted ) setImageSizes( sizes );
			} )
			.catch( () => {
				if ( isMounted ) setImageSizes( [] );
			} );

		return () => { isMounted = false; };
	}, [] );

	function onShortcodeClick( event ) {
		window.getSelection().selectAllChildren( event.target );
	}

	function onShortcodeCopy( event ) {
		const copyText = window.getSelection().toString().replace( /[\n\r]+/g, '' );
		event.clipboardData.setData( 'text/plain', copyText );
		event.preventDefault();
	}

	const { amount, categories, columnsAmount, columnsGap, layout, lazyLoad, lightbox, style,
			lightboxCaption, order, orderBy, readMoreLabel, showAuthor, showCategoryFilter, enableAjaxLoading, showDate,
			showExcerpt, showReadMore, showThumbnail, showViewAll, source, thumbnailSize, viewAllLabel, viewAllLink, primaryColor, secondaryColor, filterActiveColor, filterAlignment, filterFontSize, filterFontFamily, filterTextTransform, filterLetterSpacing, filterFontWeight, postTitleFontSize, postTitleFontSizeMobile,
			postTitleTextTransform, postTitleLetterSpacing, postTitleFontFamily, postTitleFontWeight, postTitleLineHeight, postTitleColor, postHoverTitleColor, btnTextColor, btnHoverTextColor, btnBgColor, btnHoverBgColor, btnFontFamily, btnFontSize, btnTextTransform, btnLetterSpacing, btnBorder, btnBorderStyle, btnBorderWidth,
			btnBorderColor, btnHoverBorderColor, btnBorderRadius, itemBorderRadius, showTitle, hoverStyle, overlayTitlePosition, overlayDetail, hideTitleOnHover, showTitleOnHover, alwaysPlayBackgroundVideo, layoutBgOpacity, layoutBgOpacityHover, showCategory, eccentricDarkMode, entireItemClickable, entireItemAction, mediaImages, mediaAspectRatio, albumLightbox } = attributes;

	// Static images selected for the "media" Portfolio Items Source.
	const images = Array.isArray( mediaImages ) ? mediaImages : [];
	const imageIds = images.map( ( img ) => img.id ).filter( Boolean );

	const hasImages = imageIds.length > 0;

	// The "Portfolio Items Source" picker is derived from the stored `source`
	// attribute rather than a new one: "media" is the static image gallery and
	// anything else is a post type. Existing blocks keep working untouched.
	const sourceKind = 'media' === source ? 'media' : 'posts';

	// Remember the post type in use so switching to Images and back restores it
	// instead of silently falling back to the default.
	const [ lastPostType, setLastPostType ] = useState( 'media' === source ? 'portfolio_item' : source );

	// Changing the source always invalidates the selected categories, and the
	// "media" source only supports the Columns, Overlay and Masonry layouts, so
	// reset any unsupported layout (e.g. "eccentric") back to a supported default.
	const onChangeSource = ( value ) => {
		const next = { source: value, categories: [] };

		if ( 'media' === value ) {
			if ( ! [ 'list', 'grid', 'masonry' ].includes( layout ) ) {
				next.layout = 'grid';
			}
		} else {
			setLastPostType( value );
		}

		setAttributes( next );
	};

	// Normalize a Media Library object into the lean shape stored in the
	// mediaImages attribute and consumed by the PHP renderer.
	const mapMedia = ( media ) => {
		const sized = media.sizes && ( media.sizes.large || media.sizes.full );
		const fullSize = media.sizes && media.sizes.full;
		return {
			id: media.id,
			url: sized ? sized.url : media.url,
			fullUrl: fullSize ? fullSize.url : media.url,
			alt: media.alt || '',
			title: 'string' === typeof media.title ? media.title : ( media.title && media.title.raw ? media.title.raw : '' ),
			caption: 'string' === typeof media.caption ? media.caption : ( media.caption && media.caption.raw ? media.caption.raw : '' ),
		};
	};

	const onSelectImages = ( selection ) => {
		const list = Array.isArray( selection ) ? selection : [ selection ];
		const seen = [];
		const next = list.filter( Boolean ).map( mapMedia ).filter( ( img ) => {
			if ( ! img.id || seen.includes( img.id ) ) {
				return ! img.id;
			}
			seen.push( img.id );
			return true;
		} );
		setAttributes( { mediaImages: next } );
	};

	const removeImage = ( index ) => {
		setAttributes( { mediaImages: images.filter( ( _, i ) => i !== index ) } );
	};

	const post_type = wp.data.select( 'core/editor' ).getCurrentPostType();
	const post_id   = wp.data.select( 'core/editor' ).getCurrentPost().id;

	if ( ! taxonomyList || ! imageSizes ) {
		return (
			<div { ...blockProps }>
				<Placeholder icon="list-view" label={ __( 'WPZOOM Portfolio', 'wpzoom-portfolio' ) }>
					<Spinner /> { __( 'Loading...', 'wpzoom-portfolio' ) }
				</Placeholder>
			</div>
		);
	}

	const termsTree = buildTermsTree( taxonomyList );
	const catTree   = buildTermsTree( categoriesList );

	const titlePositions = [
		{ value: 'top-left', label: __( 'Top Left', 'wpzoom-portfolio' ) },
		{ value: 'top-center', label: __( 'Top Center', 'wpzoom-portfolio' ) },
		{ value: 'top-right', label: __( 'Top Right', 'wpzoom-portfolio' ) },
		{ value: 'center-left', label: __( 'Center Left', 'wpzoom-portfolio' ) },
		{ value: 'center', label: __( 'Center', 'wpzoom-portfolio' ) },
		{ value: 'center-right', label: __( 'Center Right', 'wpzoom-portfolio' ) },
		{ value: 'bottom-left', label: __( 'Bottom Left', 'wpzoom-portfolio' ) },
		{ value: 'bottom-center', label: __( 'Bottom Center', 'wpzoom-portfolio' ) },
		{ value: 'bottom-right', label: __( 'Bottom Right', 'wpzoom-portfolio' ) }
	];

	// Titles over the picture, instead of details below it.
	const isOverlay = 'grid' === layout || 'masonry' === layout;

	const fields = <>
		{ 'eccentric' == layout &&
			<ToggleControl
				label={ __( 'Show Category', 'wpzoom-portfolio' ) }
				checked={ showCategory }
				onChange={ ( value ) => setAttributes( { showCategory: value } ) }
			/>
		}

		{ 'eccentric' !== layout &&
			<ToggleControl
				label={ __( 'Show Author', 'wpzoom-portfolio' ) }
				checked={ showAuthor }
				onChange={ ( value ) => setAttributes( { showAuthor: value } ) }
			/>
		}

		{ 'eccentric' !== layout &&
			<ToggleControl
				label={ __( 'Show Date', 'wpzoom-portfolio' ) }
				checked={ showDate }
				onChange={ ( value ) => setAttributes( { showDate: value } ) }
			/>
		}

		<ToggleControl
			label={ __( 'Show Excerpt', 'wpzoom-portfolio' ) }
			checked={ showExcerpt }
			onChange={ ( value ) => setAttributes( { showExcerpt: value } ) }
		/>

		<ToggleControl
			label={ __( 'Show Read More Button', 'wpzoom-portfolio' ) }
			checked={ showReadMore }
			onChange={ ( value ) => setAttributes( { showReadMore: value } ) }
		/>

		{ showReadMore &&
			<TextControl
				label={ __( 'Read More Button Label', 'wpzoom-portfolio' ) }
				value={ readMoreLabel }
				onChange={ ( value ) => setAttributes( { readMoreLabel: value } ) }
			/>
		}
	</>;

	let customPosts = [
		{
			label: __( 'Portfolio Posts', 'wpzoom-portfolio' ),
			value: 'portfolio_item'
		},
		{
			label: __( 'Blog Posts', 'wpzoom-portfolio' ),
			value: 'post'
		}
	];

	if( undefined !== setting_options.wpzoom_pb_settings_custom_posts &&
		null !== setting_options.wpzoom_pb_settings_custom_posts &&
		0 !=  setting_options.wpzoom_pb_settings_custom_posts
	) {
		const transformedArray = setting_options.wpzoom_pb_settings_custom_posts.map( item => ({
			label: item.replace( '_', ' ' ).replace(/\b\w/g, firstLetter => firstLetter.toUpperCase() ),
			value: item,
		}));
		customPosts = [...customPosts, ...transformedArray];
	}

	return (
		<>
			<InspectorControls group="settings">
				{ 'portfolio_layout' == post_type && (
					<PanelBody icon={ shortcodeIcon } title={ __( 'Shortcode', 'wpzoom-portfolio' ) } initialOpen={ true } className="wpzb-settings-panel">
						<p>{ __( 'To output this custom layout you can use the following shortcode:', 'wpzoom-portfolio' ) }</p>
						<p>
							{ __( 'Layout:', 'wpzoom-portfolio' ) }
							<br />
							<br />
							<code
								role="button"
								tabIndex="0"
								aria-hidden="true"
								onClick={ onShortcodeClick }
								onCopy={ onShortcodeCopy }
								onCut={ onShortcodeCopy }
							>
								[wpzoom_portfolio_layout id=&quot;
								{ post_id }
								&quot;]
							</code>
						</p>
					</PanelBody>
				)}
					<PanelBody icon={ contentIcon } title={ __( 'Content', 'wpzoom-portfolio' ) } initialOpen={ true } className="wpzb-settings-panel">
						<BaseControl
							className="wpzb-source-type-control"
							label={ __( 'Source', 'wpzoom-portfolio' ) }
						>
							<div
								className="wpzb-source-type"
								role="radiogroup"
								aria-label={ __( 'Source', 'wpzoom-portfolio' ) }
							>
								{ [
									{ value: 'posts', label: __( 'Custom Posts', 'wpzoom-portfolio' ), icon: sourcePostsIcon },
									{ value: 'media', label: __( 'Images', 'wpzoom-portfolio' ),       icon: sourceImagesIcon }
								].map( ( option ) => {
									const isSelected = sourceKind === option.value;

									return (
										<button
											key={ option.value }
											type="button"
											role="radio"
											aria-checked={ isSelected }
											className={ [
												'wpzb-source-type__option',
												isSelected ? 'is-selected' : ''
											].filter( Boolean ).join( ' ' ) }
											onClick={ () => {
												if ( isSelected ) {
													return;
												}
												onChangeSource( 'media' === option.value ? 'media' : lastPostType );
											} }
										>
											<span className="wpzb-source-type__icon">{ option.icon }</span>
											<span className="wpzb-source-type__label">{ option.label }</span>
										</button>
									);
								} ) }
							</div>
						</BaseControl>

						{ 'posts' === sourceKind && (
							<SelectControl
								label={ __( 'Post Type', 'wpzoom-portfolio' ) }
								value={ source }
								options={ customPosts }
								onChange={ onChangeSource }
								__next40pxDefaultSize
							/>
						) }

						{ 'media' === source && (
							<div className="wpz-portfolio-media-control">
								{ images.length > 0 && (
									<>
										<ul className="wpz-portfolio-media-control__grid">
											{ images.slice( 0, 9 ).map( ( img, index ) => (
												<li key={ img.id || index } className="wpz-portfolio-media-control__item">
													<img src={ img.url } alt={ img.alt || '' } />
													<button
														type="button"
														className="wpz-portfolio-media-control__remove"
														aria-label={ __( 'Remove image', 'wpzoom-portfolio' ) }
														onClick={ () => removeImage( index ) }
													>
														&times;
													</button>
												</li>
											) ) }
										</ul>
										<p className="wpz-portfolio-media-control__help">
											{ images.length > 9
												? sprintf(
													/* translators: %d: total number of selected images. */
													__( 'Showing 9 of %d images.', 'wpzoom-portfolio' ),
													images.length
												)
												: sprintf(
													/* translators: %d: number of selected images. */
													_n( '%d image selected.', '%d images selected.', images.length, 'wpzoom-portfolio' ),
													images.length
												) }
										</p>
									</>
								) }
								<MediaUploadCheck>
									<MediaUpload
										gallery={ hasImages }
										multiple
										addToGallery={ hasImages }
										allowedTypes={ [ 'image' ] }
										value={ imageIds }
										onSelect={ onSelectImages }
										render={ ( { open } ) => (
											<Button
												variant="secondary"
												onClick={ open }
												className="wpz-portfolio-media-control__button"
												__next40pxDefaultSize
											>
												{ images.length > 0
													? __( 'Edit Gallery', 'wpzoom-portfolio' )
													: __( 'Add Images', 'wpzoom-portfolio' ) }
											</Button>
										) }
									/>
								</MediaUploadCheck>
							</div>
						) }

						{ 'media' !== source && ( <>

						<SelectControl
							__next40pxDefaultSize
							label={ __( 'Order By', 'wpzoom-portfolio' ) }
							value={ `${ orderBy }/${ order }` }
							options={ [
								{
									label: __( 'Default', 'wpzoom-portfolio' ),
									value: 'menu_order date/desc'
								},
								{
									label: __( 'Newest to Oldest', 'wpzoom-portfolio' ),
									value: 'date/desc'
								},
								{
									label: __( 'Oldest to Newest', 'wpzoom-portfolio' ),
									value: 'date/asc'
								},
								{
									label: __( 'A → Z', 'wpzoom-portfolio' ),
									value: 'title/asc'
								},
								{
									label: __( 'Z → A', 'wpzoom-portfolio' ),
									value: 'title/desc'
								},
								{
									label: __( 'Random', 'wpzoom-portfolio' ),
									value: 'rand/desc'
								}
							] }
							onChange={ ( value ) => {
								const [ newOrderBy, newOrder ] = value.split( '/' );
								if ( newOrder !== order ) {
									setAttributes( { order: newOrder } );
								}
								if ( newOrderBy !== orderBy ) {
									setAttributes( { orderBy: newOrderBy } );
								}
							} }
						/>
						{ 'post' === source && (
						<TreeSelect
							label={ __( 'Categories', 'wpzoom-portfolio' ) }
							help={ __( 'Multiple selections allowed.', 'wpzoom-portfolio' ) }
							tree={ catTree }
							selectedId={ typeof categories !== 'undefined' && categories.length > 0 ? categories : [-1] }
							multiple
							onChange={ ( value ) => setAttributes( { categories: '' !== value ? value : undefined } ) }
						/>
						)}
						{ 'portfolio_item' === source && (
						<TreeSelect
							label={ __( 'Categories', 'wpzoom-portfolio' ) }
							help={ __( 'Multiple selections allowed.', 'wpzoom-portfolio' ) }
							tree={ termsTree }
							selectedId={ typeof categories !== 'undefined' && categories.length > 0 ? categories : [-1] }
							multiple
							onChange={ ( value ) => setAttributes( { categories: '' !== value ? value : undefined } ) }
						/>
						)}

						<RangeControl
							label={ __( 'Number of Items', 'wpzoom-portfolio' ) }
							value={ amount }
							onChange={ ( value ) => setAttributes( { amount: value } ) }
							min={ 1 }
							max={ 100 }
							required
						/>

						</> ) }
					</PanelBody>
					<PanelBody icon={ layoutIcon } title={ __( 'Layout', 'wpzoom-portfolio' ) } initialOpen={ true } className="wpzb-settings-panel">
						<div className="wpzb-layout-options">
							<BaseControl
								className="wpzb-layout-type-control"
								label={ __( 'Layout Type', 'wpzoom-portfolio' ) }
							>
								<div
									className="wpzb-layout-type"
									role="radiogroup"
									aria-label={ __( 'Layout Type', 'wpzoom-portfolio' ) }
								>
									{ [
										{ value: 'list',      label: __( 'Columns', 'wpzoom-portfolio' ),   icon: layoutColumnsIcon },
										{ value: 'grid',      label: __( 'Overlay', 'wpzoom-portfolio' ),   icon: layoutOverlayIcon },
										{ value: 'masonry',   label: __( 'Masonry', 'wpzoom-portfolio' ),   icon: layoutMasonryIcon },
										...( 'media' !== source ? [ { value: 'eccentric', label: __( 'Eccentric', 'wpzoom-portfolio' ), icon: layoutEccentricIcon, pro: true } ] : [] )
									].map( ( option ) => {
										const isSelected = layout === option.value;
										const isLocked   = option.pro && ! isPro;

										return (
											<button
												key={ option.value }
												type="button"
												role="radio"
												aria-checked={ isSelected }
												aria-disabled={ isLocked }
												className={ [
													'wpzb-layout-type__option',
													isSelected ? 'is-selected' : '',
													isLocked ? 'is-pro-locked' : ''
												].filter( Boolean ).join( ' ' ) }
												onClick={ () => {
													if ( isLocked ) {
														setShowProModal( 'eccentric' );
													} else {
														setAttributes( { layout: option.value } );
													}
												} }
											>
												<span className="wpzb-layout-type__icon">{ option.icon }</span>
												<span className="wpzb-layout-type__label">{ option.label }</span>
												{ isLocked &&
													<span className="wpzb-layout-type__pro-badge">{ __( 'PRO', 'wpzoom-portfolio' ) }</span>
												}
											</button>
										);
									} ) }
								</div>
							</BaseControl>
						</div>

						{ 'media' === source && 'masonry' !== layout && (
							<SelectControl
								__next40pxDefaultSize
								label={ __( 'Aspect Ratio', 'wpzoom-portfolio' ) }
								help={ __( 'Set a consistent aspect ratio for all images in the gallery.', 'wpzoom-portfolio' ) }
								value={ mediaAspectRatio }
								options={ [
									{ label: __( 'Original', 'wpzoom-portfolio' ),               value: '' },
									{ label: __( 'Square - 1:1', 'wpzoom-portfolio' ),           value: '1/1' },
									{ label: __( 'Standard - 4:3', 'wpzoom-portfolio' ),         value: '4/3' },
									{ label: __( 'Portrait - 3:4', 'wpzoom-portfolio' ),         value: '3/4' },
									{ label: __( 'Classic - 3:2', 'wpzoom-portfolio' ),          value: '3/2' },
									{ label: __( 'Classic Portrait - 2:3', 'wpzoom-portfolio' ), value: '2/3' },
									{ label: __( 'Wide - 16:9', 'wpzoom-portfolio' ),            value: '16/9' },
									{ label: __( 'Tall - 9:16', 'wpzoom-portfolio' ),            value: '9/16' }
								] }
								onChange={ ( value ) => setAttributes( { mediaAspectRatio: value } ) }
							/>
						) }

						{ layout == 'eccentric' &&
							<ToggleControl
								label={ __( 'Dark Mode', 'wpzoom-portfolio' ) }
								help={ __( 'Invert colors for dark backgrounds.', 'wpzoom-portfolio' ) }
								checked={ eccentricDarkMode }
								onChange={ ( value ) => setAttributes( { eccentricDarkMode: value } ) }
							/>
						}

						{ layout == 'list' &&
							<RangeControl
								label={ __( 'Columns', 'wpzoom-portfolio' ) }
								max={ 4 }
								min={ 1 }
								onChange={ ( value ) => setAttributes( { columnsAmount: value } ) }
								value={ columnsAmount }
							/>
						}

						{ ( layout == 'grid' || layout == 'masonry' ) &&
							<RangeControl
								label={ __( 'Columns', 'wpzoom-portfolio' ) }
								max={ 6 }
								min={ 1 }
								onChange={ ( value ) => setAttributes( { columnsAmount: value } ) }
								value={ columnsAmount }
							/>
						}

						{ ( layout == 'grid' || layout == 'masonry' ) &&
							<RangeControl
								label={ __( 'Gap', 'wpzoom-portfolio' ) }
								max={ 100 }
								min={ 0 }
								onChange={ ( value ) => setAttributes( { columnsGap: value } ) }
								value={ columnsGap }
							/>
						}

						{ ( layout == 'grid' || layout == 'masonry' ) &&
							<RangeControl
								label={ __( 'Rounded Corners', 'wpzoom-portfolio' ) }
								help={ __( 'For the Overlay and Masonry layouts.', 'wpzoom-portfolio' ) }
								max={ 100 }
								min={ 0 }
								onChange={ ( value ) => setAttributes( { itemBorderRadius: value } ) }
								value={ itemBorderRadius }
							/>
						}

						{ 'media' !== source && ( <>
						{ showThumbnail && layout !== 'masonry' &&
							<SelectControl
								__next40pxDefaultSize
								label={ __( 'Thumbnail Size', 'wpzoom-portfolio' ) }
								value={ thumbnailSize }
								options={ imageSizes }
								onChange={ ( value ) => setAttributes( { thumbnailSize: value } ) }
							/>
						}
						</> ) }
					</PanelBody>
					{ ( 'media' !== source || isOverlay ) && (
					<PanelBody icon={ itemsIcon } title={ __( 'Items', 'wpzoom-portfolio' ) } initialOpen={ false } className="wpzb-settings-panel">
						{ ( layout == 'grid' || layout == 'masonry' ) &&
							<BaseControl
								className="wpzb-hover-style-control"
								label={ __( 'Hover Style', 'wpzoom-portfolio' ) }
							>
								<div
									className="wpzb-hover-style"
									role="radiogroup"
									aria-label={ __( 'Hover Style', 'wpzoom-portfolio' ) }
								>
									{ [
										{ value: 'spotlight', label: __( 'Spotlight', 'wpzoom-portfolio' ),    image: 'spotlight.jpg' },
										{ value: '',          label: __( 'Dark Overlay', 'wpzoom-portfolio' ), image: 'overlay.jpg' }
									].map( ( option ) => {
										const isSelected = ( hoverStyle || '' ) === option.value;

										return (
											<button
												key={ option.image }
												type="button"
												role="radio"
												aria-checked={ isSelected }
												className={ 'wpzb-hover-style__option' + ( isSelected ? ' is-selected' : '' ) }
												onClick={ () => setAttributes( { hoverStyle: option.value } ) }
											>
												<img
													src={ plugin_url + 'assets/admin/images/hover-style/' + option.image }
													width="140"
													height="94"
													alt=""
												/>
												<span>{ option.label }</span>
											</button>
										);
									} ) }
								</div>
							</BaseControl>
						}

						{ 'media' !== source && ( <>
						{ ( layout == 'grid' || layout == 'masonry' ) && <ToggleControl
							label={ __( 'Show Title', 'wpzoom-portfolio' ) }
							checked={ showTitle }
							onChange={ ( value ) => setAttributes( { showTitle: value } ) }
						/> }
						{ ( layout == 'grid' || layout == 'masonry' ) && showTitle && <ToggleControl
							label={ __( 'Hide Title on Hover', 'wpzoom-portfolio' ) }
							help={ __( 'Reveal the clean image (or hover video) by fading the title overlay out on hover.', 'wpzoom-portfolio' ) }
							checked={ hideTitleOnHover }
							onChange={ ( value ) => setAttributes( { hideTitleOnHover: value } ) }
						/> }
						</> ) }
						{ 'media' === source && ( <>
						<ToggleControl
							label={ __( 'Show Title', 'wpzoom-portfolio' ) }
							help={ __( 'Display each image’s title. Turn off to hide the title completely.', 'wpzoom-portfolio' ) }
							checked={ showTitle }
							onChange={ ( value ) => setAttributes( { showTitle: value } ) }
						/>
						{ showTitle && <ToggleControl
							label={ __( 'Show Title on Hover', 'wpzoom-portfolio' ) }
							help={ __( 'Reveal the title only when hovering an item, instead of keeping it always visible.', 'wpzoom-portfolio' ) }
							checked={ showTitleOnHover }
							onChange={ ( value ) => setAttributes( { showTitleOnHover: value } ) }
						/> }
						</> ) }

						{ ( layout == 'grid' || layout == 'masonry' ) &&
							<BaseControl
								className="wpzb-title-position-control"
								label={ __( 'Title Position', 'wpzoom-portfolio' ) }
							>
								<div
									className="wpzb-title-position"
									role="radiogroup"
									aria-label={ __( 'Title Position', 'wpzoom-portfolio' ) }
								>
									{ titlePositions.map( ( option ) => {
										// The place that belongs to the hover style is stored as empty, so it follows the style.
										const ownPlace   = 'spotlight' === hoverStyle ? 'bottom-left' : 'center';
										const isSelected = ( overlayTitlePosition || ownPlace ) === option.value;

										return (
											<button
												key={ option.value }
												type="button"
												role="radio"
												aria-checked={ isSelected }
												aria-label={ option.label }
												title={ option.label }
												className={ 'wpzb-title-position__option' + ( isSelected ? ' is-selected' : '' ) }
												onClick={ () => setAttributes( { overlayTitlePosition: ownPlace === option.value ? '' : option.value } ) }
											/>
										);
									} ) }
								</div>
							</BaseControl>
						}

						{ ( layout == 'grid' || layout == 'masonry' ) && 'media' !== source &&
							<SelectControl
								__next40pxDefaultSize
								label={ __( 'Above the Title', 'wpzoom-portfolio' ) }
								value={ overlayDetail || '' }
								options={ [
									{ value: '', label: __( 'Nothing', 'wpzoom-portfolio' ) },
									{ value: 'category', label: __( 'Category', 'wpzoom-portfolio' ) },
									...( isPro && 'portfolio_item' === source ? [
										{ value: 'client', label: __( 'Client', 'wpzoom-portfolio' ) },
										{ value: 'director', label: __( 'Director', 'wpzoom-portfolio' ) },
										{ value: 'year', label: __( 'Year', 'wpzoom-portfolio' ) }
									] : [] )
								] }
								onChange={ ( value ) => setAttributes( { overlayDetail: value } ) }
							/>
						}

						{ 'media' !== source && ( <>
						{ layout !== 'masonry' &&
							<ToggleControl
								label={ __( 'Show Thumbnail', 'wpzoom-portfolio' ) }
								checked={ showThumbnail }
								onChange={ ( value ) => setAttributes( { showThumbnail: value } ) }
							/>
						}
						{ ! isOverlay && fields }
						{ isPro && ( layout == 'grid' || layout == 'masonry' ) && <ToggleControl
							label={ __( 'Autoplay Video Previews', 'wpzoom-portfolio' ) }
							help={ __( 'Play the hover videos right away, without waiting for the pointer.', 'wpzoom-portfolio' ) }
							checked={ alwaysPlayBackgroundVideo }
							onChange={ ( value ) => setAttributes( { alwaysPlayBackgroundVideo: value } ) }
						/> }
						</> ) }
					</PanelBody>
					) }
					{ 'eccentric' !== layout && (
					<PanelBody icon={ clickIcon } title={ __( 'Click & Lightbox', 'wpzoom-portfolio' ) } initialOpen={ false } className="wpzb-settings-panel">
						{ project_modal && 'portfolio_item' === source &&
							<BaseControl
								className="wpzb-project-modal-control"
								label={ <>
									{ __( 'Projects Open', 'wpzoom-portfolio' ) }
									{ project_modal.locked && <span className="wpzb-inline-pro-badge">{ __( 'PRO', 'wpzoom-portfolio' ) }</span> }
								</> }
							>
								{ project_modal.locked ? (
									<Button variant="link" onClick={ () => setShowProModal( 'modal' ) }>
										{ __( 'See how they open in a modal', 'wpzoom-portfolio' ) }
									</Button>
								) : (
									<p>
										{ project_modal.style ? __( 'In a modal, over this page.', 'wpzoom-portfolio' ) : __( 'As a page, in your theme’s design.', 'wpzoom-portfolio' ) }
										{ ' ' }
										{ project_modal.url && <a href={ project_modal.url } target="_blank" rel="noreferrer">{ project_modal.style ? __( 'Change', 'wpzoom-portfolio' ) : __( 'Open them in a modal', 'wpzoom-portfolio' ) }</a> }
									</p>
								) }
							</BaseControl>
						}
						<ToggleControl
							label={ __( 'Open in Lightbox', 'wpzoom-portfolio' ) }
							checked={ lightbox }
							onChange={ ( value ) => setAttributes( { lightbox: value } ) }
						/>
						{ lightbox &&
							<ToggleControl
								label={ __( 'Show Lightbox Caption', 'wpzoom-portfolio' ) }
								checked={ lightboxCaption }
								onChange={ ( value ) => setAttributes( { lightboxCaption: value } ) }
							/>
						}
						{ ( 'grid' === layout || 'masonry' === layout ) &&
							<ToggleControl
								label={ __( 'Whole Item Is Clickable', 'wpzoom-portfolio' ) }
								help={ __( 'A click anywhere on the item counts, not only on the title.', 'wpzoom-portfolio' ) }
								checked={ entireItemClickable }
								onChange={ ( value ) => setAttributes( { entireItemClickable: value } ) }
							/>
						}
						{ entireItemClickable && lightbox && 'media' !== source && ( 'grid' === layout || 'masonry' === layout ) &&
							<SelectControl
								__next40pxDefaultSize
								label={ __( 'On Item Click', 'wpzoom-portfolio' ) }
								value={ entireItemAction }
								options={ [
									{ label: project_modal && project_modal.style ? __( 'Open the Project in a Modal', 'wpzoom-portfolio' ) : __( 'Open Single Portfolio Page', 'wpzoom-portfolio' ), value: 'link' },
									{ label: __( 'Open Lightbox', 'wpzoom-portfolio' ), value: 'lightbox' },
								] }
								help={ __( 'Choose what happens when clicking anywhere on the item.', 'wpzoom-portfolio' ) }
								onChange={ ( value ) => setAttributes( { entireItemAction: value } ) }
							/>
						}
						{ isPro && 'media' !== source &&
							<ToggleControl
								label={ <>
									{ __( 'Open Album in Lightbox', 'wpzoom-portfolio' ) }
									<span className="wpzb-new-badge">{ __( 'New', 'wpzoom-portfolio' ) }</span>
								</> }
								help={ __( 'When a portfolio item has album images set, show an album icon that opens them in a lightbox gallery.', 'wpzoom-portfolio' ) }
								checked={ albumLightbox }
								onChange={ ( value ) => setAttributes( { albumLightbox: value } ) }
							/>
						}
						{ /* PRO adds the play icon here. */ }
						{ applyFilters( 'wpzoomPortfolio.lightboxControls', null, { attributes, setAttributes } ) }
					</PanelBody>
					) }
					{ 'media' !== source && (
					<PanelBody icon={ filterIcon } title={ __( 'Filter & View All', 'wpzoom-portfolio' ) } initialOpen={ false } className="wpzb-settings-panel">
						{ ( 'portfolio_item' === source || 'post' === source ) &&
						<ToggleControl
							label={ __( 'Category Filter', 'wpzoom-portfolio' ) }
							help={ __( 'Show the categories above the items, so visitors can filter them.', 'wpzoom-portfolio' ) }
							checked={ showCategoryFilter }
							onChange={ ( value ) => setAttributes( { showCategoryFilter: value } ) }
						/>
						}
						{ ( 'portfolio_item' === source || 'post' === source ) && showCategoryFilter && <ToggleControl
							label={ __( 'Load Items per Category', 'wpzoom-portfolio' ) }
							checked={ enableAjaxLoading }
							help={ __( 'Fill each category up to the Number of Items set under Content.', 'wpzoom-portfolio' ) }
							onChange={ ( value ) => setAttributes( { enableAjaxLoading: value } ) }
						/>
						}

						<ToggleControl
							label={ __( 'Show View All Button', 'wpzoom-portfolio' ) }
							checked={ showViewAll }
							onChange={ ( value ) => setAttributes( { showViewAll: value } ) }
						/>

						{ showViewAll &&
							<TextControl
								label={ __( 'View All Button Label', 'wpzoom-portfolio' ) }
								value={ viewAllLabel }
								onChange={ ( value ) => setAttributes( { viewAllLabel: value } ) }
							/>
						}

						{ showViewAll &&
							<TextControl
								type="url"
								label={ __( 'View All Button Link', 'wpzoom-portfolio' ) }
								value={ viewAllLink }
								onChange={ ( value ) => setAttributes( { viewAllLink: value } ) }
							/>
						}
					</PanelBody>
					) }
			</InspectorControls>
			{ showProModal && (
				<Modal
					title={ PRO_PREVIEWS[ showProModal ].title }
					onRequestClose={ () => setShowProModal( '' ) }
					className="wpzb-pro-modal"
				>
					<img
						src={ plugin_url + 'assets/images/' + PRO_PREVIEWS[ showProModal ].image }
						alt={ PRO_PREVIEWS[ showProModal ].alt }
						className="wpzb-pro-modal__preview"
					/>
					<p className="wpzb-pro-modal__description">
						{ PRO_PREVIEWS[ showProModal ].text }
					</p>
					<div className="wpzb-pro-modal__actions">
						<Button
							variant="primary"
							href={ 'https://www.wpzoom.com/plugins/portfolio-pro/?utm_source=wpadmin&utm_medium=portfolio-free&utm_campaign=' + PRO_PREVIEWS[ showProModal ].campaign }
							target="_blank"
							rel="noopener noreferrer"
							__next40pxDefaultSize
						>
							{ __( 'Upgrade to PRO', 'wpzoom-portfolio' ) }
						</Button>
					</div>
				</Modal>
			) }
			<InspectorControls group="styles">
				<PanelBody icon={ filterIcon } title={ __( 'Filter', 'wpzoom-portfolio' ) } initialOpen={ false } className="wpzb-settings-panel">
					<PanelColorSettings
						title={ __( 'Colors', 'wpzoom-portfolio' ) }
						colorSettings={ [
							{
								value: secondaryColor,
								onChange: ( value ) => setAttributes( { secondaryColor: value || '' } ),
								label: __( 'Default Color', 'wpzoom-portfolio' )
							},
							{
								value: primaryColor,
								onChange: ( value ) => setAttributes( { primaryColor: value || '' } ),
								label: __( 'Hover Color', 'wpzoom-portfolio' )
							},
							{
								value: filterActiveColor,
								onChange: ( value ) => setAttributes( { filterActiveColor: value || '' } ),
								label: __( 'Active Item Color', 'wpzoom-portfolio' )
							},
						] }
					/>
					<h2>{ __( 'Typography', 'wpzoom-portfolio') }</h2>
					<HorizontalRule />
					<RangeControl
						label={ __( 'Font Size', 'wpzoom-portfolio' )}
						value={ filterFontSize }
						onChange={ ( filterFontSize ) => setAttributes({ filterFontSize }) }
						min={ 12 }
						max={ 100 }
					/>
					<SelectControl
						label={ __( 'Font Family', 'wpzoom-portfolio' )}
						options={ fontFamilyOptions }
						value={ fontFamilies.includes( filterFontFamily ) ? filterFontFamily : 'Default' }
						onChange={ ( filterFontFamily ) => setAttributes({ filterFontFamily }) }
					/>
					<SelectControl
						label={ __( 'Font Weight', 'wpzoom-portfolio' )}
						options={ fontWeightOptions }
						value={ filterFontWeight }
						onChange={ ( filterFontWeight ) => setAttributes({ filterFontWeight }) }
					/>
					<SelectControl
						label={ __( 'Text Transform', 'wpzoom-portfolio' )}
						options={ textTransformOptions }
						value={ filterTextTransform }
						onChange={ ( filterTextTransform ) => setAttributes({ filterTextTransform }) }
					/>
					<RangeControl
						label={ __( 'Letter Spacing', 'wpzoom-portfolio' )}
						value={ filterLetterSpacing }
						onChange={ ( filterLetterSpacing ) => setAttributes({ filterLetterSpacing }) }
						min={ -2 }
						max={ 6 }
						step={ 0.1 }
					/>
					<h2>{ __( 'Alignment', 'wpzoom-portfolio') }</h2>
					<HorizontalRule />
					<AlignmentControl
						value={ filterAlignment }
						onChange={ ( nextAlign ) => setAttributes( { filterAlignment: nextAlign } ) }
					/>
				</PanelBody>
				{ ( layout == 'grid' || layout == 'masonry' ) && 'spotlight' !== hoverStyle &&
				<PanelBody icon={ overlayIcon } title={ __( 'Overlay', 'wpzoom-portfolio' ) } initialOpen={ false } className="wpzb-settings-panel">
					<RangeControl
						label={ __( 'Background Opacity (Normal)', 'wpzoom-portfolio' ) }
						help={ __( 'Only takes visible effect when "Show Title" is enabled — otherwise the overlay is hidden by default and only appears on hover.', 'wpzoom-portfolio' ) }
						value={ layoutBgOpacity }
						onChange={ ( value ) => setAttributes( { layoutBgOpacity: value } ) }
						step={ 0.1 }
						min={ 0 }
						max={ 1 }
					/>
					<RangeControl
						label={ __( 'Background Opacity (Hover)', 'wpzoom-portfolio' ) }
						value={ layoutBgOpacityHover }
						onChange={ ( value ) => setAttributes( { layoutBgOpacityHover: value } ) }
						step={ 0.1 }
						min={ 0 }
						max={ 1 }
					/>
				</PanelBody>
				}
				<PanelBody icon={ titleIcon } title={ __( 'Title', 'wpzoom-portfolio' ) } initialOpen={ false } className="wpzb-settings-panel">
					<PanelColorSettings
						title={ __( 'Colors', 'wpzoom-portfolio' ) }
						colorSettings={ [
							{
								value: postTitleColor,
								onChange: ( postTitleColor ) => setAttributes({ postTitleColor }),
								label: __( 'Default Color', 'wpzoom-portfolio' )
							},
							{
								value: postHoverTitleColor,
								onChange: ( postHoverTitleColor ) => setAttributes({ postHoverTitleColor }),
								label: __( 'Hover/Active Color', 'wpzoom-portfolio' )
							},
						] }
					/>
					<h2>{ __( 'Typography', 'wpzoom-portfolio') }</h2>
					<HorizontalRule />
					<RangeControl
						label={ __( 'Font Size', 'wpzoom-portfolio' )}
						value={ postTitleFontSize }
						onChange={ ( postTitleFontSize ) => setAttributes({ postTitleFontSize }) }
						min={ 12 }
						max={ 100 }
					/>
					<RangeControl
						label={ __( 'Font Size - Mobile Devices', 'wpzoom-portfolio' )}
						value={ postTitleFontSizeMobile }
						onChange={ ( postTitleFontSizeMobile ) => setAttributes({ postTitleFontSizeMobile }) }
						min={ 8 }
						max={ 100 }
						help={ __( 'Set Font size only for mobile devices', 'wpzoom-portfolio' ) }
					/>
					<SelectControl
						label={ __( 'Font Family', 'wpzoom-portfolio' )}
						options={ fontFamilyOptions }
						value={ fontFamilies.includes( postTitleFontFamily ) ? postTitleFontFamily : 'Default' }
						onChange={ ( postTitleFontFamily ) => setAttributes({ postTitleFontFamily }) }
					/>
					<SelectControl
						label={ __( 'Font Weight', 'wpzoom-portfolio' )}
						options={ fontWeightOptions }
						value={ postTitleFontWeight }
						onChange={ ( postTitleFontWeight ) => setAttributes({ postTitleFontWeight }) }
					/>
					<SelectControl
						label={ __( 'Text Transform', 'wpzoom-portfolio' )}
						options={ textTransformOptions }
						value={ postTitleTextTransform }
						onChange={ ( postTitleTextTransform ) => setAttributes({ postTitleTextTransform }) }
					/>
					<RangeControl
						label={ __( 'Letter Spacing', 'wpzoom-portfolio' )}
						value={ postTitleLetterSpacing }
						onChange={ ( postTitleLetterSpacing ) => setAttributes({ postTitleLetterSpacing }) }
						min={ -2 }
						max={ 6 }
						step={ 0.1 }
					/>
					<RangeControl
						label={ __( 'Line Height', 'wpzoom-portfolio' )}
						value={ postTitleLineHeight }
						onChange={ ( postTitleLineHeight ) => setAttributes({ postTitleLineHeight }) }
						min={ 0 }
						max={ 3 }
						step={ 0.1 }
					/>
				</PanelBody>

				<PanelBody icon={ buttonsIcon } title={ __( 'Buttons', 'wpzoom-portfolio' ) } initialOpen={ false } className="wpzb-settings-panel">
					<PanelColorSettings
						title={ __( 'Label Colors', 'wpzoom-portfolio' ) }
						colorSettings={ [
							{
								value: btnTextColor,
								onChange: ( btnTextColor ) => setAttributes({ btnTextColor }),
								label: __( 'Default Color', 'wpzoom-portfolio' )
							},
							{
								value: btnHoverTextColor,
								onChange: ( btnHoverTextColor ) => setAttributes( { btnHoverTextColor } ),
								label: __( 'Hover Color', 'wpzoom-portfolio' )
							},
						] }
					/>
					<PanelColorSettings
						title={ __( 'Background Colors', 'wpzoom-portfolio' ) }
						colorSettings={ [
							{
								value: btnBgColor,
								onChange: ( btnBgColor ) => setAttributes({ btnBgColor }),
								label: __( 'Default Color', 'wpzoom-portfolio' )
							},
							{
								value: btnHoverBgColor,
								onChange: ( btnHoverBgColor ) => setAttributes( { btnHoverBgColor } ),
								label: __( 'Hover Color', 'wpzoom-portfolio' )
							},
						] }
					/>
					<h2>{ __( 'Typography', 'wpzoom-portfolio') }</h2>
					<HorizontalRule />
					<RangeControl
						label={ __( 'Font Size', 'wpzoom-portfolio' )}
						value={ btnFontSize }
						onChange={ ( btnFontSize ) => setAttributes({ btnFontSize }) }
						min={ 12 }
						max={ 100 }
					/>
					<SelectControl
						label={ __( 'Font Family', 'wpzoom-portfolio' )}
						options={ fontFamilyOptions }
						value={ fontFamilies.includes( btnFontFamily ) ? btnFontFamily : 'Default' }
						onChange={ ( btnFontFamily ) => setAttributes({ btnFontFamily }) }
					/>
					<SelectControl
						label={ __( 'Text Transform', 'wpzoom-portfolio' )}
						options={ textTransformOptions }
						value={ btnTextTransform }
						onChange={ ( btnTextTransform ) => setAttributes({ btnTextTransform }) }
					/>
					<RangeControl
						label={ __( 'Letter Spacing', 'wpzoom-portfolio' )}
						value={ btnLetterSpacing }
						onChange={ ( btnLetterSpacing ) => setAttributes({ btnLetterSpacing }) }
						min={ -2 }
						max={ 6 }
						step={ 0.1 }
					/>
					<RangeControl
						label={ __( 'Border Radius', 'wpzoom-portfolio' ) }
						help={ __( 'Rounds the corners of the Load More and View All buttons.', 'wpzoom-portfolio' ) }
						value={ btnBorderRadius }
						onChange={ ( value ) => setAttributes( { btnBorderRadius: value } ) }
						min={ 0 }
						max={ 100 }
					/>
					<ToggleControl
						label={ __( 'Show Border', 'wpzoom-portfolio' ) }
						checked={ btnBorder }
						onChange={ ( value ) => setAttributes( { btnBorder: value } ) }
					/>
					{ btnBorder &&
					<SelectControl
						label={ __( 'Border Style', 'wpzoom-portfolio' )}
						options={ borderStyleOptions }
						value={ btnBorderStyle }
						onChange={ ( btnBorderStyle ) => setAttributes({ btnBorderStyle }) }
					/> }
					{ btnBorder &&
					<RangeControl
						label={ __( 'Border Width', 'wpzoom-portfolio' ) }
						value={ btnBorderWidth }
						onChange={ ( value ) => setAttributes( { btnBorderWidth: value } ) }
						min={ 0 }
						max={ 10 }
						required
					/> }
					{ btnBorder &&
					<PanelColorSettings
						title={ __( 'Border Colors', 'wpzoom-portfolio' ) }
						colorSettings={ [
							{
								value: btnBorderColor,
								onChange: ( btnBorderColor ) => setAttributes({ btnBorderColor }),
								label: __( 'Default Color', 'wpzoom-portfolio' )
							},
							{
								value: btnHoverBorderColor,
								onChange: ( btnHoverBorderColor ) => setAttributes( { btnHoverBorderColor } ),
								label: __( 'Hover Color', 'wpzoom-portfolio' )
							},
						] }
					/>
					}
				</PanelBody>
			</InspectorControls>
			{ 'media' === source && images.length > 0 && (
				<BlockControls>
					<ToolbarGroup>
						<MediaUploadCheck>
							<MediaUpload
								gallery={ hasImages }
								multiple
								addToGallery={ hasImages }
								allowedTypes={ [ 'image' ] }
								value={ imageIds }
								onSelect={ onSelectImages }
								render={ ( { open } ) => (
									<ToolbarButton
										icon="edit"
										label={ __( 'Edit gallery', 'wpzoom-portfolio' ) }
										onClick={ open }
									/>
								) }
							/>
						</MediaUploadCheck>
					</ToolbarGroup>
				</BlockControls>
			) }
			<div { ...blockProps }>
				{ 'media' === source && images.length === 0 ? (
					<MediaPlaceholder
						icon="format-gallery"
						labels={ {
							title: __( 'Portfolio', 'wpzoom-portfolio' ),
							instructions: __( 'Drag images, upload new ones or select files from your library to display them in the portfolio.', 'wpzoom-portfolio' ),
						} }
						onSelect={ onSelectImages }
						accept="image/*"
						allowedTypes={ [ 'image' ] }
						multiple
					/>
				) : (
					<ServerSideRender block="wpzoom-blocks/portfolio" attributes={ attributes } httpMethod="POST" />
				) }
			</div>
		</>
	);
}

registerBlockType( 'wpzoom-blocks/portfolio', {
	$schema: 'https://json.schemastore.org/block.json',
	apiVersion: 3,
	title: __( 'Portfolio', 'wpzoom-portfolio' ),
	description: __( 'Display a customizable grid of portfolio items.', 'wpzoom-portfolio' ),
	icon: 'layout',
	category: 'wpzoom-blocks',
	supports: {
		align: true,
		html: false,
		color: {
			text: true,
			background: false,
			link: true
		},
		typography: {
			fontSize: true,
			lineHeight: true,
			__experimentalFontFamily: true,
			__experimentalFontWeight: true,
			__experimentalFontStyle: true,
			__experimentalTextTransform: true,
			__experimentalTextDecoration: true,
			__experimentalLetterSpacing: true,
			__experimentalDefaultControls: {
				FontFamily: true,
			}
		},
		__experimentalSelector: '.wpzoom-blocks_portfolio-block_filter .wpz-portfolio-filter__link'
	},
	example: {},
	// What the inserter adds. The attribute's default is the old style, for the blocks that are already on sites.
	variations: [
		{
			name: 'spotlight',
			title: __( 'Portfolio', 'wpzoom-portfolio' ),
			isDefault: true,
			// Empty colors: the text color of the site. The defaults are the green, for the same reason.
			attributes: { hoverStyle: 'spotlight', primaryColor: '', secondaryColor: '', filterActiveColor: '' }
		}
	],
	edit: PortfolioEdit,
} );
