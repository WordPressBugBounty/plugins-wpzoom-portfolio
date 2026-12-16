<?php
/**
 * The "AI" tab of Portfolio > Settings: what Claude or ChatGPT can do with portfolio items through the free WPZOOM AI
 * Connect plugin, a one-click button to set it up, and the write-access switch the plugin's abilities read (off by
 * default).
 *
 * @package WPZOOM_Portfolio
 * @since   1.4.39
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPZOOM_Portfolio_AI {

	/** Slug recorded by AI Connect as the install source. */
	const SOURCE = 'wpzoom-portfolio';

	/** Key in the wpzoom-portfolio-settings option. */
	const WRITE_KEY = 'wpzoom_portfolio_ai_write';

	/** Settings group and tab of the AI tab. */
	const GROUP = 'wpzoom-portfolio-settings-ai';
	const TAB   = 'tab-ai';

	public static function init() {
		add_filter( 'wpzoom_pb_before_register_settings', array( __CLASS__, 'add_tab' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'styles' ), 20 );
	}

	/** Whether AI assistants may change portfolio items (the "Let AI change portfolio items" switch). */
	public static function write_enabled() {
		$options = get_option( 'wpzoom-portfolio-settings' );
		return is_array( $options ) && isset( $options[ self::WRITE_KEY ] ) && '1' === (string) $options[ self::WRITE_KEY ];
	}

	/**
	 * The button labels for WPZOOM_AI_Connect_Installer::button(), in this plugin's text domain.
	 *
	 * @return string[]
	 */
	public static function labels() {
		return array(
			'install'           => __( 'Install AI Connect', 'wpzoom-portfolio' ),
			'activate'          => __( 'Activate AI Connect', 'wpzoom-portfolio' ),
			'open'              => __( 'Connect your AI', 'wpzoom-portfolio' ),
			'installing'        => __( 'Installing AI Connect…', 'wpzoom-portfolio' ),
			'activating'        => __( 'Activating…', 'wpzoom-portfolio' ),
			'done'              => __( 'Done. Opening AI Connect…', 'wpzoom-portfolio' ),
			'failed'            => __( 'That did not work:', 'wpzoom-portfolio' ),
			'fallback'          => __( 'Install it from WordPress instead', 'wpzoom-portfolio' ),
			'error_unsupported' => __( 'WPZOOM AI Connect needs WordPress 6.9 or newer.', 'wpzoom-portfolio' ),
			'error_install'     => __( 'You are not allowed to install plugins on this site.', 'wpzoom-portfolio' ),
			'error_activate'    => __( 'You are not allowed to activate plugins on this site.', 'wpzoom-portfolio' ),
			'error_files'       => __( 'WordPress could not write the plugin files here.', 'wpzoom-portfolio' ),
			'works_with'        => __( 'Works with', 'wpzoom-portfolio' ),
			'learn_more'        => __( 'Learn more about AI Connect', 'wpzoom-portfolio' ),
			'unsupported'       => __( 'AI features need WordPress 6.9 or newer.', 'wpzoom-portfolio' ),
		);
	}

	/**
	 * Prints the install / activate / "Connect your AI" button, or nothing when the user can't take that step.
	 *
	 * @param string $class CSS classes of the button.
	 * @return bool Whether a button was printed.
	 */
	public static function button( $class = 'button button-primary' ) {
		if ( ! class_exists( 'WPZOOM_AI_Connect_Installer' ) ) {
			return false;
		}
		return WPZOOM_AI_Connect_Installer::button(
			array(
				'source' => self::SOURCE,
				'class'  => $class,
				'labels' => self::labels(),
			)
		);
	}

	/** Whether AI Connect can run on this WordPress (6.9+). */
	public static function supported() {
		return class_exists( 'WPZOOM_AI_Connect_Installer' )
			? 'unsupported' !== WPZOOM_AI_Connect_Installer::state()
			: function_exists( 'wp_register_ability' );
	}

	/**
	 * Adds the AI tab after the other Settings tabs.
	 *
	 * @param array $settings Tabs of the Settings screen.
	 * @return array
	 */
	public static function add_tab( $settings ) {
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		$settings['ai'] = array(
			'tab_id'       => self::TAB,
			'tab_title'    => __( 'Manage with AI', 'wpzoom-portfolio' ),
			'option_group' => self::GROUP,
			'option_name'  => 'wpzoom-portfolio-settings',
			'sections'     => array(
				array(
					'id'       => 'wpzoom_section_ai',
					'title'    => '', // The card has the heading.
					'page'     => self::GROUP,
					'callback' => array( __CLASS__, 'section_cb' ),
					'fields'   => array(
						array(
							'id'    => self::WRITE_KEY,
							'title' => esc_html__( 'Let AI change portfolio items', 'wpzoom-portfolio' ),
							'type'  => 'checkbox',
							'args'  => array(
								'label_for'   => self::WRITE_KEY,
								'class'       => 'wpzoom-pb-field',
								'description' => esc_html__( 'Assistants may change the categories of your projects. Off, they can only read them.', 'wpzoom-portfolio' ),
								'default'     => false,
							),
						),
					),
				),
			),
		);
		return $settings;
	}

	/**
	 * The AI card: AI Connect mark, intro, example prompts as chat messages, the AI Connect button.
	 *
	 * @param array $args Section arguments.
	 */
	public static function section_cb( $args ) {
		if ( ! class_exists( 'WPZOOM_AI_Connect_Installer' ) ) {
			return;
		}
		echo '<span id="' . esc_attr( $args['id'] ) . '"></span>';
		WPZOOM_AI_Connect_Installer::card(
			array(
				'source'  => self::SOURCE,
				'title'   => __( 'Manage your portfolio with AI', 'wpzoom-portfolio' ),
				'text'    => __( 'Connect Claude or ChatGPT to this site with the free WPZOOM AI Connect plugin, then ask in plain words. It asks you before it changes anything.', 'wpzoom-portfolio' ),
				'prompts' => array(
					__( 'Add a portfolio project called Riverside House with this photo, in the Architecture category.', 'wpzoom-portfolio' ),
					__( 'Which of my portfolio projects are still drafts? List them with their categories.', 'wpzoom-portfolio' ),
					__( 'Move the Riverside House and Lakeside Cabin projects into a new Residential category.', 'wpzoom-portfolio' ),
				),
				'labels'  => self::labels(),
			)
		);
	}

	/** A few lines of CSS for the AI tab, on the Settings screen only. */
	public static function styles( $hook ) {
		if ( false === strpos( (string) $hook, WPZOOM_PORTFOLIO_SETTINGS_PAGE ) || ! wp_style_is( 'wpzoom-portfolio-admin-style', 'enqueued' ) ) {
			return;
		}
		wp_add_inline_style(
			'wpzoom-portfolio-admin-style',
			'#' . self::TAB . ' .wpzoom-aic-card{max-width:none;margin:0;border:0;border-radius:8px;box-shadow:0 1px 2px rgba(0,0,0,.1)}'
		);
	}
}

WPZOOM_Portfolio_AI::init();
