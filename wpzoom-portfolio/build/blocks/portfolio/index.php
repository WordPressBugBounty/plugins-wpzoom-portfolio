<?php
/**
 * WPZOOM Blocks - Custom Gutenberg blocks designed by WPZOOM.
 *
 * @package   WPZOOM_Blocks
 * @author    WPZOOM
 * @copyright 2020 WPZOOM
 * @license   GPL-2.0-or-later
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

/**
 * Class WPZOOM_Blocks_Portfolio
 *
 * Container class of the Portfolio block used in the WPZOOM Blocks WordPress plugin.
 *
 * @since 1.0.0
 */
#[AllowDynamicProperties]
class WPZOOM_Blocks_Portfolio {

	/**
	 * Sanitize a value for safe use in CSS output, also the values inside arrays, such as the style attribute.
	 * Without these characters a value cannot add declarations or rules, open a comment, or close the style tag.
	 *
	 * @param mixed $value The CSS value to sanitize.
	 * @return mixed Sanitized value.
	 */
	private static function sanitize_css_value( $value ) {
		if ( is_array( $value ) ) {
			return array_map( array( __CLASS__, 'sanitize_css_value' ), $value );
		}

		if ( ! is_string( $value ) ) {
			return $value;
		}

		return str_replace( '/*', '/ *', preg_replace( '/[<>{};\\\\]/', '', $value ) );
	}

	/**
	 * Attributes for the block, used in the Gutenberg editor.
	 *
	 * @var    array
	 * @access public
	 * @since  1.0.0
	 */
	public $attributes = [
		'align' => [
			'type'    => 'string',
			'default' => ''
		],
		'amount' => [
			'type'    => 'number',
			'default' => 6
		],
		'alwaysPlayBackgroundVideo' => [
			'type'    => 'boolean',
			'default' => false
		],
		'categories' => [
			'type'  => 'array',
			'items' => [ 'type' => 'string' ]
		],
		'columnsAmount' => [
			'type'    => 'number',
			'default' => 3
		],
		'columnsGap' => [
			'type'    => 'number',
			'default' => 0
		],
		'layout' => [
			'type'    => 'string',
			'default' => 'grid'
		],
		'layoutBgOpacity' => [
			'type'    => 'number',
			'default' => 0.1
		],
		'layoutBgOpacityHover' => [
			'type'    => 'number',
			'default' => 0.7
		],
		'lightbox' => [
			'type'    => 'boolean',
			'default' => true
		],
		'lightboxCaption' => [
			'type'    => 'boolean',
			'default' => false
		],
		'videoLightboxIcon' => [
			'type'    => 'string',
			'default' => 'circle'
		],
		'order' => [
			'type'    => 'string',
			'default' => 'desc'
		],
		'orderBy' => [
			'type'    => 'string',
			'default' => 'menu_order date'
		],
		'readMoreLabel' => [
			'type'    => 'string',
			'default' => 'Read More'
		],
		'showTitle' => [
			'type'    => 'boolean',
			'default' => false
		],
		'showAuthor' => [
			'type'    => 'boolean',
			'default' => true
		],
		'showBackgroundVideo' => [
			'type'    => 'boolean',
			'default' => true
		],
		'showCategoryFilter' => [
			'type'    => 'boolean',
			'default' => true
		],
		'enableAjaxLoading' => [
			'type' => 'boolean',
			'default' => true
		],
		'showDate' => [
			'type'    => 'boolean',
			'default' => true
		],
		'showExcerpt' => [
			'type'    => 'boolean',
			'default' => true
		],
		'showCategory' => [
			'type'    => 'boolean',
			'default' => true
		],
		'eccentricDarkMode' => [
			'type'    => 'boolean',
			'default' => false
		],
		'showReadMore' => [
			'type'    => 'boolean',
			'default' => true
		],
		'showThumbnail' => [
			'type'    => 'boolean',
			'default' => true
		],
		'showViewAll' => [
			'type'    => 'boolean',
			'default' => false
		],
		'source' => [
			'type'    => 'string',
			'default' => 'portfolio_item'
		],
		'thumbnailSize' => [
			'type'    => 'string',
			'default' => 'portfolio_item-thumbnail'
		],
		'viewAllLabel' => [
			'type'    => 'string',
			'default' => 'View All'
		],
		'viewAllLink' => [
			'type'    => 'string',
			'default' => ''
		],
		'primaryColor' => [
			'type'    => 'string',
			'default' => '#0BB4AA'
		],
        'secondaryColor' => [
            'type'    => 'string',
            'default' => '#000'
		],
		'filterActiveColor' => [
			'type'    => 'string',
			'default' => '#0BB4AA'
		],
		'filterAlignment' => [
			'type' => 'string',
			'default' => 'center'
		],
		'filterFontSize' => [
			'type' => 'number',
			'default' => 18
		],
		'filterFontFamily' => [
			'type' => 'string',
		],
		'filterTextTransform' => [
			'type' => 'string',
		], 
		'filterLetterSpacing' => [
			'type' => 'number',
			'default' => 1
		],
		'filterFontWeight' => [
			'type' => 'number',
			'default' => 400
		],
		'backgroundColor' => [
			'type' => 'string',
			'default' => '#000'
		],
		'textColor' => [
			'type' => 'string',
			'default' => '#000'
		],
		'style' => [
			'type' => 'object',
		],
		'fontFamily' => [
			'type' => 'string',
		],
		'fontSize' => [
			'type' => 'string',
		],
		'postTitleColor' => [
			'type' => 'string'
		],
		'postHoverTitleColor' => [
			'type' => 'string'
		],
		'postTitleFontSize' => [
			'type' => 'number',
			'default' => 18
		],
		'postTitleFontSizeMobile' => [
			'type' => 'number',
			'default' => 18
		],
		'postTitleTextTransform' => [
			'type' => 'string',
		], 
		'postTitleLetterSpacing' => [
			'type' => 'number',
			'default' => 0
		],
		'postTitleFontFamily' => [
			'type' => 'string',
		],
		'postTitleFontWeight' => [
			'type' => 'number',
			'default' => 500
		], 
		'postTitleLineHeight' => [
			'type' => 'number',
			'default' => 1.2
		],
		'btnTextColor' => [
			'type'    => 'string'
		],
		'btnHoverTextColor' => [
			'type'    => 'string'
		],
		'btnBgColor' => [
			'type' => 'string'
		],
		'btnHoverBgColor' => [
			'type' => 'string'
		],
		'btnFontFamily' => [
			'type' => 'string',
		],
		'btnFontSize' => [
			'type' => 'number',
			'default' => 14
		],
		'btnTextTransform' => [
			'type' => 'string',
		],
		'btnLetterSpacing' => [
			'type' => 'number',
			'default' => 1
		],
		'btnBorder' => [
			'type'    => 'boolean',
			'default' => false
		],
		'btnBorderStyle' => [
			'type' => 'string',
			'default' => 'solid'
		],
		'btnBorderWidth' => [
			'type' => 'number',
			'default' => 0
		],
		'btnBorderColor' => [
			'type' => 'string',
		],
		'btnHoverBorderColor' => [
			'type' => 'string',
		],
		'btnBorderRadius' => [
			'type'    => 'number',
			'default' => 0
		],
		'itemBorderRadius' => [
			'type'    => 'number',
			'default' => 0
		],
		// What happens to the items of the grid and masonry layouts under the pointer. Empty is the dark overlay that
		// blocks always had; they don't store it, so it has to stay the default. New blocks are added with "spotlight".
		'hoverStyle' => [
			'type'    => 'string',
			'default' => ''
		],
		// Empty is the place that belongs to the hover style.
		'overlayTitlePosition' => [
			'type'    => 'string',
			'default' => ''
		],
		// category; with Portfolio PRO also client, director or year.
		'overlayDetail' => [
			'type'    => 'string',
			'default' => ''
		],
		'hideTitleOnHover' => [
			'type'    => 'boolean',
			'default' => false
		],
		// "media" source only: when "Show Title" is on, reveal the title only
		// on hover (grid/masonry) instead of keeping it permanently visible.
		'showTitleOnHover' => [
			'type'    => 'boolean',
			'default' => false
		],
		'entireItemClickable' => [
			'type'    => 'boolean',
			'default' => false
		],
		'entireItemAction' => [
			'type'    => 'string',
			'default' => 'link'
		],
		// Static images used when the "Portfolio Items Source" is set to "media".
		// Each item: { id, url, fullUrl, alt, title, caption }.
		'mediaImages' => [
			'type'    => 'array',
			'default' => [],
			'items'   => [ 'type' => 'object' ]
		],
		// Static gallery only: a uniform aspect ratio applied to every image
		// of the "media" source. Empty means "Original" — each image keeps its
		// own proportions. Validated against a whitelist before it is emitted
		// as CSS in render().
		'mediaAspectRatio' => [
			'type'    => 'string',
			'default' => ''
		],
	];

	/**
	 * The number of result pages for the portfolio items query.
	 *
	 * @var    int
	 * @access private
	 * @since  1.0.0
	 */
	private $result_pages = 0;


	/**
	 * The number of result pages for the portfolio items query.
	 *
	 * @var    int
	 * @access private
	 * @since  1.0.0
	 */
	private $posts_ids = array();

	/**
	 * Basic class initialization.
	 *
	 * @access public
	 * @return void
	 * @since  1.0.0
	 */
	public function __construct() {

        // show thumbnail in portfolio list table.
        add_filter( 'manage_portfolio_item_posts_columns', array( $this, 'add_portfolio_item_img_column' ) );
        add_filter( 'manage_portfolio_item_posts_custom_column', array( $this, 'manage_portfolio_item_img_column' ), 10, 2 );

		// Use the Uncategorized category for any portfolio posts saved without a category selected
		add_action( 'save_post', array( $this, 'set_default_object_terms' ), 10, 3 );

		// Filter post type links for portfolio items
		add_filter( 'post_type_link', array( $this, 'post_type_link_replace' ), 1, 3 );

		// Hook into the REST API in order to add some custom things
		add_action( 'rest_api_init', array( $this, 'rest_api_routes' ) );

		add_action( 'wp_ajax_wpzoom_load_more_items', array( $this, 'load_more_items' ) );
		add_action( 'wp_ajax_nopriv_wpzoom_load_more_items', array( $this, 'load_more_items' ) );

	}

