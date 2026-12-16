<?php
/**
 * Class Portfolio Settings Page
 *
 * @since   1.0.5
 * @package WPZOOM_Portfolio
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class for settings page.
 */
class WPZOOM_Portfolio_Settings {
	/**
	 * Option name
	 */
	public static $option = 'wpzoom-portfolio-settings';

	/**
	 * Store all default settings options.
	 *
	 * @static
	 */
	public static $defaults = array();

	/**
	 * Store all settings options.
	 *
	 * @static
	 */
	public static $settings = array();

	/**
	 * Active Tab.
	 */
	public static $active_tab;

	/**
	 * Class WPZOOM_Portfolio_Settings_Fields instance.
	 */
	public $_fields;

	/**
	 * Store Settings options.
	 */
	public static $options = array();

	/**
	 * License key
	 */
	public static $license_key = false;

	/**
	 * License status
	 */
	public static $license_status = false;

	/**
	 * The Constructor.
	 */
	public function __construct() {
		global $pagenow;

		self::$options = get_option( self::$option );

		// Check what page we are on.
		$page = isset( $_GET['page'] ) ? sanitize_text_field( $_GET['page'] ) : '';

		if ( is_admin() ) {
			add_action( 'admin_init', array( $this, 'settings_init' ) );
			add_action( 'admin_init', array( $this, 'set_defaults' ) );
			add_filter( 'pre_update_option_' . self::$option, array( $this, 'keep_other_settings' ), 10, 2 );

			// Include admin scripts & styles
			add_action( 'admin_enqueue_scripts', array( $this, 'scripts' ) );

			// Do ajax request
			add_action( 'wp_ajax_wpzoom_reset_settings', array( $this, 'reset_settings' ) );

			// Only load if we are actually on the settings page.
			if ( WPZOOM_PORTFOLIO_SETTINGS_PAGE === $page ) {
				add_action( 'wpzoom_portfolio_admin_page', array( $this, 'settings_page' ) );
				add_action( 'admin_init', array( $this, 'update_portfolio_options' ) );
			}

			$this->_fields = new WPZOOM_Portfolio_Settings_Fields();
		}
	}
	
	public function update_portfolio_options() {
		$_wpzoom_portfolio_root = get_option( 'wpzoom_portfolio_root' );
		$_wpzoom_portfolio_base = get_option( 'wpzoom_portfolio_base' );

		if( ! wpzoom_theme_has_portfolio() ) {
			update_option( 'wpzoom_portfolio_root', self::$options['wpzoom_portfolio_root'] );
			update_option( 'wpzoom_portfolio_base', self::$options['wpzoom_portfolio_base'] );
		}
		else {
			self::$options['wpzoom_portfolio_root'] = $_wpzoom_portfolio_root;
			self::$options['wpzoom_portfolio_base'] = $_wpzoom_portfolio_base;
			self::update_option( self::$options );
		}

		flush_rewrite_rules();
	}

	/**
	 * The form has only the options that can be used now. Those of Portfolio PRO while it is inactive, or the ones the
	 * theme has instead, keep their values.
	 *
	 * @param mixed $value     What was sent.
	 * @param mixed $old_value What is saved.
	 * @return mixed
	 */
	public function keep_other_settings( $value, $old_value ) {
		global $pagenow;
		return 'options.php' === $pagenow && is_array( $value ) && is_array( $old_value ) ? $value + $old_value : $value;
	}

	/**
	 * Set default values for setting options.
	 */
	public function set_defaults() {

		// Set active tab
		self::$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'tab-general';

		self::$defaults = self::get_defaults();

		if ( empty( self::$defaults ) ) {
			return false;
		}

		// If 'wpzoom-portfolio-settings' is empty update option with defaults values
		if ( empty( self::$options ) ) {
			self::update_option( self::$defaults );
		}

		// If new setting is added, update 'wpzoom-portfolio-settings' option
		if ( ! empty( self::$options ) ) {

			$new_settings = array_diff_key( self::$defaults, self::$options );

			if ( ! empty( $new_settings ) ) {
				self::update_option( array_merge( self::$options, $new_settings ) );
				flush_rewrite_rules();
			}
		}

		return apply_filters( 'wpzoom_pb_set_settings_defaults', self::$defaults );
	}

