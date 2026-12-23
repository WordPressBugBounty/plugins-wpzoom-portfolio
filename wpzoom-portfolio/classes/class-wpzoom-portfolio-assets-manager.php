<?php
/**
 * WPZOOM Portfolio Assets Manager
 *
 * @since   1.3.2
 * @package WPZOOM_Portfolio
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WPZOOM_Portfolio_Assets_Manager' ) ) {

	/**
	 * Main WPZOOM_Portfolio_Assets_Manager Class.
	 *
	 * @since 1.3.2
	 */
	class WPZOOM_Portfolio_Assets_Manager {

		/**
		 * This class instance.
		 *
		 * @var WPZOOM_Portfolio_Assets_Manager
		 * @since 1.3.2
		 */
		private static $instance;

		/**
		 * Provides singleton instance.
		 *
		 * @since 1.3.2
		 * @return self instance
		 */
		public static function instance() {			

			if ( null === self::$instance ) {
				self::$instance = new WPZOOM_Portfolio_Assets_Manager();
			}

			return self::$instance;
		}

		/**
		 * The Constructor.
		 */
		public function __construct() {

			add_action( 'enqueue_block_assets', array( $this, 'enqueue_frontend_styles' ) );
			add_action( 'enqueue_block_assets', array( $this, 'enqueue_google_fonts' ) );
			add_action( 'init', array( $this, 'clean_fonts_folder' ) );

			// Blocks in patterns, templates and widgets, which are not in the content of the page.
			add_filter( 'render_block_wpzoom-blocks/portfolio', array( $this, 'enqueue_for_rendered_block' ) );
			add_filter( 'render_block_wpzoom-blocks/portfolio-layouts', array( $this, 'enqueue_for_rendered_block' ) );
			
			//Enqueue google fonts to editor
			add_action( 'enqueue_block_editor_assets', array( $this, 'load_google_fonts_to_editor' ), 1 );
			

		}

		/**
		 * Whether a portfolio block was rendered on this page.
		 *
		 * @var bool
		 */
		private $is_block_rendered = false;

		/**
		 * Load the assets of a block that was just rendered.
		 *
		 * Block themes render the whole page before wp_enqueue_scripts. The assets are added there then, in their usual
		 * order, and only here when that has passed.
		 *
		 * @param  string $html Block HTML.
		 * @return string
		 */
		public function enqueue_for_rendered_block( $html ) {
			if ( is_admin() || $this->is_block_rendered ) {
				return $html;
			}

			$this->is_block_rendered = true;

			if ( did_action( 'wp_enqueue_scripts' ) ) {
				$this->enqueue_frontend_styles();
			}

			return $html;
		}

		public function enqueue_frontend_styles() {

			$should_enqueue =
				$this->is_block_rendered ||
				has_block( 'wpzoom-blocks/portfolio' ) ||
				has_block( 'wpzoom-blocks/portfolio-layouts' ) ||
				is_tax( 'portfolio' ) ||
				self::has_wpzoom_portfolio_shortcode();

			if( ! $should_enqueue ) {
				return;
			}

			$this->enqueue_portfolio_assets();

			if ( $this->is_block_rendered ) {
				wp_enqueue_script( 'masonry' );
				wp_enqueue_style( 'wpzoom-blocks-css-style-portfolio' );
			}

		}

		/**
		 * Enqueue the portfolio frontend assets (lightbox + the script that
		 * powers category filtering, masonry layout and AJAX "Load More").
		 *
		 * Kept public and separate from the content-detection gate in
		 * enqueue_frontend_styles() so render paths that can't be detected via
		 * post content — e.g. the Elementor "Portfolio Layout" widget, where the
		 * shortcode is generated at render time — can force the assets to load.
		 *
		 * @since  1.4.27
		 * @return void
		 */
		public function enqueue_portfolio_assets() {

			wp_enqueue_style(
				'magnificPopup',
				WPZOOM_PORTFOLIO_URL . 'assets/css/magnific-popup.css',
				array(),
				WPZOOM_PORTFOLIO_VERSION
			);

			wp_enqueue_script(
				'magnificPopup',
				WPZOOM_PORTFOLIO_URL . 'assets/js/jquery.magnific-popup.min.js',
				array( 'jquery' ),
				WPZOOM_PORTFOLIO_VERSION,
				true
			);

			wp_enqueue_script(
				'wpzoom-portfolio-block',
				WPZOOM_PORTFOLIO_URL . 'assets/js/wpzoom-portfolio.js',
				array( 'jquery', 'wp-util' ),
				WPZOOM_PORTFOLIO_VERSION,
				true
			);

			wp_localize_script(
				'wpzoom-portfolio-block',
				'WPZoomPortfolioBlock',
				array(
					'ajaxURL'       => admin_url( 'admin-ajax.php' ),
					'loadingString' => esc_html__( 'Loading...', 'wpzoom-portfolio' )
				)
			);

		}

		/**
		 * Check the post content has wpzoom portfolio shortcode
		 *
		 * @since  1.3.2
		 * @param  int         $post_id The post ID.
		 * @param  boolean|int $content The post content.
		 * @return boolean     Return true if post content has portfolio shortcode, else return false.
		 */
		public static function has_wpzoom_portfolio_shortcode( $post_id = 0, $content = '' ) {
			
			$post_id = $post_id > 0 ? $post_id : get_the_ID();
			
			if ( empty( $content ) ) {
				$content = get_post_field( 'post_content', $post_id );
			}

			if ( $content ) {			
				if ( has_shortcode( $content, 'wpzoom_block_portfolio' ) || has_shortcode( $content, 'wpzoom_portfolio_layout' ) ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Remove files that are not fonts or stylesheets from the local fonts folder, once.
		 *
		 * Versions up to 1.5.0 could save any type of file there, always in the folder itself or one level down.
		 *
		 * @since  1.5.1
		 * @return void
		 */
		public function clean_fonts_folder() {
			if ( get_site_option( 'wpzoom_portfolio_fonts_cleaned' ) ) {
				return;
			}

			// The same folder as in WPTT_WebFont_Loader.
			$folder = untrailingslashit( apply_filters( 'wptt_get_local_fonts_base_path', WP_CONTENT_DIR ) );
			$name   = apply_filters( 'wptt_get_local_fonts_subfolder_name', 'fonts' );
			$done   = true;

			// Without a folder of their own the fonts are among other files, which must not be removed.
			if ( $name && is_dir( $folder . '/' . $name ) ) {
				$folder  = $folder . '/' . $name;
				$folders = array( $folder );

				foreach ( array_diff( (array) scandir( $folder ), array( '.', '..' ) ) as $entry ) {
					if ( is_dir( $folder . '/' . $entry ) && ! is_link( $folder . '/' . $entry ) ) {
						$folders[] = $folder . '/' . $entry;
					}
				}

				foreach ( $folders as $path ) {
					foreach ( array_diff( (array) scandir( $path ), array( '.', '..' ) ) as $entry ) {
						$file = $path . '/' . $entry;

						// Some servers run a file like name.php.woff2 as PHP.
						$is_safe = preg_match( '/\.(css|woff2?|ttf|otf|eot)\z/i', $entry ) && ! preg_match( '/\.ph[a-z0-9]*\./i', $entry );

						if ( ! $is_safe && is_file( $file ) ) {
							wp_delete_file( $file );
							clearstatcache( true, $file );
							$done = $done && ! file_exists( $file );
						}
					}
				}
			}

			if ( $done ) {
				update_site_option( 'wpzoom_portfolio_fonts_cleaned', 1 );
			}
		}

		/**
		 * Get a font name that is safe to use in the Google Fonts URL.
		 *
		 * Block attributes can be set to anything by whoever edits the post. A name with other characters than
		 * letters, numbers, spaces and dashes is not a Google font, so it is dropped and not cleaned.
		 *
		 * @since  1.5.1
		 * @param  mixed  $font_family The font name from the block attributes.
		 * @return string The font name, or an empty string if it is not valid.
		 */
		public static function sanitize_font_family( $font_family ) {
			if ( ! is_string( $font_family ) || ! preg_match( '/\A[a-z0-9][a-z0-9 -]*\z/i', $font_family ) ) {
				return '';
			}

			return $font_family;
		}

		/**
		 * Load google fonts for the block
		 *
		 * @since  1.3.2
		 */
		public function enqueue_google_fonts() {

			global $post;

			if ( ! isset( $post ) || ! is_object( $post ) ) {
				return;
			}

			$google_fonts = $wp_google_fonts = $font_families = array();

			$blocks = parse_blocks( $post->post_content );

			foreach ( $blocks as $index => $block ) {

				if ( 'wpzoom-blocks/portfolio' === $block['blockName'] ) {
					if( isset( $block['attrs']['fontFamily'] ) && 'Default' != $block['attrs']['fontFamily'] ) {
						$wp_google_fonts[] = $block['attrs']['fontFamily'];
					}
					foreach ( array( 'filterFontFamily', 'postTitleFontFamily', 'btnFontFamily' ) as $attribute ) {
						$google_font = self::sanitize_font_family( isset( $block['attrs'][ $attribute ] ) ? $block['attrs'][ $attribute ] : '' );

						if ( '' !== $google_font && 'Default' !== $google_font ) {
							$google_fonts[] = $google_font;
						}
					}
				}

			}

			if( empty( $google_fonts ) && empty( $wp_google_fonts ) ) {
				return;
			}

			if( !empty( $wp_google_fonts ) ) {
				if( function_exists( 'wp_enqueue_fonts' ) ) {
					wp_enqueue_fonts( $wp_google_fonts );
				}
			}
			
			if( !empty( $google_fonts ) ) {
				foreach( $google_fonts as $google_font ) {
					$google_font = str_replace( '-', ' ', $google_font );
					$google_font = ucwords( $google_font );
					$google_font = str_replace( ' ', '+', $google_font );
					
					$font_families[] = $google_font . ':wght@300;400;500;600;700';
				}
	
				$fonts_url = add_query_arg( array(
					'family' => implode( '&family=', $font_families ),
					'display' => 'swap',
				), 'https://fonts.googleapis.com/css2' );
	
				wp_enqueue_style(
					'wpzoom-portfolio-block-google-fonts',
					wptt_get_webfont_url( esc_url_raw( $fonts_url ) ),
					array(),
					WPZOOM_PORTFOLIO_VERSION
				);
			}

		}

		public function load_google_fonts_to_editor() {

			wp_enqueue_style( 
				'wpzoom-portfolio-google-fonts', 
				WPZOOM_PORTFOLIO_URL . '/assets/admin/css/editor-google-fonts.css',
				array(), 
				WPZOOM_PORTFOLIO_VERSION
			);

		}

	}

}

WPZOOM_Portfolio_Assets_Manager::instance();