	public function load_more_items() {

		$output = '';

		$offset      = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
		$exclude	 = isset( $_POST['exclude'] ) ?  array_map( 'intval', (array) $_POST['exclude'] ) : array();
		$current_cat = isset( $_POST['current_cat'] ) && ! empty( $_POST['current_cat'] ) ? absint( $_POST['current_cat'] ) : 0;

		$data    = isset( $_POST['posts_data'] ) ? sanitize_text_field( wp_unslash( $_POST['posts_data'] ) ) : '';
		$data    = json_decode( $data, true );

		// Always discard any client-supplied values that are concatenated into
		// HTML attributes by items_html(). The legitimate value is fixed in the
		// caller, so we let the default in items_html() take over.
		// This prevents reflected XSS via the `class` key (CVE: load_more
		// reflected XSS through posts_data.class).
		if ( is_array( $data ) ) {
			unset( $data['total'], $data['class'] );
		} else {
			$data = array();
		}

		if( ! empty( $offset ) ) {
			$data['offset'] = $offset;
		}

		if( ! empty( $current_cat ) ) {
			$data['categories'] = array( $current_cat );
		}

		if( $exclude ) {
			$data['exclude_posts'] = $exclude;
		}

		$output .= '<div class="wpzoom-ajax-portfolio-items">';
		$output .= $this->items_html( $data );
		$output .= '</div>';

		// Opt the lightbox image links out of Elementor's global Image Lightbox.
		$output = str_replace( 'class="mfp-image', 'data-elementor-open-lightbox="no" class="mfp-image', $output );

		echo $output;

		wp_die();

	}

    /**
      * Add featured image in portfolio list
      *
      * @param array $columns columns of the table.
      *
      * @return array
      */
     public function add_portfolio_item_img_column( $columns = array() ) {
         $column_meta = array(
             'portfolio_item_post_thumbs' => esc_html__( 'Thumbnail', 'wpzoom-portfolio' ),
         );

         // insert after first column.
         $columns = array_slice( $columns, 0, 1, true ) + $column_meta + array_slice( $columns, 1, null, true );

         return $columns;
     }



    /**
         * Add thumb to the column
         *
         * @param bool $column_name column name.
         */
        public function manage_portfolio_item_img_column( $column_name = false ) {
            if ( 'portfolio_item_post_thumbs' === $column_name ) {
                echo '<a href="' . esc_url( get_edit_post_link() ) . '" class="wpzoom-portfolio__thumbnail">';
                if ( has_post_thumbnail() ) {
                    the_post_thumbnail( 'medium' );
                }
                echo '</a>';
            }
        }


