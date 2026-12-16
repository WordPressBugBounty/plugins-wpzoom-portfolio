<?php
/**
 * Class Portfolio Settings Fields
 *
 * @since   1.1.0
 * @package WPZOOM_Portfolio
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class for settings page.
 */
class WPZOOM_Portfolio_Settings_Fields {
	/**
	 * @var array $options  Store all options value of the setting we've registered with register_setting()
	 */
	public static $options;

	/**
	 * @var array $fields_type
	 */
	private $fields_type = array( 'checkbox', 'select', 'multiselect', 'input', 'textarea', 'button' );

	/**
	 * The Constructor.
	 */
	public function __construct() {
		self::$options = WPZOOM_Portfolio_Settings::$options;
		// add_action( 'admin_enqueue_scripts', array( $this, 'scripts' ) );
	}

	/**
	 * Get all available fields type
	 *
	 * @return array
	 */
	public function get_fields_type() {
		return $this->fields_type;
	}

	/**
	 * The name of an option's field.
	 *
	 * @param array $args
	 * @return string
	 */
	private static function name( $args ) {
		return 'wpzoom-portfolio-settings[' . $args['label_for'] . ']';
	}

	/**
	 * The line of text below a field.
	 *
	 * @param array $args
	 * @return void
	 */
	private static function description( $args ) {
		if ( ! empty( $args['description'] ) ) {
			echo '<p class="wpzpf-hint">' . wp_kses_post( $args['description'] ) . '</p>';
		}
	}

	/**
	 * HTML for Input field type
	 *
	 * Besides the usual: prefix and suffix (text around the field), unit, placeholder, min and max.
	 *
	 * @param array $args
	 * @return void
	 */
	public function input( $args ) {
		$value    = self::parse_text_field( $args );
		$type     = isset( $args['type'] ) ? $args['type'] : 'text';
		$readonly = isset( $args['readonly'] ) && true === $args['readonly'];
		$around   = isset( $args['prefix'] ) || isset( $args['suffix'] );

		if ( isset( $args['badge'] ) ) {
			echo wp_kses_post( $args['badge'] );
		}
		$this->create_nonce_field( $args );

		echo '<div class="wpzpf-input' . ( $around ? ' wpzpf-input--around' : '' ) . ( $readonly ? ' is-readonly' : '' ) . '">';
		if ( isset( $args['prefix'] ) ) {
			echo '<span>' . esc_html( $args['prefix'] ) . '</span>';
		}
		printf( '<input type="%s" id="%s" name="%s" value="%s"', esc_attr( $type ), esc_attr( $args['label_for'] ), esc_attr( self::name( $args ) ), esc_attr( $value ) );
		foreach ( array( 'placeholder', 'min', 'max' ) as $attribute ) {
			if ( isset( $args[ $attribute ] ) ) {
				printf( ' %s="%s"', esc_attr( $attribute ), esc_attr( $args[ $attribute ] ) );
			}
		}
		echo ( $readonly ? ' readonly' : '' ) . ( self::is_disabled( $args ) ? ' disabled' : '' ) . '>';
		foreach ( array( 'suffix', 'unit' ) as $text ) {
			if ( isset( $args[ $text ] ) ) {
				echo '<span>' . esc_html( $args[ $text ] ) . '</span>';
			}
		}
		echo '</div>';
		self::description( $args );
	}

	/**
	 * HTML for Checkbox field type: a switch, or with multi and options a list of checkboxes.
	 *
	 * @param array $args
	 * @return void
	 */
	public function checkbox( $args ) {
		$name = self::name( $args );

		if ( isset( $args['badge'] ) ) {
			echo wp_kses_post( $args['badge'] );
		}
		$this->create_nonce_field( $args );

		// What is saved when nothing is checked.
		echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0">';

		if ( ! empty( $args['multi'] ) ) {
			$checked = WPZOOM_Portfolio_Settings::get( $args['label_for'] );
			$checked = is_array( $checked ) ? $checked : array();
			echo '<div class="wpzpf-checks" role="group" aria-labelledby="' . esc_attr( $args['label_for'] ) . '-label">';
			foreach ( $args['options'] as $value => $text ) {
				printf( '<label><input type="checkbox" name="%s[]" value="%s"%s> %s</label>', esc_attr( $name ), esc_attr( $value ), checked( in_array( (string) $value, $checked, true ), true, false ), esc_html( $text ) );
			}
			echo '</div>';
			self::description( $args );
			return;
		}

		printf(
			'<label class="wpzpf-switch"><input type="checkbox" id="%s" name="%s" value="1"%s%s><span></span></label>',
			esc_attr( $args['label_for'] ),
			esc_attr( $name ),
			checked( '1', self::parse_checkbox_field( $args ), false ),
			self::is_disabled( $args ) ? ' disabled' : ''
		);
		self::description( $args );
	}

