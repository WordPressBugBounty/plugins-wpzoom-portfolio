<?php
/**
 * What WPZOOM Portfolio PRO adds to a portfolio item: a lightbox video and a hover video.
 *
 * A Video panel in the block editor's sidebar, where PRO has the real one, and a small side box in the Classic Editor.
 * Each person can hide it for good.
 *
 * @package Wpzoom_Portfolio
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

class WPZOOM_Portfolio_Metaboxes_Upsell {

	const ACTION = 'wpzoom_portfolio_hide_video_preview';

	public function __construct() {
		add_action( 'add_meta_boxes_portfolio_item', array( $this, 'add_meta_box' ), 30 );
		// After the panels of PRO and of themes.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ), 40 );
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'hide' ) );
	}

	/** Not with PRO, not in themes with videos in their own portfolio, not for people who hid it. */
	private function is_needed() {
		return ! defined( 'WPZOOM_PORTFOLIO_PRO_VERSION' )
			&& ! function_exists( 'wpzoom_portfolio_video_settings' )
			&& ! wp_script_is( 'wpz-video-panel', 'enqueued' )
			&& ! get_user_meta( get_current_user_id(), self::ACTION, true );
	}

	private static function pro_url( $campaign ) {
		return 'https://www.wpzoom.com/plugins/portfolio-pro/?utm_source=wpadmin&utm_medium=portfolio-free&utm_campaign=' . $campaign;
	}

	/** The videos PRO adds, also shown by the panel. */
	private static function videos() {
		return array(
			'lightbox' => array(
				'title' => __( 'Lightbox video', 'wpzoom-portfolio' ),
				'short' => __( 'Play the full film on click', 'wpzoom-portfolio' ),
				'text'  => __( 'Visitors watch your film without leaving your portfolio. Use YouTube, Vimeo or your own files, or let us host it.', 'wpzoom-portfolio' ),
			),
			'hover'    => array(
				'title' => __( 'Hover video', 'wpzoom-portfolio' ),
				'short' => __( 'Show a few seconds on mouse over', 'wpzoom-portfolio' ),
				'text'  => __( 'Your thumbnails come alive. A few seconds of the film play when the mouse is over it, before anyone clicks.', 'wpzoom-portfolio' ),
			),
			'hosting'  => array(
				'title'    => __( 'WPZOOM Video Hosting', 'wpzoom-portfolio' ),
				'short'    => __( '5 videos included, no ads', 'wpzoom-portfolio' ),
				'text'     => __( 'Upload your films in WordPress. We host and stream them for you.', 'wpzoom-portfolio' ),
				'features' => array(
					__( 'No ads, logos or suggested videos', 'wpzoom-portfolio' ),
					__( 'Streams in the right quality for each visitor', 'wpzoom-portfolio' ),
					__( 'Large files never touch your hosting’s upload limits', 'wpzoom-portfolio' ),
					__( 'Use a video in your portfolio or on any page', 'wpzoom-portfolio' ),
					__( '5 videos included, up to 10 minutes each', 'wpzoom-portfolio' ),
				),
			),
		);
	}

	public function enqueue() {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || 'portfolio_item' !== $screen->post_type || ! $this->is_needed() ) {
			return;
		}

		$block = $screen->is_block_editor();
		$deps  = $block ? array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-preferences' ) : array();

		wp_enqueue_style( 'wpzoom-portfolio-video-preview', WPZOOM_PORTFOLIO_URL . 'assets/admin/css/video-preview.css', $block ? array( 'wp-components' ) : array(), WPZOOM_PORTFOLIO_VERSION );
		wp_enqueue_script( 'wpzoom-portfolio-video-preview', WPZOOM_PORTFOLIO_URL . 'assets/admin/js/video-preview.js', $deps, WPZOOM_PORTFOLIO_VERSION, true );
		wp_localize_script(
			'wpzoom-portfolio-video-preview',
			'wpzoomPortfolioVideoPreview',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => self::ACTION,
				'nonce'   => wp_create_nonce( self::ACTION ),
				'videos'  => self::videos(),
				'images'  => WPZOOM_PORTFOLIO_URL . 'assets/admin/images/video-preview/',
				'url'     => self::pro_url( 'video-panel-free' ),
				'labels'  => array(
					'panel'   => __( 'Video', 'wpzoom-portfolio' ),
					'badge'   => __( 'PRO', 'wpzoom-portfolio' ),
					'button'  => __( 'Get Portfolio PRO', 'wpzoom-portfolio' ),
					'newTab'  => __( '(opens in a new tab)', 'wpzoom-portfolio' ),
					'hide'    => __( 'Hide this section', 'wpzoom-portfolio' ),
				),
			)
		);
	}

	/** The Classic Editor. */
	public function add_meta_box() {
		global $wp_meta_boxes;

		$screen = get_current_screen();
		if ( ( $screen && $screen->is_block_editor() ) || ! $this->is_needed() || isset( $wp_meta_boxes['portfolio_item']['normal']['high']['wpzoom_portfolio_video_settings'] ) ) {
			return;
		}
		add_meta_box(
			'wpzoom_portfolio_video_preview',
			__( 'Video', 'wpzoom-portfolio' ) . ' <span class="wpzp-badge">' . __( 'PRO', 'wpzoom-portfolio' ) . '</span>',
			array( $this, 'render' ),
			'portfolio_item',
			'side',
			'low'
		);
	}

	public function render() {
		foreach ( self::videos() as $video ) {
			echo '<p><strong>' . esc_html( $video['title'] ) . '</strong><br>' . esc_html( $video['text'] ) . '</p>';
		}
		?>
		<p class="wpzp-actions">
			<a class="button button-primary" href="<?php echo esc_url( self::pro_url( 'video-box-free' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Portfolio PRO', 'wpzoom-portfolio' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'wpzoom-portfolio' ); ?></span></a>
			<button type="button" class="button-link wpzp-hide"><?php esc_html_e( 'Hide this section', 'wpzoom-portfolio' ); ?></button>
		</p>
		<?php
	}

	/** Hidden for good, for this person. */
	public function hide() {
		check_ajax_referer( self::ACTION );
		update_user_meta( get_current_user_id(), self::ACTION, 1 );
		wp_send_json_success();
	}
}

new WPZOOM_Portfolio_Metaboxes_Upsell();