	/**
	 * Renders the block contents on the frontend.
	 *
	 * @access public
	 * @param  array  $attr    Array containing the block attributes.
	 * @param  string $content String containing the block content.
	 * @return string
	 * @since  1.0.0
	 */
	public function render( $attr, $content ) {
		// Specify the output and class variables to be used below
		$output = '';
		$class = 'wpzoom-blocks wpzoom-blocks_portfolio-block';

		// Determine where the portfolio items should come from
		$source = isset( $attr[ 'source' ] ) && ! empty( $attr[ 'source' ] ) ? $attr[ 'source' ] : 'portfolio_item';
		// Only allow the supported sources. 'post' and 'portfolio_item' are post
		// types passed straight to WP_Query further down, so they must stay on a
		// strict whitelist; 'media' is the static gallery, which is rendered from
		// the mediaImages attribute and never reaches the query.
		if ( ! in_array( $source, array( 'post', 'portfolio_item', 'media' ), true ) ) {
			$source = 'portfolio_item';
		}
		if ( 'portfolio_item' == $source && ! post_type_exists( 'portfolio_item' ) ) {
			$source = 'post';
		}

		// Might need to align the block
		$align = isset( $attr[ 'align' ] ) && ! empty( $attr[ 'align' ] ) ? ' align' . $attr[ 'align' ] : '';

		// CSS classes for the layout type and columns amount
		$layout = isset( $attr[ 'layout' ] ) && ! empty( $attr[ 'layout' ] ) ? $attr[ 'layout' ] : 'grid';

		if( 'eccentric' === $layout ) {
			$layout = 'grid';
		}

		$layout_class = ' layout-' . $layout;

		$is_spotlight = isset( $attr['hoverStyle'] ) && 'spotlight' === $attr['hoverStyle'] && in_array( $layout, array( 'grid', 'masonry' ), true );
		if ( $is_spotlight ) {
			$layout_class .= ' hover-spotlight';
		}

		// Colors left empty, as in new blocks: the text color of the site in place of the green.
		$is_neutral = false;
		foreach ( array( 'primaryColor', 'secondaryColor', 'filterActiveColor' ) as $color_key ) {
			$is_neutral = $is_neutral || ( isset( $attr[ $color_key ] ) && '' === $attr[ $color_key ] );
		}
		if ( $is_neutral ) {
			$layout_class .= ' neutral-colors';
		}

		// Where the title is on the item. The style's own place (the center, or the bottom left with Spotlight) needs no class.
		$title_position = isset( $attr['overlayTitlePosition'] ) ? $attr['overlayTitlePosition'] : '';
		if (
			in_array( $layout, array( 'grid', 'masonry' ), true )
			&& in_array( $title_position, array( 'top-left', 'top-center', 'top-right', 'center-left', 'center', 'center-right', 'bottom-left', 'bottom-center', 'bottom-right' ), true )
			&& $title_position !== ( $is_spotlight ? 'bottom-left' : 'center' )
		) {
			$layout_class .= ' title-pos title-pos-' . $title_position;
		}

		// What is above the title in these layouts.
		$overlay_detail = isset( $attr['overlayDetail'] ) ? sanitize_key( $attr['overlayDetail'] ) : '';
		$columns = isset( $attr[ 'columnsAmount' ] ) && ! empty( $attr[ 'columnsAmount' ] ) ? ' columns-' . $attr[ 'columnsAmount' ] : '';
				   // Query parameters
		$order = isset( $attr[ 'order' ] ) ? $attr[ 'order' ] : 'desc';
		$order_by = isset( $attr[ 'orderBy' ] ) ? $attr[ 'orderBy' ] : 'date';
		$per_page = isset( $attr[ 'amount' ] ) ? intval( $attr[ 'amount' ] ) : 6;
		$show_thumbnail = isset( $attr[ 'showThumbnail' ] ) ? boolval( $attr[ 'showThumbnail' ] ) : true;
		$show_title     = isset( $attr[ 'showTitle' ] ) ? boolval( $attr[ 'showTitle' ] ) : false;

		if( 'masonry' !== $layout ) {
			$thumbnail_size = isset( $attr[ 'thumbnailSize' ] ) ? $attr[ 'thumbnailSize' ] : 'thumbnail';
		}
		else {
			$thumbnail_size = 'portfolio_item-masonry';
		}
		
		$show_video = isset( $attr[ 'showBackgroundVideo' ] ) ? boolval( $attr[ 'showBackgroundVideo' ] ) : true;
		$show_author = isset( $attr[ 'showAuthor' ] ) ? boolval( $attr[ 'showAuthor' ] ) : true;
		$show_date = isset( $attr[ 'showDate' ] ) ? boolval( $attr[ 'showDate' ] ) : true;
		$show_excerpt = isset( $attr[ 'showExcerpt' ] ) ? boolval( $attr[ 'showExcerpt' ] ) : true;
		$show_read_more = isset( $attr[ 'showReadMore' ] ) ? boolval( $attr[ 'showReadMore' ] ) : true;
		$extra_class = isset( $attr['className'] ) ? ' ' . esc_attr( $attr['className'] ) : '';
		$read_more_label = isset( $attr['readMoreLabel'] ) ? esc_html( $attr['readMoreLabel'] ) : esc_html__( 'Read More', 'wpzoom-portfolio' );
		$enable_ajax_load_items = isset( $attr['enableAjaxLoading'] ) ? boolval( $attr['enableAjaxLoading'] ) : true;
		$eccentric_dark_mode = isset( $attr['eccentricDarkMode'] ) ? boolval( $attr['eccentricDarkMode'] ) : false;

		// CSS classes for query parameters
		$post_type_class = ' post_type-' . $source;
		$order_class = ' order-' . $order;
		$order_by_class = ' orderby-' . $order_by;
		$per_page_class = ' perpage-' . $per_page;
		$thumbnail_class = $show_thumbnail ? ' show-thumbnail' : '';
		$thumbnail_size_class = ' thumbnail-size-' . $thumbnail_size;
		$video_class = $show_video ? ' show-video' : '';
		$author_class = $show_author ? ' show-author' : '';
		$date_class = $show_date ? ' show-date' : '';
		$excerpt_class = $show_excerpt ? ' show-excerpt' : '';
		$readmore_class = $show_read_more ? ' show-readmore' : '';
		$ajax_load_class = $enable_ajax_load_items ? ' ajax-load-items' : '';
		$dark_mode_class = $eccentric_dark_mode ? ' dark-mode' : '';
		$entire_item_clickable = isset( $attr['entireItemClickable'] ) ? boolval( $attr['entireItemClickable'] ) : false;
		$entire_item_action = isset( $attr['entireItemAction'] ) ? $attr['entireItemAction'] : 'link';
		// Static images have no single-item page to link to, so the only
		// meaningful "entire item" action for the media source is the
		// lightbox — force it regardless of the stored value.
		if ( 'media' === $source ) {
			$entire_item_action = 'lightbox';
		}
		// The lightbox action only makes sense when the lightbox itself is on;
		// otherwise there is no trigger, so fall back to the default link.
		$entire_item_lightbox_enabled = isset( $attr['lightbox'] ) ? boolval( $attr['lightbox'] ) : true;
		$entire_item_clickable_class = $entire_item_clickable ? ' entire-item-clickable' . ( 'lightbox' === $entire_item_action && $entire_item_lightbox_enabled ? ' entire-item-action-lightbox' : '' ) : '';
		$category_class = '';

		// Build the category filter buttons, if enabled
		$categories = isset( $attr[ 'categories' ] ) && is_array( $attr[ 'categories' ] ) ? array_filter( $attr[ 'categories' ] ) : array();
		foreach( $categories as $category ) {
			$category_class .= ' category-' . $category;
		}
		$categories_without_all = ! empty( $categories ) ? array_filter( $categories, function( $v ) { return '-1' != $v; } ) : array();
		$enough_cats = count( $categories_without_all ) > 1 || empty( $categories ) || in_array( '-1', $categories );
		$is_supported_source = in_array( $source, array( 'post', 'portfolio_item' ) ) ? true : false;
		$cats = $this->list_categories( $categories_without_all, $source );
		$cats_filter = $attr[ 'showCategoryFilter' ] && $enough_cats && $is_supported_source ? '<div class="' . $class . '_filter"><ul>' . $cats . '</ul></div>' : '';

		// Lightbox
		$use_lightbox = isset( $attr[ 'lightbox' ] ) ? $attr[ 'lightbox' ] : true;
		$lightbox_caption = isset( $attr[ 'lightboxCaption' ] ) ? $attr[ 'lightboxCaption' ] : true;
		$lightbox = $use_lightbox ? ( ' use-lightbox' . ( $lightbox_caption ? ' lightbox-with-caption' : '' ) ) : '';

		// Build the View All button, if enabled
		$view_all_label = isset( $attr[ 'viewAllLabel' ] ) && ! empty( $attr[ 'viewAllLabel' ] ) ? $attr[ 'viewAllLabel' ] : esc_html__( 'View All', 'wpzoom-portfolio' );
		$view_all_link = esc_url( ! empty( $attr[ 'viewAllLink' ] ) ? $attr[ 'viewAllLink' ] : site_url( '/portfolio/' ) );
		// Static images have no archive to link to, so never show "View All"
		// for the media source — even if it was enabled under a posts source
		// before switching.
		$show_view_all = ( isset( $attr[ 'showViewAll' ] ) ? $attr[ 'showViewAll' ] : true ) && 'media' !== $source;
		$view_all = $show_view_all ? '<div class="' . $class . '_view-all">
			<a href="' . $view_all_link . '" title="' . esc_attr( $view_all_label ) . '" class="wpz-portfolio-button__link">' . wp_kses_post( $view_all_label ) . '</a>
		</div>' : '';

		$class_unique     = 'wpzoom-portfolio-' . uniqid( 'block-' );
		$class_css_unique = ' ' . $class_unique;

		// Build a string with all the CSS classes
		$classes = "$class$class_css_unique$lightbox$align$layout_class$columns$post_type_class$extra_class$category_class$ajax_load_class$dark_mode_class$entire_item_clickable_class";

		// Try to get portfolio items
		if ( 'media' === $source ) {
			// Static images chosen from the Media Library instead of a posts query.
			$items_html = $this->media_items_html( array(
				'images'           => isset( $attr['mediaImages'] ) && is_array( $attr['mediaImages'] ) ? $attr['mediaImages'] : array(),
				'class'            => 'wpzoom-blocks_portfolio-block',
				'layout'           => $layout,
				'lightbox'         => $use_lightbox,
				'lightbox_caption' => $lightbox_caption,
				'show_title'       => $show_title,
				'title_on_hover'   => isset( $attr['showTitleOnHover'] ) ? boolval( $attr['showTitleOnHover'] ) : false,
				'show_thumbnail'   => $show_thumbnail,
				'thumbnail_size'   => $thumbnail_size
			) );
		} else {
			$items_html = $this->items_html( array(
				'categories'            => $categories,
				'class'                 => 'wpzoom-blocks_portfolio-block',
				'layout'                => $layout,
				'lightbox'              => $use_lightbox,
				'lightbox_caption'      => $lightbox_caption,
				'order'                 => $order,
				'order_by'              => $order_by,
				'per_page'              => $per_page,
				'read_more_label'       => $read_more_label,
				'show_author'           => $show_author,
				'show_background_video' => $show_video,
				'show_date'             => $show_date,
				'show_excerpt'          => $show_excerpt,
				'show_read_more'        => $show_read_more,
				'show_title'            => $show_title,
				'overlay_detail'        => $overlay_detail,
				'show_thumbnail'        => $show_thumbnail,
				'source'                => $source,
				'thumbnail_size'        => $thumbnail_size
			) );
		}

		// Show more button
		$show_more = $this->result_pages > 1 ? '<div class="' . $class . '_show-more">
			<a href="#" title="' . esc_attr__( 'Show more portfolio items', 'wpzoom-portfolio' ) . '" class="wpz-portfolio-button__link">' . esc_html__( 'Load More...', 'wpzoom-portfolio' ) . '</a>
		</div>' : '';

		// Build the wrapper for the Show More and View All buttons
		$both_btns = empty( $show_more ) || empty( $view_all ) ? ' single-button' : '';
		$btns_wrap = ! empty( $show_more ) || ! empty( $view_all ) ? "<div class=\"{$class}_show-more-view-all-wrap{$both_btns}\">
			$show_more
			$view_all
		</div>" : '';

		// If there are any portfolio items to show...
		if ( ! empty( $items_html ) ) {
			// Add them to the final output
			$output .= $items_html;
		}
		// Otherwise, the query returned no portfolio items...
		else {
			// Add a 'no portfolio items' message to the output
			$output .= '<li class="' . $class . '_no-portfolio-items">' . esc_html__(  'No portfolio items.', 'wpzoom-portfolio' ) . '</li>';
		}

		//Get Filter Style
		$generalStyle = isset( $attr['style'] ) ? wp_style_engine_get_styles( self::sanitize_css_value( $attr['style'] ) ) : '';
		$general_css  = is_array( $generalStyle ) && isset( $generalStyle['css'] ) ? $generalStyle['css'] : '';
		
		$general_style = '.wpzoom-blocks_portfolio-block.' . $class_unique . ' {' . $general_css . '}';
		
		// '#000' is the attribute's default, not a choice, so it must not hide the text color of the site.
		if( isset( $attr['textColor'] ) && ! ( $is_neutral && '#000' === $attr['textColor'] ) ) {
			$general_style .= '.wpzoom-blocks_portfolio-block.' . $class_unique . ' { color:' . self::sanitize_css_value( $attr['textColor'] ) . '}';
		}

		if( isset( $attr['fontFamily'] ) ) {
			$general_style .= '.wpzoom-blocks_portfolio-block.' . $class_unique . ' { font-family:' . self::sanitize_css_value( $attr['fontFamily'] ) . '}';
		}

		$filter_color_hover = $filter_color_active = $filter_color = $filter_align = $post_title = $post_title_hover = $button_color_hover = $button_style = $layout_style = '';
		
		//Set filter hover color
		if( isset( $attr['primaryColor'] ) ) {
			$filter_color_hover = '.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_filter ul li a:hover,
				.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_filter ul li.current-cat a:hover,
				.wpzoom-blocks_portfolio-.' . $class_unique . '.layout-list .wpzoom-blocks_portfolio-block_items-list .wpzoom-blocks_portfolio-block_item .wpzoom-blocks_portfolio-block_item-title a:hover {
					color:' . ( '' === $attr['primaryColor'] ? 'inherit' : self::sanitize_css_value( $attr['primaryColor'] ) ) . ';
				}';
		}

		//Set filter active color
		if( isset( $attr['filterActiveColor'] ) ) {
			$filter_color_active = '.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_filter ul li.current-cat a { color:' . ( '' === $attr['filterActiveColor'] ? 'inherit' : self::sanitize_css_value( $attr['filterActiveColor'] ) ) . '; }';
		}

		//Set filter default color
		if( isset( $attr['secondaryColor'] ) ) {
			$filter_color = '.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_filter ul li a,
			.wpzoom-blocks_portfolio-block.' . $class_unique . '.layout-list .wpzoom-blocks_portfolio-block_items-list .wpzoom-blocks_portfolio-block_item .wpzoom-blocks_portfolio-block_item-title a {
				color:' . ( '' === $attr['secondaryColor'] ? 'inherit' : self::sanitize_css_value( $attr['secondaryColor'] ) ) . ';
			}';
			if ( '' === $attr['secondaryColor'] ) {
				$filter_color .= '.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_filter ul li a { color:color-mix(in srgb, currentColor 62%, transparent); }';
			}
		}

		//Set filter alignment
		if( isset( $attr['filterAlignment'] ) && 'center' !== $attr['filterAlignment'] ) {
			$filter_align = '.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_filter ul { text-align:' . self::sanitize_css_value( $attr['filterAlignment'] ) . '; }';
		}

		//Filter styling
		$filterFontFamily    = isset( $attr['filterFontFamily'] ) && 'Default' !== $attr['filterFontFamily'] ? 'font-family: ' . self::sanitize_css_value( $attr['filterFontFamily'] ) . ';' : '';
		$filterFontSize      = isset( $attr['filterFontSize'] ) && 18 !== $attr['filterFontSize'] ? 'font-size: ' . intval( $attr['filterFontSize'] ) . 'px !important;' : '';
		$filterFontWeight    = isset( $attr['filterFontWeight'] ) ? 'font-weight: ' . self::sanitize_css_value( $attr['filterFontWeight'] ) . ' !important;' : '';
		$filterTextTransform = isset( $attr['filterTextTransform'] ) ? 'text-transform: ' . self::sanitize_css_value( $attr['filterTextTransform'] ) . ';' : '';
		$filterLetterSpacing = isset( $attr['filterLetterSpacing'] ) ? 'letter-spacing: ' . floatval( $attr['filterLetterSpacing'] ) . 'px;' : '';

		$filter_style = '.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_filter ul li a {'.
			$filterFontFamily . 
			$filterFontSize .
			$filterFontWeight . 
			$filterTextTransform . 
			$filterLetterSpacing .
		'}';

		//Post Title styling
		$postTitleFontFamily = isset( $attr['postTitleFontFamily'] ) && 'Default' !== $attr['postTitleFontFamily'] ? 'font-family: ' . self::sanitize_css_value( $attr['postTitleFontFamily'] ) . ';' : '';
		$postTitleFontSize   = isset( $attr['postTitleFontSize'] ) && 18 !== $attr['postTitleFontSize'] ? 'font-size: ' . intval( $attr['postTitleFontSize'] ) . 'px !important;' : '';
		$postTitleLineHeight = isset( $attr['postTitleLineHeight'] ) ? 'line-height: ' . self::sanitize_css_value( $attr['postTitleLineHeight'] ) . ';' : '';
		$postTitleFontWeight = isset( $attr['postTitleFontWeight'] ) ? 'font-weight: ' . self::sanitize_css_value( $attr['postTitleFontWeight'] ) . ' !important;' : '';
		$postTitleColor      = isset( $attr['postTitleColor'] ) ? 'color: ' . self::sanitize_css_value( $attr['postTitleColor'] ) . ' !important;' : '';

		$postTitleTextTransform = isset( $attr['postTitleTextTransform'] ) ? 'text-transform: ' . self::sanitize_css_value( $attr['postTitleTextTransform'] ) . ';' : '';
		$postTitleLetterSpacing = isset( $attr['postTitleLetterSpacing'] ) ? 'letter-spacing: ' . floatval( $attr['postTitleLetterSpacing'] ) . 'px;' : '';

		//Post title font size for mobile devices
		$postTitleFontSizeMobile = isset( $attr['postTitleFontSizeMobile'] ) && 18 !== $attr['postTitleFontSizeMobile'] ? 'font-size: ' . intval( $attr['postTitleFontSizeMobile'] ) . 'px !important;' : '';
		
		$mobile_style = ! empty( $postTitleFontSizeMobile ) ? '@media screen and (max-width: 700px) { .wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_item-details .wpzoom-blocks_portfolio-block_item-title a {' 
			. $postTitleFontSizeMobile .
		'}  }' : '';
		
		$post_title = '.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_item-details .wpzoom-blocks_portfolio-block_item-title a {' .
			 $postTitleFontFamily .
			 $postTitleFontSize .
			 $postTitleLineHeight .
			 $postTitleFontWeight .
			 $postTitleColor . 
			 $postTitleTextTransform .
			 $postTitleLetterSpacing .
		'}';

		if( isset( $attr['postHoverTitleColor'] ) ) {
			$post_title_hover = '.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_item-details .wpzoom-blocks_portfolio-block_item-title:hover a { color:' . self::sanitize_css_value( $attr['postHoverTitleColor'] ) . ' !important;}';
		}

		//Layout styling
		if( ! $is_spotlight && isset( $attr['layoutBgOpacity'] ) && $attr['layoutBgOpacity'] !== 0.1 ) {
			$layout_style = '.wpzoom-blocks_portfolio-block.' . $class_unique . ':not(.layout-list) .wpzoom-blocks_portfolio-block_items-list .wpzoom-blocks_portfolio-block_item .wpzoom-blocks_portfolio-block_item-details { background: rgba(0,0,0,' . floatval( $attr['layoutBgOpacity'] ) . ');}';
		}
		if( ! $is_spotlight && isset( $attr['layoutBgOpacityHover'] ) && $attr['layoutBgOpacityHover'] !== 0.7 ) {
			$layout_style .= '.wpzoom-blocks_portfolio-block.' . $class_unique . ':not(.layout-list) .wpzoom-blocks_portfolio-block_items-list .wpzoom-blocks_portfolio-block_item.has-cover:not(.lightbox):hover .wpzoom-blocks_portfolio-block_item-details { background: rgba(0,0,0,' . floatval( $attr['layoutBgOpacityHover'] ) . ');}';
		}

		// "Hide Title on Hover": only meaningful for grid/masonry with
		// Show Title enabled. Targets the same selector the SCSS uses to
		// reveal the details panel by default (`.show-title`) and forces
		// it back to opacity:0 on hover — which also hides the dark
		// overlay so the underlying image / hover-video is fully clean.
		if ( ! empty( $attr['hideTitleOnHover'] ) && ! empty( $attr['showTitle'] ) && in_array( $layout, array( 'grid', 'masonry' ), true ) ) {
			$layout_style .= '.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_item.has-cover:not(.lightbox):hover .wpzoom-blocks_portfolio-block_item-details.show-title{opacity:0;}';
		}

		//Buttons styling
		$btnTextColor     = isset( $attr['btnTextColor'] ) ? 'color: ' . self::sanitize_css_value( $attr['btnTextColor'] ) . ' !important;' : '';
		$btnBgColor       = isset( $attr['btnBgColor'] ) ? 'background: ' . self::sanitize_css_value( $attr['btnBgColor'] ) . ' !important;' : '';
		$btnFontFamily    = isset( $attr['btnFontFamily'] ) && 'Default' !== $attr['btnFontFamily'] ? 'font-family: ' . self::sanitize_css_value( $attr['btnFontFamily'] ) . ';' : '';
		$btnFontSize      = isset( $attr['btnFontSize'] ) && 14 !== $attr['btnFontSize'] ? 'font-size: ' . intval( $attr['btnFontSize'] ) . 'px !important;' : '';
		$btnTextTransform = isset( $attr['btnTextTransform'] ) ? 'text-transform: ' . self::sanitize_css_value( $attr['btnTextTransform'] ) . ';' : '';
		$btnLetterSpacing = isset( $attr['btnLetterSpacing'] ) ? 'letter-spacing: ' . floatval( $attr['btnLetterSpacing'] ) . 'px;' : '';

		$btnBorderStyle = $btnBorderWidth = $btnBorderColor = '';
		$btnBorder = isset( $attr['btnBorder'] ) ? true : false;
		if( $btnBorder ) {

			$btnBorderStyle = isset( $attr['btnBorderStyle'] ) ? 'border-style:' . self::sanitize_css_value( $attr['btnBorderStyle'] ) . ';' : 'border-style:solid;';
			$btnBorderWidth = isset( $attr['btnBorderWidth'] ) ? 'border-width:' . intval( $attr['btnBorderWidth'] ) . 'px;' : 'border-width:1px';
			$btnBorderColor = isset( $attr['btnBorderColor'] ) ? 'border-color:' . self::sanitize_css_value( $attr['btnBorderColor'] ) . ';' : '';

		}

		$btnBorderRadius = isset( $attr['btnBorderRadius'] ) && intval( $attr['btnBorderRadius'] ) > 0
			? 'border-radius:' . intval( $attr['btnBorderRadius'] ) . 'px;'
			: '';

		$button_style = '.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpz-portfolio-button__link {' .
			$btnTextColor .
			$btnBgColor .
			$btnFontFamily .
			$btnFontSize .
			$btnTextTransform .
			$btnLetterSpacing .
			$btnBorderStyle .
			$btnBorderWidth .
			$btnBorderColor .
			$btnBorderRadius .
		'}';

		// Item border-radius for grid (overlay) and masonry layouts. Applied
		// to the item-wrap, the item-thumbnail, AND the absolutely-positioned
		// .item-details hover overlay — the existing SCSS already sets
		// overflow:hidden on the first two, so child images get clipped, and
		// rounding the overlay directly keeps its dark tint from painting
		// square corners over the rounded card on hover.
		$item_border_radius = '';
		if ( isset( $attr[ 'itemBorderRadius' ] ) && intval( $attr['itemBorderRadius'] ) > 0 && in_array( $layout, array( 'grid', 'masonry' ), true ) ) {
			$radius_px = intval( $attr['itemBorderRadius'] ) . 'px';
			$item_border_radius =
				'.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_item-wrap,' .
				'.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_item-thumbnail' .
				'{border-radius:' . $radius_px . ';}' .
				'.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_item .wpzoom-blocks_portfolio-block_item-details' .
				'{border-radius:' . $radius_px . ';}';
		}

		// Static gallery only: force every image to the same aspect ratio.
		// The rule targets the <img> itself rather than its .item-thumbnail
		// container — the container is sized by its content here, so giving
		// *it* the ratio would leave the image overflowing at its natural
		// height. The image already carries width:100% from the base CSS, so
		// aspect-ratio + object-fit:cover is enough to crop it consistently.
		// Masonry is excluded on purpose: a uniform ratio there would flatten
		// the staggered columns into a plain grid.
		$media_aspect_ratio = '';
		if ( 'media' === $source && in_array( $layout, array( 'list', 'grid' ), true ) ) {
			$ratio = isset( $attr['mediaAspectRatio'] ) ? (string) $attr['mediaAspectRatio'] : '';
			// Whitelist — the value is interpolated straight into a declaration.
			if ( in_array( $ratio, array( '1/1', '4/3', '3/4', '3/2', '2/3', '16/9', '9/16' ), true ) ) {
				$media_aspect_ratio =
					'.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_item-thumbnail img' .
					'{aspect-ratio:' . $ratio . ';height:auto;object-fit:cover;object-position:center;}';
			}
		}

		if( isset( $attr['btnHoverBgColor'] ) || isset( $attr['btnHoverTextColor'] ) || isset( $attr['btnHoverBorderColor'] ) ) {

			$btnHoverTextColor   = isset( $attr['btnHoverTextColor'] ) ? 'color:' . self::sanitize_css_value( $attr['btnHoverTextColor'] ) . ' !important;' : '';
			$btnHoverBgColor     = isset( $attr['btnHoverBgColor'] ) ? 'background:' . self::sanitize_css_value( $attr['btnHoverBgColor'] ) . ' !important;' : '';
			$btnHoverBorderColor = isset( $attr['btnHoverBorderColor'] ) ? 'border-color:' . self::sanitize_css_value( $attr['btnHoverBorderColor'] ) . ';' : '';

			$button_color_hover = '.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpz-portfolio-button__link:hover,
                        .wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpz-portfolio-button__link:focus,
                        .wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpz-portfolio-button__link:active { '.
							$btnHoverTextColor .
                            $btnHoverBgColor .
							$btnHoverBorderColor .
                        '}';

		}

		//Set Column gap
		$columns_gap = isset( $attr[ 'columnsGap' ] ) && ( 0 !== $attr[ 'columnsGap' ] ) && $layout !== 'list' ? '.wpzoom-blocks_portfolio-block.' . $class_unique . ' .wpzoom-blocks_portfolio-block_items-list { grid-gap:' . intval( $attr['columnsGap'] ) . 'px; }' : '';

		if( isset( $attr[ 'columnsGap' ] ) && ( 0 !== $attr[ 'columnsGap' ] ) ) {
			if( isset( $attr[ 'columnsAmount' ] ) && ! empty( $attr[ 'columnsAmount' ] ) ) {
				switch( $attr[ 'columnsAmount' ] ) {

					case 1:
						$masonry_selectors = '.wpzoom-blocks_portfolio-block.' . $class_unique . '.layout-masonry.columns-1 .wpzoom-blocks_portfolio-block_items-list .wpzoom-blocks_portfolio-block_item { margin-botton: ' . intval( $attr['columnsGap'] ) . 'px }';
					break;

					case 2:
						$masonry_selectors = '.wpzoom-blocks_portfolio-block.' . $class_unique . '.layout-masonry.columns-2 .wpzoom-blocks_portfolio-block_items-list .wpzoom-blocks_portfolio-block_item { width: calc(50% - ' . intval( $attr['columnsGap'] ) . 'px); margin:0 ' . intval( $attr['columnsGap'] ) .'px ' . intval( $attr['columnsGap'] ) .'px 0}';
					break;

					case 3:
						$masonry_selectors = '.wpzoom-blocks_portfolio-block.' . $class_unique . '.layout-masonry.columns-3 .wpzoom-blocks_portfolio-block_items-list .wpzoom-blocks_portfolio-block_item { width: calc(33.333% - ' . intval( $attr['columnsGap'] ) . 'px); margin:0 ' . intval( $attr['columnsGap'] ) .'px ' . intval( $attr['columnsGap'] ) .'px 0}';
					break;

					case 4:
						$masonry_selectors = '.wpzoom-blocks_portfolio-block.' . $class_unique . '.layout-masonry.columns-4 .wpzoom-blocks_portfolio-block_items-list .wpzoom-blocks_portfolio-block_item { width: calc(25% - ' . intval( $attr['columnsGap'] ) . 'px); margin:0 ' . intval( $attr['columnsGap'] ) .'px ' . intval( $attr['columnsGap'] ) .'px 0}';
					break;

					case 5:
						$masonry_selectors = '.wpzoom-blocks_portfolio-.' . $class_unique . '.layout-masonry.columns-5 .wpzoom-blocks_portfolio-block_items-list .wpzoom-blocks_portfolio-block_item { width: calc(20% - ' . intval( $attr['columnsGap'] ) . 'px); margin:0 ' . intval( $attr['columnsGap'] ) .'px ' . intval( $attr['columnsGap'] ) .'px 0}';
					break;

					case 6:
						$masonry_selectors = '.wpzoom-blocks_portfolio-block.' . $class_unique . '.layout-masonry.columns-6 .wpzoom-blocks_portfolio-block_items-list .wpzoom-blocks_portfolio-block_item { width: calc(16.666% - ' . intval( $attr['columnsGap'] ) . 'px); margin:0 ' . intval( $attr['columnsGap'] ) .'px ' . intval( $attr['columnsGap'] ) .'px 0}';
					break;
				}
			}
			
		}

		$masonry_columns_gap = isset( $attr[ 'columnsGap' ] ) && ( 0 !== $attr[ 'columnsGap' ] ) ? $masonry_selectors : '';

		// Responsive masonry overrides — tablet 2 cols, mobile 1 col.
		// Has to be emitted from PHP (not the static SCSS) because the
		// per-column width and the columnsGap margin come baked into one
		// rule from this same renderer. A blanket `width: 50%` in SCSS
		// at this breakpoint doesn't reset the margin, so Masonry sees
		// outerWidth = 50% + gap, and only one column fits. Using calc()
		// with the actual gap keeps the gutter while letting 2 / 1
		// columns fit properly. Scoped to this block via $class_unique.
		$masonry_responsive_css = '';
		if ( 'masonry' === $layout ) {
			$gap = isset( $attr['columnsGap'] ) ? intval( $attr['columnsGap'] ) : 0;
			$unique_selector = '.wpzoom-blocks_portfolio-block.' . $class_unique . '.layout-masonry .wpzoom-blocks_portfolio-block_items-list .wpzoom-blocks_portfolio-block_item';
			// !important is required because the default columnsGap rule
			// emitted further up the chain uses `.columns-<N>` in its
			// selector (6 classes), while this @media override only
			// matches 5 classes — without !important, the default rule's
			// higher specificity wins inside the @media context too and
			// the tablet/mobile widths never apply.
			$masonry_responsive_css .= '@media (max-width: 1024px){' . $unique_selector . '{width:calc(50% - ' . $gap . 'px) !important;}}';
			$masonry_responsive_css .= '@media (max-width: 600px){' . $unique_selector . '{width:100% !important;margin-right:0 !important;}}';
		}

		$css = sprintf(
			'<style>%s</style>',
			$general_style .
			$filter_color .
            $filter_color_hover .
			$filter_color_active .
			$filter_align .
			$filter_style .
			$post_title .
			$post_title_hover .
			$button_style .
            $button_color_hover .
			$columns_gap .
			$masonry_columns_gap .
			$masonry_responsive_css .
			$item_border_radius .
			$media_aspect_ratio .
			$layout_style .
			$mobile_style
		);

		$preloaderColor = ! empty( $attr['secondaryColor'] ) ? self::sanitize_css_value( $attr['secondaryColor'] ) : 'currentColor';		

		$preloader = '<div class="wpzoom-portfolio-preloader"><svg  width="75" version="1.1" id="L4" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 100 100" enable-background="new 0 0 0 0" xml:space="preserve">
		  <circle fill="' . esc_attr( $preloaderColor ) . '" stroke="none" cx="6" cy="50" r="6"><animate attributeName="opacity" dur="1s" values="0;1;0" repeatCount="indefinite" begin="0.1"/></circle>
		  <circle fill="' . esc_attr( $preloaderColor ) . '" stroke="none" cx="26" cy="50" r="6"><animate attributeName="opacity" dur="1s" values="0;1;0" repeatCount="indefinite" begin="0.2"/></circle>
		  <circle fill="' . esc_attr( $preloaderColor ) . '" stroke="none" cx="46" cy="50" r="6"><animate attributeName="opacity" dur="1s" values="0;1;0" repeatCount="indefinite" begin="0.3"/></circle>
		</svg></div>';

		if ( get_query_var('paged') ) {
			$paged = get_query_var('paged');
		} else if ( get_query_var('page') ) {
			$paged = get_query_var('page');
		} else {
			$paged = 1;
		}

		$adjusted_offset = ( ( $paged - 1 ) * (int)$per_page );
		$offset          = $adjusted_offset + (int)$per_page;

		$data_load_more = array(
			'categories'            => $categories,
			'class'                 => 'wpzoom-blocks_portfolio-block',
			'layout'                => $layout,
			'lightbox'              => $use_lightbox,
			'lightbox_caption'      => $lightbox_caption,
			'order'                 => $order,
			'order_by'              => $order_by,
			'per_page'              => $per_page,
			'read_more_label'       => $read_more_label,
			'show_author'           => $show_author,
			'show_background_video' => $show_video,
			'show_date'             => $show_date,
			'show_excerpt'          => $show_excerpt,
			'show_read_more'        => $show_read_more,
			'show_thumbnail'        => $show_thumbnail,
			'show_title'            => $show_title,
			'overlay_detail'        => $overlay_detail,
			'source'                => $source,
			'thumbnail_size'        => $thumbnail_size,
			'total'                 => $this->all_posts
		);
		
		$data_load_more = wp_json_encode( $data_load_more );

		// Return the final output
		return sprintf(
			'<div %s data-offset="%s" data-load-more="%s">%s<ul class="%s_items-list">%s<li class="wpzoom-preloader-container">%s</li></ul>%s</div><!--.%s-->%s',
			get_block_wrapper_attributes( array( 'class' => $classes ) ),
			$offset,
			esc_attr( $data_load_more ),
			$cats_filter,
			$class,
			$output,
			$preloader,
			$btns_wrap,
			$class,
			$css
		);

	}

	/**
	 * Returns the HTML string for all the portfolio items found matching the given query parameters.
	 *
	 * @access public
	 * @param  array  $arguments The arguments used to modify the output.
	 * @return string
	 * @since  1.0.0
	 */
	public function items_html( $arguments = null ) {
		// Setup some default values
		$defaults = array(
			'categories'            => array(),
			'offset'                => 0,
			'exclude_posts'         => array(),
			'class'                 => 'wpzoom-blocks_portfolio-block',
			'layout'                => 'grid',
			'lightbox'              => true,
			'lightbox_caption'      => false,
			'order'                 => 'desc',
			'order_by'              => 'date',
			'page'                  => get_query_var( is_front_page() ? 'page' : 'paged' ) ?: 1,
			'per_page'              => 6,
			'read_more_label'       => esc_html__(  'Read More', 'wpzoom-portfolio' ),
			'show_author'           => true,
			'show_background_video' => true,
			'show_date'             => true,
			'show_excerpt'          => true,
			'show_read_more'        => true,
			'show_thumbnail'        => true,
			'show_title'            => false,
			'overlay_detail'        => '',
			'source'                => 'portfolio_item',
			'thumbnail_size'        => 'portfolio_item-thumbnail'
		);

		// Parse the arguments to build the arguments array
		$args = wp_parse_args( $arguments, $defaults );

		// The final HTML string value
		$output = '';

		// The CSS class name with a prefix.
		// Restrict to CSS-class-safe characters so it cannot break out of the
		// single-quoted HTML attributes it is concatenated into below. If the
		// supplied value contains anything unexpected (e.g. quotes or spaces),
		// fall back to the documented default.
		$class = isset( $args[ 'class' ] ) && is_string( $args[ 'class' ] ) && preg_match( '/^[A-Za-z0-9_\-]+$/', $args[ 'class' ] )
			? $args[ 'class' ]
			: $defaults[ 'class' ];

		// The source of the posts. This can come from public requests (REST route,
		// load more), so only the supported post types may reach the query.
		$source = $args[ 'source' ];
		if ( ! in_array( $source, array( 'post', 'portfolio_item' ), true ) ) {
			$source = 'portfolio_item';
		}

		// Build a parameters array to use for the posts query
		$params = array(
			'post_status'    => 'publish',
			'order'          => $args[ 'order' ],
			'orderby'        => $args[ 'order_by' ],
			'posts_per_page' => $args[ 'per_page' ],
			'paged'          => $args[ 'page' ],
			'offset'         => $args[ 'offset' ],
			'post_type'      => $source
		);

		if( ! empty( $args['exclude_posts'] ) && count( array_filter( $args[ 'exclude_posts' ] ) ) > 0 ) {
			$params['post__not_in'] = $args['exclude_posts'];
		}

		// If filter categories were specified...
		if ( !empty( $args[ 'categories' ] ) && count( array_filter( $args[ 'categories' ] ) ) > 0 && '-1' != $args[ 'categories' ][0] ) {
			// Add them to the parameters for the query
			$params[ 'tax_query' ] = array(
				array(
					'taxonomy' => 'portfolio_item' == $source ? 'portfolio' : 'category',
					'field'    => 'term_id',
					'terms'    => $args[ 'categories' ]
				)
			);
		}

		// Normalize to a strict boolean. This value is concatenated into the
		// data-show-caption HTML attribute below; it must never carry an
		// attacker-supplied string (the load_more_items AJAX action exposes
		// $args['lightbox_caption'] to unauthenticated input). Casting here,
		// combined with esc_attr() at the sink, prevents reflected XSS while
		// preserving the legitimate "1"/"" output the frontend JS expects.
		$show_lightbox_image_caption = isset( $args[ 'lightbox_caption' ] ) ? (bool) $args[ 'lightbox_caption' ] : true;

		// Perform the query to get the desired portfolio items
		$query = new WP_Query( $params );

		// Cache the amount of pages returned by the query
		$this->result_pages = $query->max_num_pages;

		//Cache the amount of all posts
		$this->all_posts = $query->found_posts;

		$posts_ids = array();

		// If the above query returned any results...
		if ( $query->have_posts() ) {
			// Go through every portfolio item in the results...
			foreach ( $query->posts as $post ) {
				// Declare several variables to be used for outputting the portfolio item in this iteration
				$id = $post->ID;
				$permalink = esc_url( get_permalink( $post ) );
				$title = get_the_title( $post );
				$title_attr = the_title_attribute( array( 'post' => $post, 'echo' => false ) );
				
				$the_categories = get_the_terms( $id, ( 'portfolio_item' == $source ? 'portfolio' : 'category' ) );
				$no_category = get_term_by( 'slug', 'uncategorized', ( 'portfolio_item' == $source ? 'portfolio' : 'category' ) );
				
				$category = ! is_wp_error( $the_categories ) && is_array( $the_categories ) && count( $the_categories ) > 0 ? $the_categories[0]->term_id : $no_category->term_id;
				$category_classname = '';
				if( ! is_wp_error( $the_categories ) && is_array( $the_categories ) && count( $the_categories ) > 0 ) {
					foreach( $the_categories as $cat ) {
						$category_classname .= ' ' . $class . '_category-' . $cat->term_id;
					}
				}
				
				$thumbnail = get_the_post_thumbnail( $post, $args[ 'thumbnail_size' ] );
				$video_type = 'service' == get_post_meta( $id, '_wpzb_portfolio_video_type', true ) ? 'service' : 'library';
				$video_id = intval( get_post_meta( $id, '_wpzb_portfolio_video_id', true ) );
				$video_url = trim( get_post_meta( $id, '_wpzb_portfolio_video_url', true ) );
				$video = $this->get_video_embed_code( ( 'service' == $video_type ? $video_url : wp_get_attachment_url( $video_id ) ), 'library' == $video_type );
				$has_cover = ( $args[ 'show_background_video' ] && ! empty( $video ) ) || ( $args[ 'show_thumbnail' ] && ! empty( $thumbnail ) );
				$cover_class = $has_cover ? ' has-cover' : '';
				$posts_ids[] = $id;
				$post_thumbnail_url = get_the_post_thumbnail_url( $id );

				if( 'masonry' !== $args['layout'] ) {
					// Open the list item for this portfolio item
					$output .= "<li class='{$class}_item {$class}_item-$id$category_classname$cover_class'  data-category='$category'>";
				}
				else {
					// Open the list item for this portfolio item
					$output .= "<li class='{$class}_item {$class}_item-$id$category_classname$cover_class'  data-category='$category'>";
				}


				// Allow add-ons (e.g. the Inspiro Premium theme) to add a class to
				// the item wrapper — used to flag items that carry a hover-play
				// background video. Returns '' by default, so nothing changes for
				// setups without such an add-on.
				$hover_item_class = apply_filters( 'wpzoom_portfolio_block_item_class', '', $id, $args );

				// Add a wrapper article around the entire portfolio item (including the thumbnail)
				$output .= "<article class='{$class}_item-wrap portfolio_item{$hover_item_class}'>";

				// Allow add-ons to inject extra media (e.g. a video-background-on-hover
				// element) as the first child of the item. Returns '' by default.
				$output .= apply_filters( 'wpzoom_portfolio_block_item_media', '', $id, $args );

				// If the video should be shown...
				if ( $args[ 'show_background_video' ] && ! empty( $video ) ) {
					// Add it to the output
					$output .= "<div class='{$class}_item-bgvid'><div class='{$class}_item-media'>$video</div></div>";
				}
				// If the thumbnail should be shown...
				elseif ( $args[ 'show_thumbnail' ] && ! empty( $thumbnail ) ) {
					// Add it to the output
					$output .= "<div class='{$class}_item-thumbnail'>
						<div class='{$class}_item-media'>
							<a href='$permalink' title='$title_attr' rel='bookmark'>$thumbnail</a>
						</div>";
						
					$output .= '<div class="portfolio-block-entry-thumbnail-popover-content" data-show-caption="' . esc_attr( $show_lightbox_image_caption ? '1' : '' ) . '">';

					if( $args[ 'lightbox' ] ) {
						// Add the lightbox icon
						$output .= '<a class="mfp-image portfolio-block-popup-video popup_image_icon" href="'. esc_url( $post_thumbnail_url ) .'" aria-label="' . $title_attr . '">';
						$output .= "<span class='{$class}_lightbox_icon'>
										<svg xmlns='http://www.w3.org/2000/svg' height='24px' viewBox='0 -960 960 960' width='24px' fill='#fff'><path d='M140-140v-300h60v198.23L718.23-760H520v-60h300v300h-60v-198.23L241.77-200H440v60H140Z'/></svg>
									</span>";
						$output .= '</a>';
					};

					$output .= '<span class="portfolio_item-title" style="display: none;">';
					$output .= '<a href="' . esc_url( get_permalink( $id ) ) . '" title="' . esc_attr( get_the_title( $id ) ) . '">' . get_the_title( $id ) . '</a>';
					$output .= '</span>';

                    $output .= "</div>";
					$output .= "</div>";

				}

				// Add a wrapper div around just the portfolio item details (excluding the thumbnail)
				$output .= isset( $args['show_title'] ) && $args['show_title'] ?  "<div class='{$class}_item-details show-title'>" : "<div class='{$class}_item-details'>";


				if ( 'category' === $args['overlay_detail'] && in_array( $args['layout'], array( 'grid', 'masonry' ), true ) ) {
					$terms = get_the_terms( $id, 'post' === $source ? 'category' : 'portfolio' );
					$terms = is_array( $terms ) ? wp_list_filter( $terms, array( 'slug' => 'uncategorized' ), 'NOT' ) : array();
					if ( $terms ) {
						$output .= "<div class='{$class}_item-detail'>" . esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) . '</div>';
					}
				}

				// Add the portfolio item title to the output
				$output .= "<h3 class='{$class}_item-title'><a href='$permalink' title='$title_attr' rel='bookmark'>$title</a></h3>";

				// If the layout type is set to list...
				if ( 'list' == $args[ 'layout' ] ) {
					// Add a wrapper div around just the portfolio item meta if needed
					if ( $args[ 'show_author' ] || $args[ 'show_date' ] ) {
						$output .= "<div class='{$class}_item-meta'>";
					}

					// If the author should be shown...
					if ( $args[ 'show_author' ] ) {
						// Get the author details
						$author_name = get_the_author_meta( 'display_name', $post->post_author );
						$author_url = esc_url( get_author_posts_url( $post->post_author ) );
						$author_title = esc_attr( sprintf( __( 'Posts by %s', 'wpzoom-portfolio' ), $author_name ) );

						// Add the author to the output
						$output .= "<cite class='{$class}_item-author'>" . esc_html_x( 'by', 'before the portfolio item author name', 'wpzoom-portfolio' ) . " <a href='$author_url' title='$author_title' rel='author'>$author_name</a></cite>";
					}

					// If the date should be shown...
					if ( $args[ 'show_date' ] ) {
						// Get the properly formatted date
						$date = apply_filters( 'the_date', get_the_date( '', $post ), '', '', '' );
						$datetime = esc_attr( get_the_date( 'c', $post ) );
						$date_url = esc_url( get_day_link( get_the_time( 'Y', $post ), get_the_time( 'm', $post ), get_the_time( 'd', $post ) ) );
						$date_title = esc_attr( sprintf( __( 'Posted on %s', 'wpzoom-portfolio' ), $date ) );

						// Add the date to the output
						$output .= "<time datetime='$datetime' class='{$class}_item-date'>" . esc_html_x( 'on', 'before the portfolio item date', 'wpzoom-portfolio' ) . " <a href='$date_url' title='$date_title'>$date</a></time>";
					}

					// Close the portfolio item meta wrapper div if needed
					if ( $args[ 'show_author' ] || $args[ 'show_date' ] ) {
						$output .= '</div>';
					}

					// If the excerpt should be shown...
					if ( $args[ 'show_excerpt' ] ) {
						// Get the excerpt
						$raw_cont = get_the_excerpt( $post );

						// Add the excerpt to the output
						$output .= "<div class='{$class}_item-content'>$raw_cont</div>";
					}

					// If the Read More button should be shown...
					if ( $args[ 'show_read_more' ] ) {
						// Get the label for the button
						$readmore = $args[ 'read_more_label' ] ? esc_html( $args[ 'read_more_label' ] ) : esc_html__( 'Read More', 'wpzoom-portfolio' );
						$readmore_title = esc_attr__( 'Continue reading this post...', 'wpzoom-portfolio' );

						// Add the button to the output
						$output .= "<div class='{$class}_item-readmore-button'>
							<a href='$permalink' title='$readmore_title' class='wpz-portfolio-button__link'>$readmore</a>
						</div>";
					}

				}

				

				// Close the portfolio item details wrapper div
				$output .= '</div>';

				// Close the portfolio item wrapper article
				$output .= '</article>';

				// Close the list item for this portfolio item
				$output .= '</li>';
			}

			
			// Reset the WordPress post data so this block doesn't mess up the main query
			wp_reset_postdata();
		}

		$this->posts_ids = $posts_ids;

		// Return the final HTML string
		return $output;
	}