	/**
	 * HTML for Select field type: pictures when the options have them (images), buttons when they are few and short,
	 * else a list.
	 *
	 * @param array $args
	 * @return void
	 */
	public function select( $args ) {
		$id       = $args['label_for'];
		$selected = (string) self::parse_select_field( $args );
		$options  = apply_filters( 'wpz-portfolio_select_' . str_replace( 'wpzoom_portfolio_settings_', '', $id ), $args['options'] );
		$images   = isset( $args['images'] ) ? $args['images'] : array();
		$disabled = self::is_disabled( $args ) ? ' disabled' : '';

		$this->create_nonce_field( $args );

		if ( $images || ( count( $options ) <= 4 && strlen( implode( '', $options ) ) <= 48 ) ) {
			if ( ! array_key_exists( $selected, $options ) ) {
				$selected = (string) key( $options );
			}
			echo '<div id="' . esc_attr( $id ) . '" class="' . ( $images ? 'wpzpf-pictures' : 'wpzpf-buttons' ) . '" role="radiogroup" aria-labelledby="' . esc_attr( $id ) . '-label">';
			foreach ( $options as $value => $text ) {
				printf( '<label><input type="radio" name="%s" value="%s"%s%s><span>', esc_attr( self::name( $args ) ), esc_attr( $value ), checked( (string) $value, $selected, false ), $disabled ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static.
				if ( isset( $images[ $value ] ) ) {
					echo '<img src="' . esc_url( $images[ $value ] ) . '" width="180" height="120" alt="">';
				}
				echo esc_html( $text ) . '</span></label>';
			}
			echo '</div>';
		} else {
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( self::name( $args ) ) . '"' . $disabled . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static.
			foreach ( $options as $value => $text ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( (string) $value, $selected, false ), esc_html( $text ) );
			}
			echo '</select>';
		}
		self::description( $args );
	}

	/**
	 * HTML for Button field type
	 *
	 * @param array $args
	 * @return void
	 */
	public function button( $args ) {
		$text        = isset( $args['text'] ) ? $args['text'] : __( 'Save Changes', 'wpzoom-portfolio' );
		$type        = isset( $args['type'] ) ? $args['type'] : 'submit';
		$button_type = isset( $args['button_type'] ) ? $args['button_type'] : 'primary large';
		$name        = isset( $args['label_for'] ) ? $args['label_for'] : 'wpzoom_rcb_button_field_submit';
		$wrap        = isset( $args['wrap'] ) ? $args['wrap'] : false;

		if ( ! is_array( $button_type ) ) {
			$button_type = explode( ' ', $button_type );
		}

		$button_shorthand = array( 'primary', 'small', 'large' );
		$classes          = array( 'button' );

		foreach ( $button_type as $t ) {
			if ( 'secondary' === $t || 'button-secondary' === $t ) {
				continue;
			}
			$classes[] = in_array( $t, $button_shorthand ) ? 'button-' . $t : $t;
		}
		// Remove empty items, remove duplicate items, and finally build a string.
		$class = implode( ' ', array_unique( array_filter( $classes ) ) );

		$id = $name;

		if ( isset( $args['badge'] ) ) {
			echo wp_kses_post( $args['badge'] ); }

		$this->create_nonce_field( $args );

		echo sprintf(
			'<input type="%s" name="%s" id="%s" class="%s" value="%s"%s>',
			esc_attr( $type ),
			esc_attr( $name ),
			esc_attr( $id ),
			esc_attr( $class ),
			esc_attr( $text ),
			( self::is_disabled( $args ) ? ' disabled' : '' )
		);

		?>

		<?php if ( isset( $args['description'] ) ) : ?>
			<p class="description">
				<?php echo wp_kses_post( $args['description'] ); ?>
			</p>
		<?php endif ?>

		<?php
	}