	/**
	 * Update option value
	 *
	 * @param string|array $value
	 * @param string       $option
	 */
	public static function update_option( $value, $option = '', $autoload = null ) {
		if ( empty( $option ) ) {
			$option = self::$option;
		}		

		if ( self::$options !== false ) {
			// The option already exists, so we just update it.
			update_option( $option, $value, $autoload );
		} else {
			// The option hasn't been added yet. We'll add it with $autoload set to 'no'.
			$deprecated = null;
			$autoload   = 'no';
			add_option( $option, $value, $deprecated, $autoload );
		}
	}

	/**
	 * Get default values of setting options.
	 *
	 * @static
	 */
	public static function get_defaults() {
		$defaults = array();

		foreach ( self::$settings as $key => $setting ) {
			if ( isset( $setting['sections'] ) && is_array( $setting['sections'] ) ) {
				foreach ( $setting['sections'] as $section ) {
					if ( isset( $section['fields'] ) && is_array( $section['fields'] ) ) {
						foreach ( $section['fields'] as $field ) {
							if ( isset( $field['args']['default'] ) ) {
								$defaults[ $field['id'] ] = (string) $field['args']['default'];
							}
						}
					}
				}
			}
		}

		return $defaults;
	}

	/**
	 * Get default value by option name
	 *
	 * @param string $option_name
	 * @static
	 * @return boolean
	 */
	public static function get_default_option_value( $option_name ) {
		return isset( self::$defaults[ $option_name ] ) ? self::$defaults[ $option_name ] : false;
	}

	/**
	 * Get license key
	 *
	 * @since 1.2.0
	 * @return string The License key
	 */
	public static function get_license_key() {
		return self::$license_key;
	}

	/**
	 * Get license status
	 *
	 * @since 1.2.0
	 * @return string The License status
	 */
	public static function get_license_status() {
		return self::$license_status;
	}

	/**
	 * Get setting options
	 *
	 * @since 1.2.0
	 * @return array
	 */
	public static function get_settings() {
		return apply_filters( 'wpzoom_pb_get_settings', self::$options );
	}

	/**
	 * Get setting option value
	 *
	 * @since 1.2.0
	 * @param string $option  Option name
	 * @return string|boolean
	 */
	public static function get( $option ) {
		return isset( self::$options[ $option ] ) ? self::$options[ $option ] : false;
	}