	/**
	 * Returns the HTML string for a set of static images chosen from the Media
	 * Library (the "media" Portfolio Items Source).
	 *
	 * Deliberately emits the SAME item markup as items_html() so the existing
	 * front-end JS (magnific-popup lightbox gallery, masonry, fade-in) and the
	 * existing item/overlay/masonry CSS apply with no extra code.
	 *
	 * @access public
	 * @param  array  $args The arguments used to modify the output.
	 * @return string
	 * @since  1.4.28
	 */
	public function media_items_html( $args = null ) {
		// Setup some default values
		$defaults = array(
			'images'           => array(),
			'class'            => 'wpzoom-blocks_portfolio-block',
			'layout'           => 'grid',
			'lightbox'         => true,
			'lightbox_caption' => false,
			'show_title'       => false,
			'title_on_hover'   => false,
			'show_thumbnail'   => true,
			'thumbnail_size'   => 'large',
		);

		$args = wp_parse_args( $args, $defaults );

		// Static images form a single "page" — there is no posts query, so no
		// AJAX category loading and no Load More. Resetting these mirrors what
		// items_html() caches off WP_Query and keeps the render()/JS plumbing
		// from showing a Load More button.
		$images             = is_array( $args['images'] ) ? $args['images'] : array();
		$this->result_pages = 1;
		$this->all_posts    = count( $images );
		$this->posts_ids    = array();

		if ( empty( $images ) ) {
			return '';
		}

		// Restrict the class to CSS-class-safe characters (same guard as items_html()).
		$class = isset( $args['class'] ) && is_string( $args['class'] ) && preg_match( '/^[A-Za-z0-9_\-]+$/', $args['class'] )
			? $args['class']
			: $defaults['class'];

		$thumb_size = ! empty( $args['thumbnail_size'] ) ? $args['thumbnail_size'] : 'large';
		if ( 'masonry' === $args['layout'] ) {
			$thumb_size = 'portfolio_item-masonry';
		}

		$use_lightbox     = ! empty( $args['lightbox'] );
		$lightbox_caption = ! empty( $args['lightbox_caption'] );
		$show_title       = ! empty( $args['show_title'] );
		$title_on_hover   = ! empty( $args['title_on_hover'] );

		// The expand/lightbox corner icon — identical to the one items_html() uses.
		$lightbox_icon = "<svg xmlns='http://www.w3.org/2000/svg' height='24px' viewBox='0 -960 960 960' width='24px' fill='#fff'><path d='M140-140v-300h60v198.23L718.23-760H520v-60h300v300h-60v-198.23L241.77-200H440v60H140Z'/></svg>";

		$output = '';

		foreach ( $images as $index => $img ) {
			if ( ! is_array( $img ) ) {
				continue;
			}

			$att_id  = isset( $img['id'] ) ? intval( $img['id'] ) : 0;
			$alt     = isset( $img['alt'] ) ? sanitize_text_field( $img['alt'] ) : '';
			$caption = isset( $img['caption'] ) ? (string) $img['caption'] : '';
			if ( '' === trim( $caption ) ) {
				$caption = $alt;
			}

			// The on-item overlay heading uses the image's own title (the
			// attachment post title), mirroring how post titles display for the
			// posts source. Fall back to the live attachment title (for galleries
			// saved before titles were captured), then the caption/alt so the
			// heading is never empty when "Show Title" is enabled.
			$title = isset( $img['title'] ) ? (string) $img['title'] : '';
			if ( '' === trim( $title ) && $att_id > 0 ) {
				$title = get_the_title( $att_id );
			}
			if ( '' === trim( $title ) ) {
				$title = $caption;
			}

			// Resolve the thumbnail markup and the full-size URL. Prefer the
			// attachment (gives srcset/sizes); fall back to the stored URL for
			// external images added by URL in the placeholder.
			$thumbnail = '';
			$full      = '';
			if ( $att_id > 0 ) {
				$thumbnail = wp_get_attachment_image( $att_id, $thumb_size, false, array( 'alt' => $alt ) );
				$full      = wp_get_attachment_image_url( $att_id, 'full' );
			}
			if ( empty( $thumbnail ) ) {
				$src = isset( $img['url'] ) ? $img['url'] : ( isset( $img['fullUrl'] ) ? $img['fullUrl'] : '' );
				if ( empty( $src ) ) {
					continue;
				}
				$thumbnail = '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" />';
			}
			if ( empty( $full ) ) {
				$full = isset( $img['fullUrl'] ) ? $img['fullUrl'] : ( isset( $img['url'] ) ? $img['url'] : '' );
			}

			$full         = esc_url( $full );
			$caption_attr = esc_attr( wp_strip_all_tags( $caption ) );
			$caption_html = wp_kses_post( $caption );
			$has_caption  = '' !== trim( wp_strip_all_tags( $caption ) );
			$title_html   = wp_kses_post( $title );
			$has_title    = '' !== trim( wp_strip_all_tags( $title ) );
			$item_id      = $att_id > 0 ? $att_id : ( $index + 1 );

			$output .= "<li class='{$class}_item {$class}_item-{$item_id} has-cover' data-category='all'>";
			$output .= "<article class='{$class}_item-wrap portfolio_item'>";
			$output .= "<div class='{$class}_item-thumbnail'>";

			// The image links to its full-size file; the corner lightbox icon
			// (rendered into the popover, mirroring items_html()) opens the
			// magnific gallery. This keeps the existing hover/overlay CSS and
			// the JS lightbox binding working unchanged.
			$output .= "<div class='{$class}_item-media'>";
			$output .= "<a href='{$full}' title='{$caption_attr}'>{$thumbnail}</a>";
			$output .= '</div>';

			if ( $use_lightbox ) {
				$output .= '<div class="portfolio-block-entry-thumbnail-popover-content" data-show-caption="' . ( $lightbox_caption ? '1' : '' ) . '">';
				$output .= '<a class="mfp-image portfolio-block-popup-video popup_image_icon" href="' . $full . '" aria-label="' . $caption_attr . '">';
				$output .= "<span class='{$class}_lightbox_icon'>" . $lightbox_icon . '</span>';
				$output .= '</a>';
				$output .= '<span class="portfolio_item-title" style="display: none;"><a href="' . $full . '">' . ( $has_caption ? $caption_html : esc_html( $alt ) ) . '</a></span>';
				$output .= '</div>';
			}

			$output .= '</div>'; // _item-thumbnail

			// Details panel: the overlay is always rendered (it provides the
			// grid/masonry hover tint). The title heading inside it is rendered
			// only when "Show Title" is on; the show-title class keeps the title
			// permanently visible, while "Show Title on Hover" drops that class so
			// the title reveals only on hover. "Show Title" off renders no heading.
			$details_class = ( $show_title && ! $title_on_hover ) ? "{$class}_item-details show-title" : "{$class}_item-details";
			$output .= "<div class='{$details_class}'>";
			if ( $show_title && $has_title ) {
				$output .= "<h3 class='{$class}_item-title'><a href='{$full}'>{$title_html}</a></h3>";
			}
			$output .= '</div>';

			$output .= '</article>';
			$output .= '</li>';

			$this->posts_ids[] = $item_id;
		}

		return $output;
	}

