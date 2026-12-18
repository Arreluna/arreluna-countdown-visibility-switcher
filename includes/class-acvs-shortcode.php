<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACVS_Shortcode {
	public static function init() {
		add_shortcode( 'acvs_countdown', array( __CLASS__, 'render' ) );
	}

	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'acvs_countdown'
		);

		$post_id = absint( $atts['id'] );
		if ( ! $post_id || ACVS_Post_Type::POST_TYPE !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
			return '';
		}

		$meta = ACVS_Post_Type::get_meta( $post_id );
		if ( isset( $meta['status'] ) && 'inactive' === $meta['status'] ) {
			return current_user_can( 'edit_post', $post_id ) ? '<!-- ACVS countdown is inactive. -->' : '';
		}

		ACVS_Assets::enqueue_frontend();
		$duration = ACVS_Post_Type::get_duration( $meta );
		if ( $duration < 1 ) {
			$duration = HOUR_IN_SECONDS;
		}

		$fixed_ts = 0;
		if ( 'fixed' === $meta['mode'] ) {
			$fixed_datetime = ACVS_Post_Type::validate_datetime( $meta['fixed_datetime'] );
			if ( '' === $fixed_datetime ) {
				// Incomplete setup: the styles are already enqueued, so "after" content stays hidden.
				return current_user_can( 'edit_post', $post_id ) ? '<!-- ACVS countdown has no valid end date. -->' : '';
			}
			$dt       = new DateTimeImmutable( $fixed_datetime, wp_timezone() );
			$fixed_ts = $dt->getTimestamp() * 1000;
		}

		// Sites in subdirectories share the browser storage of their domain, so the key includes the site path.
		$site_path   = untrailingslashit( (string) wp_parse_url( get_option( 'home' ), PHP_URL_PATH ) );
		$storage_key = $post_id . '_v' . absint( $meta['storage_version'] );

		$config = array(
			'id'               => $post_id,
			'mode'             => $meta['mode'],
			'duration'         => $duration,
			'fixedTimestamp'   => $fixed_ts,
			'action'           => $meta['action'],
			'redirectUrl'      => $meta['redirect_url'],
			'expiredDisplay'   => $meta['expired_display'],
			'storageKey'       => 'acvs_expiration_' . substr( md5( $site_path ), 0, 8 ) . '_' . $storage_key,
			'legacyStorageKey' => 'acvs_expiration_' . $storage_key,
			'beforeClass'      => 'acvs-before-' . $post_id,
			'afterClass'       => 'acvs-after-' . $post_id,
		);

		$units = array(
			'days'    => array( 'show' => ! empty( $meta['show_days'] ),    'label' => $meta['label_days'] ),
			'hours'   => array( 'show' => ! empty( $meta['show_hours'] ),   'label' => $meta['label_hours'] ),
			'minutes' => array( 'show' => ! empty( $meta['show_minutes'] ), 'label' => $meta['label_minutes'] ),
			'seconds' => array( 'show' => ! empty( $meta['show_seconds'] ), 'label' => $meta['label_seconds'] ),
		);

		ob_start();
		?>
		<div class="acvs-countdown" data-acvs-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" role="timer">
			<div class="acvs-countdown__wrapper">
				<?php foreach ( $units as $key => $unit ) : ?>
					<?php if ( $unit['show'] ) : ?>
						<div class="acvs-countdown__block" data-acvs-unit="<?php echo esc_attr( $key ); ?>">
							<span class="acvs-countdown__number">00</span>
							<small class="acvs-countdown__label"><?php echo esc_html( $unit['label'] ); ?></small>
						</div>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