	/**
	 * Initilize all settings
	 */
	public function settings_init() {
		$premium_badge = '<span class="wpzoom-pb-badge wpzoom-pb-field-is_premium">' . __( 'Premium', 'wpzoom-portfolio' ) . '</span>';
		$soon_badge    = '<span class="wpzoom-pb-badge wpzoom-pb-field-is_coming_soon">' . __( 'Coming Soon', 'wpzoom-portfolio' ) . '</span>';
		
		$is_portfolio_theme = wpzoom_theme_has_portfolio();

		// Saving this page rebuilds the permalinks, see update_portfolio_options().
		$portfolio_root_desc = esc_html__( 'The address of your projects. It can’t be the same as the address of a page, such as the one with your portfolio.', 'wpzoom-portfolio' );
		$portfolio_base_desc = esc_html__( 'The address of the pages that list the projects of one category.', 'wpzoom-portfolio' );
		$home                = trailingslashit( preg_replace( '#^https?://#', '', home_url() ) );

		if ( $is_portfolio_theme ) {
			$portfolio_root_desc = esc_html__( 'Set by your theme, in Theme Options > Portfolio Options > Permalinks.', 'wpzoom-portfolio' );
			$portfolio_base_desc = $portfolio_root_desc;
		}

		self::$settings = array(
			'general'     => array(
				'tab_id'       => 'tab-general',
				'tab_title'    => __( 'General', 'wpzoom-portfolio' ),
				'option_group' => 'wpzoom-portfolio-settings-general',
				'option_name'  => self::$option,
				'sections'     => array(
					array(
						'id'       => 'wpzoom_section_general',
						'title'    => __( 'General', 'wpzoom-portfolio' ),
						'page'     => 'wpzoom-portfolio-settings-general',
						'callback' => '__return_false',
						'fields'   => array(
							array(
								'id'    => 'wpzoom_portfolio_root',
								'title' => esc_html__( 'Project Address', 'wpzoom-portfolio' ),
								'type'  => 'input',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_root',
									'class'       => 'wpzoom-pb-field',
									'description' => $portfolio_root_desc,
									'prefix'      => $home,
									'suffix'      => '/' . _x( 'project-name', 'example of an address', 'wpzoom-portfolio' ),
									'default'     => 'project',
									'type'        => 'text',
									'readonly'    => $is_portfolio_theme
								),
							),
							array(
								'id'    => 'wpzoom_portfolio_base',
								'title' => esc_html__( 'Category Address', 'wpzoom-portfolio' ),
								'type'  => 'input',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_base',
									'class'       => 'wpzoom-pb-field',
									'description' => $portfolio_base_desc,
									'prefix'      => $home,
									'suffix'      => '/' . _x( 'category', 'example of an address', 'wpzoom-portfolio' ),
									'placeholder' => 'portfolio',
									'default'     => '',
									'type'        => 'text',
									'readonly'    => $is_portfolio_theme
								),
							),
						),
					),
					),
			),
			'portfolio-taxonomy' => array(
				'tab_id'       => 'portfolio-taxonomy',
				'tab_title'    => __( 'Category Pages', 'wpzoom-portfolio' ),
				'option_group' => 'wpzoom-portfolio-settings-taxonomy',
				'option_name'  => self::$option,
				'sections'     => array(
					array(
						'id'       => 'wpzoom_section_taxonomy_template',
						'title'    => __( 'Category Pages', 'wpzoom-portfolio' ),
						'page'     => 'wpzoom-portfolio-settings-taxonomy',
						'callback' => array( $this, 'section_taxonomy_template_cb' ),
						'fields'   => array(
							array(
								'id' => 'wpzoom_portfolio_settings_use_template',
								'title' => __( 'Plugin Design', 'wpzoom-portfolio' ),
								'type'  => 'checkbox',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_use_template',
									'class'       => 'wpzoom-pb-field',
									'description' => esc_html__( 'Show the projects of a category in the design below, instead of your theme’s archive page.', 'wpzoom-portfolio' ),
									'default'     => true,
									'preview'     => false,
								),
							),
							array(
								'id'    => 'wpzoom_portfolio_settings_taxonomy_layout',
								'title' => esc_html__( 'Layout', 'wpzoom-portfolio' ),
								'type'  => 'select',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_taxonomy_layout',
									'class'       => 'wpzoom-pb-field',
									'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1' ),
									'default'     => 'grid',
									'options'     => array(
										'list'    => esc_html__( 'Columns', 'wpzoom-portfolio' ),
										'grid'    => esc_html__( 'Overlay', 'wpzoom-portfolio' ),
                                        'masonry'    => esc_html__( 'Masonry', 'wpzoom-portfolio' ),
									),
								),
							),
                            array(
                                'id'    => 'wpzoom_portfolio_settings_number_posts',
                                'title' => __( 'Projects Per Page', 'wpzoom-portfolio' ),
                                'type'  => 'input',
                                'args'  => array(
                                    'label_for'   => 'wpzoom_portfolio_settings_number_posts',
                                    'class'       => 'wpzoom-pb-field',
                                    'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1' ),
                                    'min'         => 1,
                                    'default'     => 9,
                                    'type'        => 'number',
                                ),
                            ),
							array(
								'id'    => 'wpzoom_portfolio_settings_number_columns',
								'title' => __( 'Columns', 'wpzoom-portfolio' ),
								'type'  => 'input',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_number_columns',
									'class'       => 'wpzoom-pb-field',
									'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1' ),
									'min'         => 1,
									'max'         => 6,
									'default'     => 3,
									'type'        => 'number',
								),
							),
							array(
								'id'    => 'wpzoom_portfolio_settings_columns_gap',
								'title' => __( 'Columns Gap', 'wpzoom-portfolio' ),
								'type'  => 'input',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_columns_gap',
									'class'       => 'wpzoom-pb-field',
									'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1' ),
									'min'         => 0,
									'unit'        => 'px',
									'default'     => 0,
									'type'        => 'number',
								),
							),
						),
					),
					array(
						'id'       => 'wpzoom_section_taxonomy_colors',
						'title'    => __( 'Colors', 'wpzoom-portfolio' ),
						'page'     => 'wpzoom-portfolio-settings-taxonomy',
						'callback' => '__return_false',
						'fields'   => array(
							array(
								'id'    => 'wpzoom_portfolio_settings_primary_color',
								'title' => __( 'Primary Color', 'wpzoom-portfolio' ),
								'type'  => 'colorpicker',
								'args'  => array(
									'label_for' => 'wpzoom_portfolio_settings_primary_color',
									'show_if'   => array( 'wpzoom_portfolio_settings_use_template' => '1' ),
									'class'     => 'wpzoom-pb-field',
									'default'   => '#0BB4AA',
								),
							),
							array(
								'id'    => 'wpzoom_portfolio_settings_secondary_color',
								'title' => __( 'Secondary Color', 'wpzoom-portfolio' ),
								'type'  => 'colorpicker',
								'args'  => array(
									'label_for' => 'wpzoom_portfolio_settings_secondary_color',
									'show_if'   => array( 'wpzoom_portfolio_settings_use_template' => '1' ),
									'class'     => 'wpzoom-pb-field',
									'default'   => '#000',
								),
							),
						),
					),
					array(
						'id'       => 'wpzoom_section_taxonomy_fields',
						'title'    => __( 'Fields', 'wpzoom-portfolio' ),
						'page'     => 'wpzoom-portfolio-settings-taxonomy',
						'callback' => '__return_false',
						'fields'   => array(
							array(
								'id' => 'wpzoom_portfolio_settings_show_thumbnail',
								'title' => esc_html__( 'Show Thumbnail', 'wpzoom-portfolio' ),
								'type'  => 'checkbox',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_show_thumbnail',
									'class'       => 'wpzoom-pb-field',
									'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1' ),
									'default'     => true,
									'preview'     => false,
								),
							),
							array(
								'id'    => 'wpzoom_portfolio_settings_taxonomy_img_size',
								'title' => esc_html__( 'Thumbnail Size', 'wpzoom-portfolio' ),
								'type'  => 'select',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_taxonomy_img_size',
									'class'       => 'wpzoom-pb-field',
									'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1', 'wpzoom_portfolio_settings_show_thumbnail' => '1' ),
									'default'     => 'portfolio_item-thumbnail',
									'options'     => self::get_image_sizes(),
								),
							),
							array(
								'id' => 'wpzoom_portfolio_settings_show_author',
								'title' => esc_html__( 'Show Author', 'wpzoom-portfolio' ),
								'type'  => 'checkbox',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_show_author',
									'class'       => 'wpzoom-pb-field',
									'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1' ),
									'default'     => true,
									'preview'     => false,
								),
							),
							array(
								'id' => 'wpzoom_portfolio_settings_show_date',
								'title' => esc_html__( 'Show Date', 'wpzoom-portfolio' ),
								'type'  => 'checkbox',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_show_date',
									'class'       => 'wpzoom-pb-field',
									'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1' ),
									'default'     => true,
									'preview'     => false,
								),
							),
							array(
								'id' => 'wpzoom_portfolio_settings_show_excerpt',
								'title' => esc_html__( 'Show Excerpt', 'wpzoom-portfolio' ),
								'type'  => 'checkbox',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_show_excerpt',
									'class'       => 'wpzoom-pb-field',
									'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1' ),
									'default'     => true,
									'preview'     => false,
								),
							),
							array(
								'id' => 'wpzoom_portfolio_settings_show_read_more',
								'title' => esc_html__( 'Show Read More Button', 'wpzoom-portfolio' ),
								'type'  => 'checkbox',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_show_read_more',
									'class'       => 'wpzoom-pb-field',
									'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1' ),
									'default'     => true,
									'preview'     => false,
								),
							),
							array(
								'id'    => 'wpzoom_portfolio_settings_readmore_label',
								'title' => __( 'Button Label', 'wpzoom-portfolio' ),
								'type'  => 'input',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_readmore_label',
									'class'       => 'wpzoom-pb-field',
									'placeholder' => __( 'Read More', 'wpzoom-portfolio' ),
									'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1', 'wpzoom_portfolio_settings_show_read_more' => '1' ),
									'default'     => '',
									'type'        => 'text',
								),
							),
						),
					),
					array(
						'id'       => 'wpzoom_section_taxonomy_other',
						'title'    => esc_html__( 'Lightbox', 'wpzoom-portfolio' ),
						'page'     => 'wpzoom-portfolio-settings-taxonomy',
						'callback' => '__return_false',
						'fields'   => array(
							array(
								'id' => 'wpzoom_portfolio_settings_lightbox',
								'title' => esc_html__( 'Open Projects in a Lightbox', 'wpzoom-portfolio' ),
								'type'  => 'checkbox',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_lightbox',
									'class'       => 'wpzoom-pb-field',
									'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1' ),
									'default'     => true,
									'preview'     => false,
								),
							),
							array(
								'id' => 'wpzoom_portfolio_settings_lightbox_caption',
								'title' => esc_html__( 'Show Lightbox Caption', 'wpzoom-portfolio' ),
								'type'  => 'checkbox',
								'args'  => array(
									'label_for'   => 'wpzoom_portfolio_settings_lightbox_caption',
									'class'       => 'wpzoom-pb-field',
									'show_if'     => array( 'wpzoom_portfolio_settings_use_template' => '1', 'wpzoom_portfolio_settings_lightbox' => '1' ),
									'default'     => false,
									'preview'     => false,
								),
							),
						),
					),
				),
			),
		);

		$this->register_settings();
	}

	/**
	 * Register all Setting options
	 *
	 * @since 1.1.0
	 * @return boolean
	 */
	public function register_settings() {
		// filter hook
		self::$settings = apply_filters( 'wpzoom_pb_before_register_settings', self::$settings );

		if ( empty( self::$settings ) ) {
			return;
		}

		foreach ( self::$settings as $key => $setting ) {
			$this->register_setting( $setting );
		}

		return true;
	}

	/**
	 * Register Setting
	 *
	 * @since 2.3.0
	 * @param array $setting
	 * @return void
	 */
	public function register_setting( $setting ) {

		$setting['sanitize_callback'] = isset( $setting['sanitize_callback'] ) ? $setting['sanitize_callback'] : array();
		register_setting( $setting['option_group'], $setting['option_name'], $setting['sanitize_callback'] );

		if ( isset( $setting['sections'] ) && is_array( $setting['sections'] ) ) {
			foreach ( $setting['sections'] as $section ) {
				if ( ! isset( $section['id'] ) ) {
					return;
				}
				add_settings_section( $section['id'], $section['title'], $section['callback'], $section['page'] );

				if ( isset( $section['fields'] ) && is_array( $section['fields'] ) ) {
					foreach ( $section['fields'] as $field ) {
						if ( ! isset( $field['id'] ) ) {
							return;
						}

						if ( method_exists( $this->_fields, $field['type'] ) ) {
							$field['callback'] = array( $this->_fields, $field['type'] );
						} else {
							$field['callback'] = '__return_false';
						}

						add_settings_field( $field['id'], $field['title'], $field['callback'], $section['page'], $section['id'], $field['args'] );
						
					}
				}
			}
		}
	}

	/**
	 * A line icon.
	 *
	 * @param string $name Icon.
	 * @return string SVG.
	 */
	private static function icon( $name ) {
		$paths = array(
			'tab-general'        => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
			'project-pages'      => '<rect x="3" y="3.5" width="18" height="17" rx="2.5"/><path d="M7 8h10v5H7zM7 16.5h6"/>',
			'portfolio-taxonomy' => '<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><rect x="13.5" y="13.5" width="7" height="7" rx="2"/>',
			'pro-video'          => '<rect x="3" y="4.5" width="18" height="15" rx="2.5"/><path d="m10 9 5 3-5 3z"/>',
			'tab-ai'             => '<path d="M10 4.5l1.6 4.2a4 4 0 0 0 2.2 2.2L18 12.5l-4.2 1.6a4 4 0 0 0-2.2 2.2L10 20.5l-1.6-4.2a4 4 0 0 0-2.2-2.2L2 12.5l4.2-1.6a4 4 0 0 0 2.2-2.2L10 4.5z"/><path d="M18.5 2.5v4M16.5 4.5h4"/>',
			'license'            => '<circle cx="8" cy="15" r="4.5"/><path d="m11.2 11.8 8.3-8.3M16.5 6.5l2.5 2.5M14 9l2 2"/>',
			'docs'               => '<path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H20v15H5.5A1.5 1.5 0 0 0 4 19.5v-15z"/><path d="M4 19.5A1.5 1.5 0 0 0 5.5 21H20v-3"/>',
			'support'            => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.3a2.5 2.5 0 0 1 4.8.9c0 1.7-2.4 2.2-2.4 3.6M12 17h.01"/>',
			'arrow'              => '<path d="M7 17 17 7M9 7h8v8"/>',
		);
		$path = isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['tab-general'];
		return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
	}

	/**
	 * The address of this page, or of one of its tabs.
	 *
	 * @param string $tab Tab.
	 * @return string
	 */
	public static function url( $tab = '' ) {
		return admin_url( 'edit.php?post_type=portfolio_item&page=wpzoom-portfolio-settings' . ( $tab ? '&tab=' . rawurlencode( $tab ) : '' ) );
	}

	/** Whether this site has only the free plugin, and PRO would add something to it. */
	private static function shows_pro() {
		return ! defined( 'WPZOOM_PORTFOLIO_PRO_VERSION' ) && ! wpzoom_theme_has_portfolio();
	}

	/**
	 * The tabs in the order of the navigation. Portfolio PRO and others add theirs with wpzoom_pb_before_register_settings.
	 *
	 * @return array
	 */
	private static function tabs() {
		$tabs  = array_column( self::$settings, null, 'tab_id' );
		$first = array_flip( array( 'tab-general', 'project-pages', 'portfolio-taxonomy', 'pro-video' ) );
		return array_merge( array_intersect_key( array_replace( $first, array_intersect_key( $tabs, $first ) ), $tabs ), array_diff_key( $tabs, $first ) );
	}

	/**
	 * Opens the page: the navigation at the side, and the column next to it. Portfolio PRO's License page uses it too.
	 *
	 * @param string $current The tab, or license.
	 * @return void
	 */
	public static function open( $current ) {
		$on_settings = 'license' !== $current;
		$pro         = defined( 'WPZOOM_PORTFOLIO_PRO_VERSION' );
		$items       = array();

		foreach ( self::tabs() as $id => $tab ) {
			$items[ $id ] = array( $tab['tab_title'], self::url( $id ) );
		}
		if ( self::shows_pro() && ! isset( $items['project-pages'] ) ) {
			$items = array_slice( $items, 0, 1, true ) + array( 'project-pages' => array( __( 'Project Pages', 'wpzoom-portfolio' ), self::url( 'project-pages' ), true ) ) + $items;
		}
		if ( $pro ) {
			$items['license'] = array( __( 'License', 'wpzoom-portfolio' ), admin_url( 'edit.php?post_type=portfolio_item&page=wpzoom-portfolio-pro-license' ) );
		}
		?>
		<div class="wrap wpzpf">
			<h1 class="screen-reader-text"><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<hr class="wp-header-end">

			<aside class="wpzpf-side">
				<div class="wpzpf-brand">
					<img src="<?php echo esc_url( WPZOOM_PORTFOLIO_URL . 'assets/admin/images/icon.png' ); ?>" width="40" height="40" alt="">
					<div>
						<strong>WPZOOM Portfolio</strong>
						<span><?php echo esc_html( $pro ? 'PRO ' . WPZOOM_PORTFOLIO_PRO_VERSION : WPZOOM_PORTFOLIO_VERSION ); ?></span>
					</div>
				</div>

				<nav class="wpzpf-nav" aria-label="<?php esc_attr_e( 'Portfolio Settings', 'wpzoom-portfolio' ); ?>">
					<?php foreach ( $items as $id => $item ) : ?>
						<a href="<?php echo esc_url( $item[1] ); ?>"<?php echo $id === $current ? ' aria-current="page"' : ''; ?><?php echo $on_settings && 'license' !== $id ? ' data-tab="' . esc_attr( $id ) . '"' : ''; ?>>
							<?php echo self::icon( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
							<?php echo esc_html( $item[0] ); ?>
							<?php if ( ! empty( $item[2] ) ) : ?>
								<span class="wpzpf-badge"><?php esc_html_e( 'PRO', 'wpzoom-portfolio' ); ?></span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</nav>

				<nav class="wpzpf-nav wpzpf-nav--help" aria-label="<?php esc_attr_e( 'Help', 'wpzoom-portfolio' ); ?>">
					<a href="https://www.wpzoom.com/documentation/wpzoom-portfolio-grid/" target="_blank" rel="noopener">
						<?php echo self::icon( 'docs' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
						<?php esc_html_e( 'Documentation', 'wpzoom-portfolio' ); ?>
					</a>
					<a href="<?php echo esc_url( $pro ? 'https://www.wpzoom.com/support/' : 'https://wordpress.org/support/plugin/wpzoom-portfolio/' ); ?>" target="_blank" rel="noopener">
						<?php echo self::icon( 'support' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
						<?php esc_html_e( 'Support', 'wpzoom-portfolio' ); ?>
					</a>
				</nav>

				<?php if ( self::shows_pro() ) : ?>
					<a class="wpzpf-upgrade" href="<?php echo esc_url( self::pro_url( 'settings-sidebar' ) ); ?>" target="_blank" rel="noopener">
						<?php esc_html_e( 'Get Portfolio PRO', 'wpzoom-portfolio' ); ?>
						<?php echo self::icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					</a>
				<?php endif; ?>
			</aside>

			<div class="wpzpf-main">
		<?php
	}

	/**
	 * Closes what open() opened.
	 *
	 * @return void
	 */
	public static function close() {
		echo '</div></div>';
	}

	/**
	 * The page of Portfolio PRO.
	 *
	 * @param string $campaign Where the link is.
	 * @return string
	 */
	private static function pro_url( $campaign ) {
		return 'https://www.wpzoom.com/plugins/portfolio-pro/?utm_source=wpadmin&utm_medium=portfolio-free&utm_campaign=' . $campaign;
	}

	/**
	 * HTML output for Setting page
	 */
	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tabs    = self::tabs();
		$current = self::$active_tab;
		if ( ! isset( $tabs[ $current ] ) && ! ( 'project-pages' === $current && self::shows_pro() ) ) {
			$current = key( $tabs );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only what the page says after it reloads.
		$status = '';
		if ( isset( $_GET['settings-updated'] ) ) {
			$status = __( 'Settings saved.', 'wpzoom-portfolio' );
		} elseif ( isset( $_GET['wpzoom_reset_settings'] ) ) {
			$status = __( 'Settings were reset.', 'wpzoom-portfolio' );
		}
		// phpcs:enable

		self::open( $current );
		?>
		<form id="wpzoom-portfolio-settings" action="options.php" method="post">
			<?php
			// Every tab saves the same option, so one group is enough.
			$group = reset( $tabs );
			settings_fields( $group['option_group'] );

			foreach ( $tabs as $id => $tab ) :
				?>
				<div class="wpzpf-tab" id="<?php echo esc_attr( $id ); ?>"<?php echo $id === $current ? '' : ' hidden'; ?>>
					<?php array_map( array( $this, 'section' ), isset( $tab['sections'] ) ? $tab['sections'] : array() ); ?>
				</div>
				<?php
			endforeach;

			if ( self::shows_pro() && ! isset( $tabs['project-pages'] ) ) {
				$this->project_pages_preview( 'project-pages' === $current );
			}
			?>

			<div class="wpzpf-save">
				<button type="submit" class="wpzpf-button"><?php esc_html_e( 'Save Changes', 'wpzoom-portfolio' ); ?></button>
				<span class="wpzpf-status" role="status"><?php echo esc_html( $status ); ?></span>
				<button type="button" class="wpzpf-reset"><?php esc_html_e( 'Reset to defaults', 'wpzoom-portfolio' ); ?></button>
			</div>
		</form>
		<?php
		self::close();
	}

	/**
	 * A panel with the options of a section.
	 *
	 * @param array $section Section, as for add_settings_section().
	 * @return void
	 */
	private function section( $section ) {
		ob_start();
		if ( isset( $section['callback'] ) && is_callable( $section['callback'] ) ) {
			call_user_func( $section['callback'], $section );
		}
		$intro = trim( ob_get_clean() );

		// A section without a title brings a panel of its own.
		if ( empty( $section['title'] ) ) {
			echo $intro; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the callback.
			$intro = '';
		}

		$fields = isset( $section['fields'] ) && is_array( $section['fields'] ) ? $section['fields'] : array();
		if ( ! $fields && ! $intro ) {
			return;
		}
		?>
		<section class="wpzpf-card">
			<?php if ( ! empty( $section['title'] ) ) : ?>
				<h2><?php echo esc_html( $section['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $intro ) : ?>
				<div class="wpzpf-intro"><?php echo $intro; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the callback. ?></div>
			<?php endif; ?>
			<?php
			foreach ( $fields as $field ) :
				if ( ! method_exists( $this->_fields, $field['type'] ) ) {
					continue;
				}
				$args = $field['args'];
				// show_if: the other options this one depends on, id => value or values.
				$show = isset( $args['show_if'] ) ? wp_json_encode( $args['show_if'] ) : '';
				?>
				<div class="wpzpf-row wpzpf-row--<?php echo esc_attr( $field['type'] ); ?>"<?php echo $show ? ' data-show-if="' . esc_attr( $show ) . '"' : ''; ?>>
					<label class="wpzpf-label" id="<?php echo esc_attr( $field['id'] ); ?>-label" for="<?php echo esc_attr( $field['id'] ); ?>"><?php echo wp_kses_post( $field['title'] ); ?></label>
					<div class="wpzpf-control"><?php call_user_func( array( $this->_fields, $field['type'] ), $args ); ?></div>
				</div>
			<?php endforeach; ?>
		</section>
		<?php
	}

	/**
	 * What Portfolio PRO adds to project pages, in the free plugin.
	 *
	 * @param bool $is_current Whether its tab is open.
	 * @return void
	 */
	private function project_pages_preview( $is_current ) {
		?>
		<div class="wpzpf-tab" id="project-pages" data-no-save<?php echo $is_current ? '' : ' hidden'; ?>>
			<section class="wpzpf-card wpzpf-pro">
				<h2><?php esc_html_e( 'Open Projects in a Modal', 'wpzoom-portfolio' ); ?></h2>
				<p class="wpzpf-intro"><?php esc_html_e( 'Projects open over your portfolio without a page load: the video at the top, the details and content below, and Previous / Next to browse. It works with any theme.', 'wpzoom-portfolio' ); ?></p>
				<img src="<?php echo esc_url( WPZOOM_PORTFOLIO_URL . 'assets/images/project-modal-preview.jpg' ); ?>" width="920" height="762" alt="<?php esc_attr_e( 'A project open in a modal', 'wpzoom-portfolio' ); ?>" loading="lazy">
				<a class="wpzpf-button" href="<?php echo esc_url( self::pro_url( 'settings-project-pages' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Portfolio PRO', 'wpzoom-portfolio' ); ?></a>
			</section>
		</div>
		<?php
	}

	/**
	 * Enqueue scripts and styles
	 *
	 * @param string $hook
	 */
	public function scripts( $hook ) {
		wp_enqueue_style(
			'wpzoom-portfolio-admin-css',
			untrailingslashit( WPZOOM_PORTFOLIO_URL ) . '/assets/admin/css/admin.css',
			array(),
			WPZOOM_PORTFOLIO_VERSION
		);

		$is_settings = false !== strpos( $hook, WPZOOM_PORTFOLIO_SETTINGS_PAGE );

		if ( $is_settings || false !== strpos( $hook, 'wpzoom-portfolio-pro-license' ) ) {
			wp_enqueue_style(
				'wpzoom-portfolio-admin-style',
				untrailingslashit( WPZOOM_PORTFOLIO_URL ) . '/assets/admin/css/style.css',
				array(),
				WPZOOM_PORTFOLIO_VERSION
			);
		}

		if ( $is_settings ) {
			wp_enqueue_script(
				'wpzoom-portfolio-admin-script',
				untrailingslashit( WPZOOM_PORTFOLIO_URL ) . '/assets/admin/js/script.js',
				array(),
				WPZOOM_PORTFOLIO_VERSION,
				true
			);

			wp_localize_script(
				'wpzoom-portfolio-admin-script',
				'WPZOOM_Settings',
				array(
					'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
					'ajax_nonce' => wp_create_nonce( 'wpzoom-reset-settings-nonce' ),
					'unsaved'    => __( 'Unsaved changes', 'wpzoom-portfolio' ),
					'confirm'    => __( 'Reset all settings to their defaults?', 'wpzoom-portfolio' ),
					'failed'     => __( 'The settings could not be reset. Reload the page and try again.', 'wpzoom-portfolio' ),
				)
			);
		}
	}

	/**
	 * Reset settings to default values
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function reset_settings() {
		check_ajax_referer( 'wpzoom-reset-settings-nonce', 'security' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		$defaults = self::get_defaults();

		if ( empty( $defaults ) ) {
			$response = array(
				'status'  => '304',
				'message' => 'NOT',
			);

			wp_send_json_error( $response );
		}

		$response = array(
			'status'  => '200',
			'message' => 'OK',
		);

		self::update_option( $defaults );

		wp_send_json_success( $response );
	}

	public function get_image_sizes() {

		global $_wp_additional_image_sizes;

		$sizes = array();
		$sizes['full'] = 'Full';

		$wp_image_sizes = get_intermediate_image_sizes();

		foreach( $wp_image_sizes as $size ) {
			$sizes[ $size ] = ucfirst( str_replace( array( 'portfolio_item-', 'portfolio_item', '_', '-' ), array( 'portfolio ', 'portfolio', ' ', ' ' ), $size ) );
		}

		return $sizes;

	}
}

new WPZOOM_Portfolio_Settings();