	/**
	 * Retrieve an HTML list of categories.
	 *
	 * @access public
	 * @param  array  $only Only show category items for categories included in this array.
	 * @return string
	 * @since  1.0.0
	 * @see    get_categories()
	 */
	public function list_categories( $only = array(), $post_type = 'post' ) {
		// Setup the basic query arguments
		$args = array(
			'child_of'            => 0,
			'depth'               => 0,
			'echo'                => 1,
			'exclude'             => '',
			'exclude_tree'        => '',
			'feed'                => '',
			'feed_image'          => '',
			'feed_type'           => '',
			'hide_empty'          => true,
			'hide_title_if_empty' => false,
			'hierarchical'        => true,
			'order'               => 'ASC',
			'orderby'             => 'name',
			'separator'           => '',
			'show_count'          => 0,
			'show_option_all'     => esc_html__( 'All', 'wpzoom-portfolio' ),
			'style'               => 'list',
			'use_desc_for_title'  => 1,
		);

		// If the passed $only argument is not empty...
		if ( ! empty( $only ) ) {
			// Include it in the arguments for the query
			$args[ 'include' ] = $only;
		}

		// If a portfolio taxonomy exists...
		if ( taxonomy_exists( 'portfolio' ) && 'portfolio_item' == $post_type  ) {
			// Add it to the query arguments
			$args[ 'taxonomy' ][] = 'portfolio';
		}

		// Attempt to get all the categories using the above parameters
		$categories = get_categories( $args );


		// The string that will be output
		$output = '';

		// As long as some categories were returned...
		if ( ! empty( $categories ) ) {
			// Add in the All link
			$posts_page = esc_url( str_ireplace( '%category%/', '', get_post_type_archive_link( 'portfolio_item' ) ) );
			$output .= '<li class="cat-item-all current-cat">
				<a href="' . $posts_page . '" class="wpz-portfolio-filter_link">' . esc_html__(  'All', 'wpzoom-portfolio' ) . '</a>
			</li>';

			// Filter the HTML output by the walk_category_tree() function to add needed CSS classes
			add_filter( 'category_list_link_attributes', array( $this, 'category_list_link_attributes' ), 10, 5 );
			add_filter( 'category_css_class', array( $this, 'category_css_class' ), 10, 4 );

			// Build the HTML for the categories list
			$output .= walk_category_tree( $categories, -1, $args );

			// Remove the filters added above
			remove_filter( 'category_list_link_attributes', array( $this, 'category_list_link_attributes' ) );
			remove_filter( 'category_css_class', array( $this, 'category_css_class' ) );
		}

		// Return the final output
		return $output;
	}

