<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACVS_Assets {
	protected static $inline_added = false;
	protected static $enqueued     = false;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_frontend_assets' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	public static function register_frontend_assets() {
		wp_register_style( 'acvs-frontend', ACVS_URL . 'assets/css/frontend.css', array(), ACVS_VERSION );
		wp_register_script( 'acvs-frontend', ACVS_URL . 'assets/js/frontend.js', array(), ACVS_VERSION, true );
	}

	public static function enqueue_frontend() {
		if ( ! wp_style_is( 'acvs-frontend', 'registered' ) ) {
			self::register_frontend_assets();
		}

		wp_enqueue_style( 'acvs-frontend' );

		if ( ! self::is_builder_edit_mode() ) {
			wp_enqueue_script( 'acvs-frontend' );
		}

		self::$enqueued = true;

		if ( ! self::$inline_added ) {
			wp_add_inline_style( 'acvs-frontend', self::inline_css() );
			self::$inline_added = true;
		}
	}

	/**
	 * Marks builder edit screens so the stylesheet leaves the "after" content visible.
	 */
	public static function body_class( $classes ) {
		if ( self::is_builder_edit_mode() ) {
			$classes[] = 'acvs-builder-edit';
		}
		return $classes;
	}

	private static function is_builder_edit_mode(): bool {
		// The URL parameters below can be added by anyone, so only trust them for editors.
		if ( ! current_user_can( 'edit_posts' ) ) {
			return false;
		}

		$params = array(
			'et_fb',             // Divi
			'fl_builder',        // Beaver Builder
			'brizy-edit',        // Brizy
			'tve',               // Thrive Architect
			'bricks',            // Bricks Builder
			'ct_builder',        // Oxygen
			'breakdance',        // Breakdance
			'vc_editable',       // WPBakery
			'elementor-preview', // Elementor preview
			'zion-builder',      // Zion Builder
			'seed_builder',      // SeedProd
		);
		foreach ( $params as $param ) {
			if ( isset( $_GET[ $param ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check.
				return true;
			}
		}
		return false;
	}

	public static function inline_css() {
		$options = ACVS_Settings::get();

		$font_family      = isset( $options['font_family'] ) ? preg_replace( '/[^a-zA-Z0-9\s,\-_]/', '', trim( (string) $options['font_family'] ) ) : 'inherit';
		$font_family      = '' !== $font_family ? $font_family : 'inherit';
		$block_bg         = ! empty( $options['block_bg'] ) ? $options['block_bg'] : '#ffffff';
		$block_color      = ! empty( $options['block_color'] ) ? $options['block_color'] : '#000000';
		$expired_bg       = ! empty( $options['expired_bg'] ) ? $options['expired_bg'] : '#eae6d9';
		$expired_color    = ! empty( $options['expired_color'] ) ? $options['expired_color'] : '#000000';

		$css = ':root{' .
			'--acvs-font-family:' . $font_family . ';' .
			'--acvs-block-bg:' . $block_bg . ';' .
			'--acvs-block-color:' . $block_color . ';' .
			'--acvs-expired-bg:' . $expired_bg . ';' .
			'--acvs-expired-color:' . $expired_color . ';' .
			self::size_vars( $options, '' ) .
		'}';

		// The same variables change with the screen, so the stylesheet only uses one name per size.
		$css .= '@media (max-width:768px){:root{' . self::size_vars( $options, '_tablet' ) . '}}';
		$css .= '@media (max-width:480px){:root{' . self::size_vars( $options, '_mobile' ) . '}}';

		return $css;
	}

	private static function size_vars( $options, $suffix ) {
		$vars = array(
			'radius'       => 'border_radius',
			'block-width'  => 'block_width',
			'block-height' => 'block_height',
			'gap'          => 'gap',
			'number-size'  => 'number_font_size',
			'label-size'   => 'label_font_size',
		);

		$css = '';
		foreach ( $vars as $name => $key ) {
			$css .= '--acvs-' . $name . ':' . absint( $options[ $key . $suffix ] ) . 'px;';
		}
		return $css;
	}
}
