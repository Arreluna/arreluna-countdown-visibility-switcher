<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACVS_Settings {
	const OPTION = 'acvs_style_settings';

	/**
	 * Sizes in px that can be set per device. The desktop value is stored under the key itself
	 * and the others under key_tablet and key_mobile. 'tablet' and 'mobile' are the largest
	 * default for that device; without one, the default is the desktop value.
	 */
	const SIZES = array(
		'border_radius'    => array( 'min' => 0 ),
		'block_width'      => array( 'min' => 30, 'tablet' => 100, 'mobile' => 80 ),
		'block_height'     => array( 'min' => 30, 'tablet' => 100, 'mobile' => 80 ),
		'gap'              => array( 'min' => 0, 'mobile' => 10 ),
		'number_font_size' => array( 'min' => 8, 'mobile' => 26 ),
		'label_font_size'  => array( 'min' => 8, 'tablet' => 13, 'mobile' => 11 ),
	);

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_enqueue' ) );
	}

	public static function admin_enqueue( $hook ) {
		if ( ACVS_Post_Type::POST_TYPE . '_page_acvs-styles' === $hook ) {
			wp_enqueue_style( 'acvs-admin', ACVS_URL . 'assets/css/admin.css', array(), ACVS_VERSION );
		}
	}

	public static function defaults() {
		return array(
			'font_family'      => 'inherit',
			'block_bg'         => '#ffffff',
			'block_color'      => '#000000',
			'expired_bg'       => '#eae6d9',
			'expired_color'    => '#000000',
			'border_radius'    => '7',
			'block_width'      => '120',
			'block_height'     => '120',
			'gap'              => '16',
			'number_font_size' => '28',
			'label_font_size'  => '14',
		);
	}

	public static function get() {
		$options = get_option( self::OPTION, array() );
		$options = wp_parse_args( is_array( $options ) ? $options : array(), self::defaults() );

		foreach ( self::SIZES as $key => $size ) {
			foreach ( array( 'tablet', 'mobile' ) as $device ) {
				$device_key = $key . '_' . $device;
				if ( '' === self::sanitize_size( $options, $device_key, $size['min'] ) ) {
					$desktop                = absint( $options[ $key ] );
					$options[ $device_key ] = isset( $size[ $device ] ) ? min( $desktop, $size[ $device ] ) : $desktop;
				}
			}
		}

		return $options;
	}

	public static function admin_menu() {
		add_submenu_page(
			'edit.php?post_type=' . ACVS_Post_Type::POST_TYPE,
			__( 'Countdown Styles', 'arreluna-countdown-visibility-switcher' ),
			__( 'Styles', 'arreluna-countdown-visibility-switcher' ),
			'manage_options',
			'acvs-styles',
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register_settings() {
		register_setting( 'acvs_styles', self::OPTION, array( __CLASS__, 'sanitize' ) );
	}

	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$input    = is_array( $input ) ? $input : array();
		$output   = array();
		$output['font_family']      = isset( $input['font_family'] ) ? self::sanitize_css_font_family( $input['font_family'] ) : $defaults['font_family'];
		$output['block_bg']         = isset( $input['block_bg'] ) ? sanitize_hex_color( $input['block_bg'] ) : $defaults['block_bg'];
		$output['block_color']      = isset( $input['block_color'] ) ? sanitize_hex_color( $input['block_color'] ) : $defaults['block_color'];
		$output['expired_bg']       = isset( $input['expired_bg'] ) ? sanitize_hex_color( $input['expired_bg'] ) : $defaults['expired_bg'];
		$output['expired_color']    = isset( $input['expired_color'] ) ? sanitize_hex_color( $input['expired_color'] ) : $defaults['expired_color'];

		foreach ( self::SIZES as $key => $size ) {
			$desktop        = self::sanitize_size( $input, $key, $size['min'] );
			$output[ $key ] = '' !== $desktop ? $desktop : $defaults[ $key ];

			// Empty values are kept empty, and get() replaces them with the default for the device.
			foreach ( array( '_tablet', '_mobile' ) as $suffix ) {
				$output[ $key . $suffix ] = self::sanitize_size( $input, $key . $suffix, $size['min'] );
			}
		}

		return $output;
	}

	/**
	 * Returns the size as an integer, or an empty string if it is missing or 0 where 0 makes no sense.
	 */
	protected static function sanitize_size( $input, $key, $min ) {
		if ( ! isset( $input[ $key ] ) || ! is_numeric( $input[ $key ] ) ) {
			return '';
		}

		$value = absint( $input[ $key ] );
		return 0 === $value && $min > 0 ? '' : $value;
	}

	protected static function sanitize_css_font_family( $value ) {
		$value = sanitize_text_field( wp_unslash( $value ) );
		$value = preg_replace( '/[^a-zA-Z0-9\s,\-_]/', '', $value );
		$value = trim( (string) $value );

		return '' !== $value ? $value : 'inherit';
	}

	/**
	 * Sizes section: one row per size and one column per device.
	 */
	protected static function render_sizes() {
		$options = self::get();
		$devices = array(
			''        => array( __( 'Desktop', 'arreluna-countdown-visibility-switcher' ), '' ),
			'_tablet' => array( __( 'Tablet', 'arreluna-countdown-visibility-switcher' ), __( 'Screens up to 768 px wide.', 'arreluna-countdown-visibility-switcher' ) ),
			'_mobile' => array( __( 'Mobile', 'arreluna-countdown-visibility-switcher' ), __( 'Screens up to 480 px wide.', 'arreluna-countdown-visibility-switcher' ) ),
		);
		$rows    = array(
			__( 'Border radius', 'arreluna-countdown-visibility-switcher' )    => array( 'border_radius' => '' ),
			__( 'Block size', 'arreluna-countdown-visibility-switcher' )       => array(
				'block_width'  => __( 'width', 'arreluna-countdown-visibility-switcher' ),
				'block_height' => __( 'height', 'arreluna-countdown-visibility-switcher' ),
			),
			__( 'Gap', 'arreluna-countdown-visibility-switcher' )              => array( 'gap' => '' ),
			__( 'Number font size', 'arreluna-countdown-visibility-switcher' ) => array( 'number_font_size' => '' ),
			__( 'Label font size', 'arreluna-countdown-visibility-switcher' )  => array( 'label_font_size' => '' ),
		);
		?>
		<h2 class="title"><?php esc_html_e( 'Sizes', 'arreluna-countdown-visibility-switcher' ); ?></h2>
		<div class="acvs-sizes">
			<table>
				<thead>
					<tr>
						<td></td>
						<?php foreach ( $devices as $device ) : ?>
							<th scope="col">
								<?php echo esc_html( $device[0] ); ?>
								<?php if ( '' !== $device[1] ) : ?>
									<p class="description"><?php echo esc_html( $device[1] ); ?></p>
								<?php endif; ?>
							</th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $label => $fields ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<?php foreach ( $devices as $suffix => $device ) : ?>
								<td data-device="<?php echo esc_attr( $device[0] ); ?>">
									<?php
									$separator = '';
									foreach ( $fields as $key => $part ) {
										echo esc_html( $separator );
										printf(
											'<input type="number" min="%1$s" name="%2$s" value="%3$s" class="small-text" aria-label="%4$s">',
											esc_attr( self::SIZES[ $key ]['min'] ),
											esc_attr( self::OPTION . '[' . $key . $suffix . ']' ),
											esc_attr( $options[ $key . $suffix ] ),
											esc_attr( implode( ', ', array_filter( array( $label, $part, $device[0] ) ) ) )
										);
										$separator = ' × ';
									}
									?>
									px
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<p class="description"><?php esc_html_e( 'If the blocks do not fit in one row, the last ones move to the next row. Empty a field to go back to its default value.', 'arreluna-countdown-visibility-switcher' ); ?></p>
		<?php
	}

	public static function render_page() {
		$options = self::get();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Countdown Styles', 'arreluna-countdown-visibility-switcher' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'acvs_styles' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Font family', 'arreluna-countdown-visibility-switcher' ); ?></th><td><input type="text" name="<?php echo esc_attr( self::OPTION ); ?>[font_family]" value="<?php echo esc_attr( $options['font_family'] ); ?>" class="regular-text"></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Block background', 'arreluna-countdown-visibility-switcher' ); ?></th><td><input type="color" name="<?php echo esc_attr( self::OPTION ); ?>[block_bg]" value="<?php echo esc_attr( $options['block_bg'] ); ?>"></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Block text color', 'arreluna-countdown-visibility-switcher' ); ?></th><td><input type="color" name="<?php echo esc_attr( self::OPTION ); ?>[block_color]" value="<?php echo esc_attr( $options['block_color'] ); ?>"></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Expired background', 'arreluna-countdown-visibility-switcher' ); ?></th><td><input type="color" name="<?php echo esc_attr( self::OPTION ); ?>[expired_bg]" value="<?php echo esc_attr( $options['expired_bg'] ); ?>"></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Expired text color', 'arreluna-countdown-visibility-switcher' ); ?></th><td><input type="color" name="<?php echo esc_attr( self::OPTION ); ?>[expired_color]" value="<?php echo esc_attr( $options['expired_color'] ); ?>"></td></tr>
				</table>
				<?php self::render_sizes(); ?>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
