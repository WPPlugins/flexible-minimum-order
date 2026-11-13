<?php
/**
 * Uninstall handler for ShopBoost – WooCommerce Toolkit.
 *
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Two levels, deliberately:
 *
 * 1. Always — stop anything of ours that could keep running or keep another
 *    plugin held down: scheduled events, the recovery must-use plugin, the
 *    quarantine list, and our transients. None of that is user content, and
 *    leaving it behind is what turns a deleted plugin into a mystery bug.
 *
 * 2. Only when the admin explicitly ticked "Delete all ShopBoost data" —
 *    drop the tables and remove every stored option and meta key. Settings,
 *    redirects, checkout fields, size charts, quick orders and collected
 *    addresses are the shop's own content, so they are kept by default:
 *    deleting a plugin to reinstall it must not destroy the work behind it.
 *
 * @package Flexible_Minimum_Order
 */

// Only ever run as a real WordPress uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Clean up one site.
 *
 * @return void
 */
function flexmior_uninstall_site() {
	global $wpdb;

	// ── 1. Always ────────────────────────────────────────────────────────────

	foreach ( array(
		'flexmior_price_tracking_cron',
		'flexmior_email_sync',
		'flexmior_auto_scan_urls',
		'flexmior_perf_prune',
		'flexmior_photo_cleanup',
	) as $flexmior_hook ) {
		wp_clear_scheduled_hook( $flexmior_hook );
	}

	// The Health & Load Guard's recovery must-use plugin must never outlive the
	// plugin that manages it, or quarantined plugins stay down with no way back.
	$flexmior_mu_dir = defined( 'WPMU_PLUGIN_DIR' ) ? WPMU_PLUGIN_DIR : WP_CONTENT_DIR . '/mu-plugins';
	$flexmior_mu     = $flexmior_mu_dir . '/flexmior-load-guard.php';
	if ( file_exists( $flexmior_mu ) ) {
		wp_delete_file( $flexmior_mu );
	}
	delete_option( 'flexmior_perf_quarantine' );

	// Our transients are pure cache; clearing them is never destructive.
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			'_transient_' . $wpdb->esc_like( 'flexmior_' ) . '%',
			'_transient_timeout_' . $wpdb->esc_like( 'flexmior_' ) . '%'
		)
	);

	// ── 2. Only on explicit opt-in ───────────────────────────────────────────

	if ( ! get_option( 'flexmior_remove_data_on_uninstall' ) ) {
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return;
	}

	foreach ( array(
		'flexmior_redirects',
		'flexmior_checkout_fields',
		'flexmior_size_charts',
		'flexmior_quick_orders',
		'flexmior_subscribers',
		'flexmior_price_history',
		'flexmior_price_subscribers',
		'flexmior_perf_samples',
		'flexmior_perf_plugins',
		'flexmior_perf_events',
		'flexmior_withdrawals',
	) as $flexmior_table ) {
		$flexmior_name = $wpdb->prefix . $flexmior_table;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is built from $wpdb->prefix and a fixed list.
		$wpdb->query( "DROP TABLE IF EXISTS `{$flexmior_name}`" );
	}

	// Every option, post meta and user meta this plugin writes is prefixed, so a
	// pattern delete is both complete and future-proof against a missed name.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'flexmior_' ) . '%' ) );
	// The one option written before 1.9.0 without the flexmior_ prefix, so the pattern above misses it.
	delete_option( 'flexible_minimum_order_analytics' );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_flexmior_' ) . '%' ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like( 'flexmior_' ) . '%' ) );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	// Customer-uploaded product photos live as files, not rows.
	$flexmior_uploads = wp_upload_dir();
	flexmior_rrmdir( trailingslashit( $flexmior_uploads['basedir'] ) . 'flexmior-photos' );
}

/**
 * Recursively delete a directory inside wp-content/uploads.
 *
 * @param string $dir Absolute path.
 * @return void
 */
function flexmior_rrmdir( $dir ) {
	if ( '' === $dir || ! is_dir( $dir ) ) {
		return;
	}
	$items = glob( trailingslashit( $dir ) . '*' );
	if ( is_array( $items ) ) {
		foreach ( $items as $item ) {
			if ( is_dir( $item ) ) {
				flexmior_rrmdir( $item );
			} else {
				wp_delete_file( $item );
			}
		}
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- removing our own emptied upload folder.
	@rmdir( $dir );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $flexmior_site_id ) {
		switch_to_blog( $flexmior_site_id );
		flexmior_uninstall_site();
		restore_current_blog();
	}
} else {
	flexmior_uninstall_site();
}