	/**
	 * HTML for Color Picker field: the browser's own picker, and the value next to it.
	 *
	 * @since 2.3.2
	 * @param array $args
	 * @return void
	 */
	public function colorpicker( $args ) {
		$value = strtoupper( self::parse_text_field( $args ) );
		// The picker only takes six digits.
		$full = preg_match( '/^#[0-9A-F]{3}$/', $value ) ? preg_replace( '/[0-9A-F]/', '$0$0', $value ) : $value;

		if ( isset( $args['badge'] ) ) {
			echo wp_kses_post( $args['badge'] );
		}
		$this->create_nonce_field( $args );

		printf(
			'<div class="wpzpf-color"><input type="color" value="%s" aria-labelledby="%2$s-label"><input type="text" id="%2$s" name="%3$s" value="%4$s" maxlength="7" spellcheck="false"></div>',
			esc_attr( strtolower( $full ) ),
			esc_attr( $args['label_for'] ),
			esc_attr( self::name( $args ) ),
			esc_attr( $value )
		);
		self::description( $args );
	}

	/**
	 * HTML for Subsection field type
	 *
	 * @param array $args
	 * @return void
	 */
	public function subsection( $args ) {
		echo '';
	}

	public function create_nonce_field( $args ) {
		if ( ! isset( $args['nonce'] ) ) {
			return;
		}

		$action  = isset( $args['nonce']['action'] ) ? $args['nonce']['action'] : -1;
		$name    = isset( $args['nonce']['name'] ) ? $args['nonce']['name'] : '_wpnonce';
		$referer = isset( $args['nonce']['referer'] ) ? $args['nonce']['referer'] : true;
		$echo    = isset( $args['nonce']['echo'] ) ? $args['nonce']['echo'] : true;

		wp_nonce_field( $action, $name, $referer, $echo );
	}

	/**
	 * Parse input|textarea field to prevent value change via browser dev tool.
	 *
	 * @since 1.2.1
	 * @param array $args  The field arguments
	 * @return boolean|string
	 */
	public static function parse_text_field( $args ) {

		$default_value = WPZOOM_Portfolio_Settings::get_default_option_value( $args['label_for'] );
		$value = isset( self::$options[ $args['label_for'] ] ) ? self::$options[ $args['label_for'] ] : $args['default'];

		if( wpzoom_theme_has_portfolio() ) {
			if( 'wpzoom_portfolio_root' == $args['label_for'] ) {
				$value = get_option( 'wpzoom_portfolio_root', 'project' );
			}
			if( 'wpzoom_portfolio_base' == $args['label_for'] ) {
				$value = get_option( 'wpzoom_portfolio_base', '' );
			}
		}

		if ( self::is_disabled( $args ) ) {
			self::$options[ $args['label_for'] ] = $default_value;
			WPZOOM_Portfolio_Settings::update_option( self::$options );
			return $default_value;
		}

		return sanitize_text_field( $value );
	}

	/**
	 * Parse checkbox|radio field to prevent value change via browser dev tool.
	 *
	 * @since 1.2.1
	 * @param array $args  The field arguments
	 * @return boolean|string
	 */
	public static function parse_checkbox_field( $args ) {
		$default_value = WPZOOM_Portfolio_Settings::get_default_option_value( $args['label_for'] );

		if ( empty( self::$options ) ) {
			$checked = $args['default'];
		} else {
			$checked = isset( self::$options[ $args['label_for'] ] ) ? self::$options[ $args['label_for'] ] : '0';
		}

		if ( self::is_disabled( $args ) ) {
			self::$options[ $args['label_for'] ] = $default_value;
			WPZOOM_Portfolio_Settings::update_option( self::$options );
			return $default_value;
		}

		return $checked;
	}

	/**
	 * Parse select field to prevent value change via browser dev tool.
	 *
	 * @since 1.2.1
	 * @param array $args  The field arguments
	 * @return boolean|string
	 */
	public static function parse_select_field( $args ) {
		$default_value = WPZOOM_Portfolio_Settings::get_default_option_value( $args['label_for'] );

		if ( empty( self::$options ) ) {
			$selected = $args['default'];
		} else {
			$selected = isset( self::$options[ $args['label_for'] ] ) ? self::$options[ $args['label_for'] ] : '';
		}

		if ( self::is_disabled( $args ) ) {
			self::$options[ $args['label_for'] ] = $default_value;
			WPZOOM_Portfolio_Settings::update_option( self::$options );
			return $default_value;
		}

		return $selected;
	}

	/**
	 * Check is disabled field
	 *
	 * @since 1.2.1
	 * @param array $args Field arguments
	 * @return boolean
	 */
	public static function is_disabled( $args ) {
		return isset( $args['disabled'] ) && true === $args['disabled'];
	}
}