	/**
	 * The iframe in an embed code, and nothing else: no scripts, no event handlers, no other HTML.
	 *
	 * @param  mixed  $html Embed code from a video service.
	 * @return string
	 */
	private static function embed_iframe( $html ) {
		if ( ! is_string( $html ) || ! preg_match( '/<iframe\s[^>]*>/i', $html, $iframe ) ) {
			return '';
		}

		$iframe = wp_kses(
			$iframe[0] . '</iframe>', // without the closing tag wp_kses() may drop it
			array(
				'iframe' => array(
					'src'             => true,
					'width'           => true,
					'height'          => true,
					'title'           => true,
					'frameborder'     => true,
					'allow'           => true,
					'allowfullscreen' => true,
					'referrerpolicy'  => true,
					'loading'         => true,
				),
			),
			array( 'http', 'https' )
		);

		return false === stripos( $iframe, ' src=' ) ? '' : $iframe;
	}

	/**
	 * Returns an HTML embed code for a given video URL.
	 *
	 * @access public
	 * @param  string $url     The URL to a video to get the embed code for.
	 * @param  bool   $library Whether the URL points to a video in the local media library.
	 * @return string
	 * @since  1.0.0
	 * @see    wp_video_shortcode()
	 * @see    WP_oEmbed
	 * @see    _wp_oembed_get_object()
	 */
	public function get_video_embed_code( $url, $library = true, $autoplay = true, $loop = false ) {
		// The result that will be returned
		$result = '';

		// As long as the passed url is not empty...
		if ( ! empty( $url ) ) {
			// If the url should be treated as a media library url...
			if ( true === $library ) {
				// Get the embed code for the given url
				$embed = wp_video_shortcode( array( 'src' => $url, 'autoplay' => $autoplay, 'loop' => $loop ) );

				// As long as there is an embed code...
				if ( ! empty( $embed ) ) {
					// Filter the embed code and use it as the result
					$result = preg_replace( '/\<video([^>]+)controls="controls"\>/i', '<video$1muted="muted" disablePictureInPicture>', $embed );
				}
			}
			// Otherwise it is a url from an external service...
			else {
				// Try to get the video data for the given url. Only from the services WordPress knows: the answer is HTML,
				// and with discovery any website could send it.
				$data = _wp_oembed_get_object()->get_data( $url, array( 'discover' => false ) );

				// As long as we got back valid data...
				if ( false !== $data && isset( $data->provider_name ) ) {
					// Determine the service the video is from and the html embed code
					$service = strtolower( trim( $data->provider_name ) );
					$html = isset( $data->html ) ? self::embed_iframe( $data->html ) : '';

					// As long as there is an embed code...
					if ( ! empty( $html ) ) {
						// Setup some variables
						$autoplay = intval( $autoplay );
						$loop = intval( $loop );
						$args = '';

						// If the service is YouTube...
						if ( 'youtube' == $service ) {
							// Setup the proper arguments
							$args = "&controls=0&modestbranding=1&mute=1&autoplay=$autoplay&loop=$loop";
						}
						// If the service is Vimeo...
						elseif ( 'vimeo' == $service ) {
							// Setup the proper arguments
							$args = "&controls=0&background=1&muted=1&autoplay=$autoplay&loop=$loop";
						}

						// Filter the embed code to add extra needed arguments and use it as the result
						$result = preg_replace( '/\<iframe([^>]+)src="([^"]+)"/i', '<iframe$1src="$2' . $args . '"', $html );
					}
				}
			}
		}

		// Return the result
		return $result;
	}

