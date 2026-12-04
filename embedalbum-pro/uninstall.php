<?php
/**
 * Removes the cached widget fragments, fetch locks and scheduled refreshes on every site.
 *
 * @package EmbedSocial
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes the plugin data of the current site.
 */
function embedsocial_fragment_uninstall_current_site() {
	global $wpdb;

	wp_unschedule_hook( 'embedsocial_fragment_refresh' );

	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( 'embedsocial_fragment_' ) . '%',
			$wpdb->esc_like( '_transient_embedsocial_fragment_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_embedsocial_fragment_' ) . '%'
		)
	);

	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
}

if ( ! function_exists( 'wp_unschedule_hook' ) ) {
	return;
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $embedsocial_fragment_site_id ) {
		switch_to_blog( $embedsocial_fragment_site_id );
		embedsocial_fragment_uninstall_current_site();
		restore_current_blog();
	}
} else {
	embedsocial_fragment_uninstall_current_site();
}
