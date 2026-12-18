<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Permanently deletes the countdowns and style settings of the current site.
 */
function acvs_uninstall_site() {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The post type is not registered during uninstall, and every status is needed.
	$acvs_ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'acvs_countdown' ) );
	foreach ( $acvs_ids as $acvs_id ) {
		wp_delete_post( (int) $acvs_id, true );
	}

	delete_option( 'acvs_style_settings' );
}

if ( is_multisite() ) {
	$acvs_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $acvs_sites as $acvs_site_id ) {
		switch_to_blog( $acvs_site_id );
		acvs_uninstall_site();
		restore_current_blog();
	}
} else {
	acvs_uninstall_site();
}