	/**
	 * Adds extra needed routes in the WordPress REST API.
	 *
	 * @access public
	 * @return void
	 * @since  1.0.0
	 * @see    register_rest_route()
	 */
	public function rest_api_routes() {
		// Register the 'wpzoom-portfolio' REST API route
		register_rest_route(
			'wpzoom-blocks/v1',
			'/portfolio-posts',
			array(
				'methods' => WP_REST_Server::READABLE,
				'callback' => array( $this, 'get_rest_portfolio_posts' ),
				'permission_callback' => function() { return ''; }
			)
		);
	}

	/**
	 * Returns a REST response containing portfolio items' details for a given set of portfolio items.
	 *
	 * @access public
	 * @param  WP_REST_Request $request Full details about the request.
	 * @return array
	 * @since  1.0.0
	 */
	public function get_rest_portfolio_posts( $request ) {
		// The results that will be returned in the REST response
		$result = array();

		// As long as it is a valid request...
		if ( ! is_null( $request ) && $request instanceof WP_REST_Request ) {
			// Get the request parameters
			$params = $request->get_params();

			// As long as the parameters are not empty...
			if ( ! empty( $params ) ) {
				// Parse the parameters into variables to use for building the HTML to return
				$layout = isset( $params[ 'layout' ] ) ? $params[ 'layout' ] : 'grid';
				$order = isset( $params[ 'order' ] ) ? $params[ 'order' ] : 'desc';
				$order_by = isset( $params[ 'order_by' ] ) ? $params[ 'order_by' ] : 'date';
				$per_page = isset( $params[ 'per_page' ] ) ? intval( $params[ 'per_page' ] ) : 6;
				$page = isset( $params[ 'page' ] ) ? intval( $params[ 'page' ] ) : 1;
				$categories = isset( $params[ 'cats' ] ) && !empty( $params[ 'cats' ] ) ? explode( ',', $params[ 'cats' ] )  : array();
				$show_thumbnail = isset( $params[ 'show_thumbnail' ] ) ? boolval( $params[ 'show_thumbnail' ] ) : true;
				$thumbnail_size = isset( $params[ 'thumbnail_size' ] ) ? $params[ 'thumbnail_size' ] : 'portfolio_item-thumbnail';
				$show_background_video = isset( $params[ 'show_background_video' ] ) ? boolval( $params[ 'show_background_video' ] ) : true;
				$show_author = isset( $params[ 'show_author' ] ) ? boolval( $params[ 'show_author' ] ) : true;
				$show_date = isset( $params[ 'show_date' ] ) ? boolval( $params[ 'show_date' ] ) : true;
				$show_excerpt = isset( $params[ 'show_excerpt' ] ) ? boolval( $params[ 'show_excerpt' ] ) : true;
				$show_read_more = isset( $params[ 'show_read_more' ] ) ? boolval( $params[ 'show_read_more' ] ) : true;
				$source = isset( $params[ 'source' ] ) ? $params[ 'source' ] : 'portfolio_item';
				$exclude_posts = isset( $params['exclude'] ) && ! empty( $params['exclude'] ) ? explode( ',', $params[ 'exclude' ] ) : array();

				// Build the HTML to return
				$items = $this->items_html( array(
					'class'                 => 'wpzoom-blocks_portfolio-block',
					'layout'                => $layout,
					'order'                 => $order,
					'order_by'              => $order_by,
					'per_page'              => $per_page,
					'page'                  => $page,
					'categories'            => $categories,
					'exclude_posts'         => $exclude_posts,
					'show_thumbnail'        => $show_thumbnail,
					'thumbnail_size'        => $thumbnail_size,
					'show_background_video' => $show_background_video,
					'show_author'           => $show_author,
					'show_date'             => $show_date,
					'show_excerpt'          => $show_excerpt,
					'show_read_more'        => $show_read_more,
					'source'                => $source
				) );

				// Assign the results to return
				$result = array( 
					'items'     => $items, 
					'has_more'  => $page < $this->result_pages,
					'new_posts' => $this->posts_ids
				);
			}
		}

		// Return the portfolio items array properly formatted for a rest response
		return rest_ensure_response( $result );
	}

	/**
	 * Filters the HTML attributes applied to a category list item's anchor element.
	 *
	 * @access public
	 * @param  array   $atts     The HTML attributes applied to the list item's <a> element, empty strings are ignored.
	 * @param  WP_Term $category Term data object.
	 * @param  int     $depth    Depth of category, used for padding.
	 * @param  array   $args     An array of arguments.
	 * @param  int     $id       ID of the current category.
	 * @return array
	 * @since  1.0.0
	 */
	public function category_list_link_attributes( $atts, $category, $depth, $args, $id ) {
		$atts[ 'class' ] = 'wpz-portfolio-filter__link';

		return $atts;
	}

	/**
	 * Filters the list of CSS classes to include with each category in the list.
	 *
	 * @access public
	 * @param  array   $css_classes An array of CSS classes to be applied to each list item.
	 * @param  WP_Term $category    Term data object.
	 * @param  int     $depth       Depth of category, used for padding.
	 * @param  array   $args        An array of wp_list_categories() arguments.
	 * @return array
	 * @since  1.0.0
	 */
	public function category_css_class( $css_classes, $category, $depth, $args ) {

		$css_classes[] = 'cat-posts-total-' . $category->category_count;
		$css_classes[] = 'wpz-block-button';

		return $css_classes;
	}

	/**
	 * Filters the post type link for portfolio posts to properly include the category.
	 * Called during the WordPress `post_type_link` filter.
	 *
	 * @access public
	 * @param  string  $post_link The post's permalink.
	 * @param  WP_Post $post      A WP_Post object representing the post related to the post type link.
	 * @return string
	 * @since  1.0.0
	 * @see    get_the_terms()
	 */
	public function post_type_link_replace( $post_link, $post ) {
		// If the post type is our portfolio type and the link includes the replacement string...
		if ( 'portfolio_item' == get_post_type( $post ) && false !== stripos( $post_link, '%category%' ) ) {
			// Get the categories for the given post
			$cats = get_the_terms( $post, 'portfolio' );

			// As long as there are some categories...
			if ( false !== $cats && !is_wp_error( $cats ) ) {
				// Return the link with the replacement string replaced with the first category
				return str_ireplace( '%category%', $cats[0]->slug, $post_link );
			}
		}

		return $post_link;
	}

	/**
	 * Sets a portfolio posts' category to "Uncategorized" if no category was set on it.
	 * Called during the WordPress `save_post` hook.
	 *
	 * @access public
	 * @param  string  $post_id The post's ID.
	 * @param  WP_Post $post    A WP_Post object representing the post in question.
	 * @param  boolean $update  Whether the post is being updated (instead of added).
	 * @return void
	 * @since  1.0.0
	 * @see    get_the_terms()
	 * @see    wp_set_object_terms()
	 */
	public function set_default_object_terms( $post_id, $post, $update ) {
		// As long as the post status is Publish and the post type is our portfolio type...
		if ( 'publish' == $post->post_status && 'portfolio_item' == $post->post_type ) {
			// Get the categories for the given post
			$cats = get_the_terms( $post, 'portfolio' );

			// As long as there are no categories...
			if ( false === $cats || is_wp_error( $cats ) ) {
				// Set the category for the given post to Uncategorized
				wp_set_object_terms( $post_id, 'uncategorized', 'portfolio' );
			}
		}
	}
}
