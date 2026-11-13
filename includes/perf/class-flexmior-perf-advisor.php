<?php
/**
 * Health & Load Guard — recommendations advisor.
 *
 * A curated checklist of the performance and stability measures that matter most
 * for a WooCommerce shop — the kind that prevent the PHP-FPM worker exhaustion
 * behind a "503 max children" outage. Where it can be checked from PHP, each item
 * reports its live state (good / needs attention); the rest the owner ticks off
 * himself. Manual ticks are stored per site so progress is remembered.
 *
 * An item counts as satisfied when it is auto-detected as good OR the owner has
 * ticked it — so the progress figure reflects reality, not just clicks.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Perf advisor.
 */
class Flexmior_Perf_Advisor {

	/**
	 * Option storing the keys the owner has ticked.
	 */
	const DONE_OPTION = 'flexmior_perf_reco_done';

	/**
	 * The ticked-off keys.
	 *
	 * @return string[]
	 */
	public static function done_keys() {
		$v = get_option( self::DONE_OPTION, array() );
		return is_array( $v ) ? $v : array();
	}

	/**
	 * Tick or untick a recommendation.
	 *
	 * @param string $key  Recommendation key.
	 * @param bool   $done Whether it is done.
	 * @return bool Whether the key was valid.
	 */
	public static function set_done( $key, $done ) {
		$valid = wp_list_pluck( self::definitions(), 'key' );
		if ( ! in_array( $key, $valid, true ) ) {
			return false;
		}
		$list = self::done_keys();
		if ( $done ) {
			if ( ! in_array( $key, $list, true ) ) {
				$list[] = $key;
			}
		} else {
			$list = array_values( array_diff( $list, array( $key ) ) );
		}
		update_option( self::DONE_OPTION, array_values( $list ), false );
		return true;
	}

	/**
	 * The full list, each enriched with live status and the owner's tick.
	 *
	 * @return array[] Each: key, title, why, status (good|warn|na), done, satisfied, detail.
	 */
	public static function items() {
		$done = self::done_keys();
		$out  = array();
		foreach ( self::definitions() as $def ) {
			$status = 'na';
			$detail = '';
			if ( isset( $def['check'] ) && is_callable( $def['check'] ) ) {
				try {
					$res    = call_user_func( $def['check'] );
					$status = isset( $res['status'] ) ? $res['status'] : 'na';
					$detail = isset( $res['detail'] ) ? $res['detail'] : '';
				} catch ( \Throwable $e ) {
					// Reported as "not available" either way, but leave a trace so a
					// check that is always failing can actually be found.
					$status = 'na';
					// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
					error_log( 'ShopBoost health check "' . $def['key'] . '" failed: ' . $e->getMessage() );
				}
			}
			$ticked    = in_array( $def['key'], $done, true );
			$satisfied = ( 'good' === $status ) || $ticked;
			$out[]     = array(
				'key'       => $def['key'],
				'title'     => $def['title'],
				'why'       => $def['why'],
				'status'    => $status,
				'detail'    => $detail,
				'done'      => $ticked,
				'satisfied' => $satisfied,
			);
		}
		return $out;
	}

	/**
	 * How many of the list are satisfied, and the total.
	 *
	 * @return array{done:int,total:int}
	 */
	public static function progress() {
		$items = self::items();
		$done  = 0;
		foreach ( $items as $i ) {
			if ( $i['satisfied'] ) {
				$done++;
			}
		}
		return array(
			'done'  => $done,
			'total' => count( $items ),
		);
	}

	/**
	 * The static definitions, ordered by impact. `check` is optional and returns
	 * array( 'status' => good|warn, 'detail' => string ).
	 *
	 * @return array[]
	 */
	private static function definitions() {
		return array(
			array(
				'key'   => 'object_cache',
				'title' => __( 'Enable a persistent object cache', 'flexible-minimum-order' ),
				'why'   => __( 'Redis or Memcached stops WooCommerce repeating the same database work on every request — one of the biggest wins.', 'flexible-minimum-order' ),
				'check' => array( __CLASS__, 'check_object_cache' ),
			),
			array(
				'key'   => 'page_cache',
				'title' => __( 'Turn on full-page caching', 'flexible-minimum-order' ),
				'why'   => __( 'Serving cached HTML to guests skips PHP and the database for most visits, which is what keeps workers free under a traffic spike.', 'flexible-minimum-order' ),
				'check' => array( __CLASS__, 'check_page_cache' ),
			),
			array(
				'key'   => 'host_workers',
				'title' => __( 'Make sure your host has enough PHP workers', 'flexible-minimum-order' ),
				'why'   => __( '"503 — maximum number of processes reached" is PHP-FPM running out of workers. More workers, or a better plan, is the direct fix.', 'flexible-minimum-order' ),
			),
			array(
				'key'   => 'action_scheduler',
				'title' => __( 'Keep the Action Scheduler queue clean', 'flexible-minimum-order' ),
				'why'   => __( 'A large backlog of scheduled actions runs thousands of queries per request. Clear completed actions and investigate anything stuck.', 'flexible-minimum-order' ),
				'check' => array( __CLASS__, 'check_action_scheduler' ),
			),
			array(
				'key'   => 'php_version',
				'title' => __( 'Run PHP 8.1 or newer', 'flexible-minimum-order' ),
				'why'   => __( 'Newer PHP is markedly faster and uses less memory per request than 7.x.', 'flexible-minimum-order' ),
				'check' => array( __CLASS__, 'check_php_version' ),
			),
			array(
				'key'   => 'opcache',
				'title' => __( 'Keep PHP OPcache enabled', 'flexible-minimum-order' ),
				'why'   => __( 'OPcache keeps compiled PHP in memory, saving work on every single request.', 'flexible-minimum-order' ),
				'check' => array( __CLASS__, 'check_opcache' ),
			),
			array(
				'key'   => 'memory_limit',
				'title' => __( 'Give PHP at least 256 MB', 'flexible-minimum-order' ),
				'why'   => __( 'WooCommerce admin screens and imports are memory-hungry; too low a limit causes white screens and fatal errors.', 'flexible-minimum-order' ),
				'check' => array( __CLASS__, 'check_memory_limit' ),
			),
			array(
				'key'   => 'autoload',
				'title' => __( 'Keep autoloaded options small', 'flexible-minimum-order' ),
				'why'   => __( 'Options marked for autoload are read into memory on every request. A bloated set (over ~1 MB) slows the whole site.', 'flexible-minimum-order' ),
				'check' => array( __CLASS__, 'check_autoload' ),
			),
			array(
				'key'   => 'wp_cron',
				'title' => __( 'Run WP-Cron from a real system cron', 'flexible-minimum-order' ),
				'why'   => __( 'Define DISABLE_WP_CRON and trigger it from the server, so a visitor is never the one made to run scheduled jobs.', 'flexible-minimum-order' ),
				'check' => array( __CLASS__, 'check_wp_cron' ),
			),
			array(
				'key'   => 'db_cleanup',
				'title' => __( 'Clean the database periodically', 'flexible-minimum-order' ),
				'why'   => __( 'Expired transients, old revisions and spam bloat core tables and slow queries down.', 'flexible-minimum-order' ),
				'check' => array( __CLASS__, 'check_transients' ),
			),
			array(
				'key'   => 'revisions',
				'title' => __( 'Limit post revisions', 'flexible-minimum-order' ),
				'why'   => __( 'Set WP_POST_REVISIONS to a small number so the posts table does not grow without bound.', 'flexible-minimum-order' ),
				'check' => array( __CLASS__, 'check_revisions' ),
			),
			array(
				'key'   => 'updates',
				'title' => __( 'Keep WordPress, WooCommerce and plugins updated', 'flexible-minimum-order' ),
				'why'   => __( 'Updates carry performance and security fixes; an old WooCommerce can be far slower.', 'flexible-minimum-order' ),
				'check' => array( __CLASS__, 'check_updates' ),
			),
			array(
				'key'   => 'remove_unused',
				'title' => __( 'Remove plugins and themes you do not use', 'flexible-minimum-order' ),
				'why'   => __( 'Every active plugin adds load; even inactive ones are extra attack surface and clutter.', 'flexible-minimum-order' ),
				'check' => array( __CLASS__, 'check_unused' ),
			),
			array(
				'key'   => 'cart_fragments',
				'title' => __( 'Review WooCommerce cart fragments', 'flexible-minimum-order' ),
				'why'   => __( 'The cart-fragments AJAX call runs on every page by default; limiting it to cart and checkout cuts needless admin-ajax load.', 'flexible-minimum-order' ),
			),
			array(
				'key'   => 'cdn',
				'title' => __( 'Serve static files from a CDN', 'flexible-minimum-order' ),
				'why'   => __( 'Offloading images, CSS and JS frees PHP workers to handle real, dynamic requests.', 'flexible-minimum-order' ),
			),
			array(
				'key'   => 'compression',
				'title' => __( 'Enable gzip/Brotli and browser caching', 'flexible-minimum-order' ),
				'why'   => __( 'Smaller, cacheable responses mean less work per request and fewer repeat requests.', 'flexible-minimum-order' ),
			),
		);
	}

	// ── Checks ───────────────────────────────────────────────────────────────────

	/**
	 * @return array
	 */
	public static function check_object_cache() {
		if ( wp_using_ext_object_cache() ) {
			return array( 'status' => 'good', 'detail' => __( 'A persistent object cache is active.', 'flexible-minimum-order' ) );
		}
		return array( 'status' => 'warn', 'detail' => __( 'No persistent object cache detected.', 'flexible-minimum-order' ) );
	}

	/**
	 * @return array
	 */
	public static function check_page_cache() {
		if ( defined( 'WP_CACHE' ) && WP_CACHE ) {
			return array( 'status' => 'good', 'detail' => __( 'A caching layer appears to be enabled.', 'flexible-minimum-order' ) );
		}
		$known = array( 'wp-rocket/wp-rocket.php', 'litespeed-cache/litespeed-cache.php', 'w3-total-cache/w3-total-cache.php', 'wp-super-cache/wp-cache.php', 'wp-fastest-cache/wpFastestCache.php', 'cache-enabler/cache-enabler.php' );
		foreach ( $known as $p ) {
			if ( is_plugin_active( $p ) ) {
				return array( 'status' => 'good', 'detail' => __( 'A caching plugin is active.', 'flexible-minimum-order' ) );
			}
		}
		return array( 'status' => 'warn', 'detail' => __( 'No page cache detected (it may be handled at the server/CDN level).', 'flexible-minimum-order' ) );
	}

	/**
	 * @return array
	 */
	public static function check_action_scheduler() {
		global $wpdb;
		$table = $wpdb->prefix . 'actionscheduler_actions';
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			return array( 'status' => 'na', 'detail' => '' );
		}
		$pending = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `$table` WHERE status = %s", 'pending' ) );
		$failed  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `$table` WHERE status = %s", 'failed' ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		/* translators: 1: pending count, 2: failed count */
		$detail = sprintf( __( '%1$s pending, %2$s failed scheduled actions.', 'flexible-minimum-order' ), number_format_i18n( $pending ), number_format_i18n( $failed ) );
		if ( $pending > 1000 || $failed > 50 ) {
			return array( 'status' => 'warn', 'detail' => $detail );
		}
		return array( 'status' => 'good', 'detail' => $detail );
	}

	/**
	 * @return array
	 */
	public static function check_php_version() {
		$ok = version_compare( PHP_VERSION, '8.1', '>=' );
		return array(
			'status' => $ok ? 'good' : 'warn',
			/* translators: %s: PHP version */
			'detail' => sprintf( __( 'Running PHP %s.', 'flexible-minimum-order' ), PHP_VERSION ),
		);
	}

	/**
	 * @return array
	 */
	public static function check_opcache() {
		if ( function_exists( 'opcache_get_status' ) ) {
			$s = @opcache_get_status( false ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( is_array( $s ) && ! empty( $s['opcache_enabled'] ) ) {
				return array( 'status' => 'good', 'detail' => __( 'OPcache is enabled.', 'flexible-minimum-order' ) );
			}
		}
		return array( 'status' => 'warn', 'detail' => __( 'OPcache does not appear to be enabled.', 'flexible-minimum-order' ) );
	}

	/**
	 * @return array
	 */
	public static function check_memory_limit() {
		$bytes = self::bytes( (string) ini_get( 'memory_limit' ) );
		if ( 0 === $bytes ) {
			return array( 'status' => 'good', 'detail' => __( 'No memory limit set.', 'flexible-minimum-order' ) );
		}
		$ok = $bytes >= 256 * MB_IN_BYTES;
		return array(
			'status' => $ok ? 'good' : 'warn',
			/* translators: %s: memory limit */
			'detail' => sprintf( __( 'PHP memory limit is %s.', 'flexible-minimum-order' ), size_format( $bytes ) ),
		);
	}

	/**
	 * @return array
	 */
	public static function check_autoload() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$bytes = (int) $wpdb->get_var( "SELECT SUM(LENGTH(option_value)) FROM $wpdb->options WHERE autoload NOT IN ('no','off','auto-off')" );
		$ok    = $bytes < MB_IN_BYTES;
		return array(
			'status' => $ok ? 'good' : 'warn',
			/* translators: %s: size */
			'detail' => sprintf( __( 'Autoloaded options total %s.', 'flexible-minimum-order' ), size_format( $bytes ) ),
		);
	}

	/**
	 * @return array
	 */
	public static function check_wp_cron() {
		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			return array( 'status' => 'good', 'detail' => __( 'WP-Cron is handled outside page loads.', 'flexible-minimum-order' ) );
		}
		return array( 'status' => 'warn', 'detail' => __( 'WP-Cron runs on visits — fine for small sites, better moved to a system cron as you grow.', 'flexible-minimum-order' ) );
	}

	/**
	 * @return array
	 */
	public static function check_transients() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$expired = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM $wpdb->options WHERE option_name LIKE %s AND option_value < %d",
				$wpdb->esc_like( '_transient_timeout_' ) . '%',
				time()
			)
		);
		if ( $expired > 200 ) {
			/* translators: %d: count */
			return array( 'status' => 'warn', 'detail' => sprintf( __( '%d expired transients are sitting in the options table.', 'flexible-minimum-order' ), $expired ) );
		}
		return array( 'status' => 'good', 'detail' => __( 'No large build-up of expired transients.', 'flexible-minimum-order' ) );
	}

	/**
	 * @return array
	 */
	public static function check_revisions() {
		if ( defined( 'WP_POST_REVISIONS' ) ) {
			if ( false === WP_POST_REVISIONS ) {
				return array( 'status' => 'warn', 'detail' => __( 'Revisions are disabled — fine, but consider a small limit instead.', 'flexible-minimum-order' ) );
			}
			if ( is_numeric( WP_POST_REVISIONS ) && (int) WP_POST_REVISIONS <= 10 ) {
				/* translators: %d: limit */
				return array( 'status' => 'good', 'detail' => sprintf( __( 'Revisions are limited to %d.', 'flexible-minimum-order' ), (int) WP_POST_REVISIONS ) );
			}
		}
		return array( 'status' => 'warn', 'detail' => __( 'Post revisions are unlimited.', 'flexible-minimum-order' ) );
	}

	/**
	 * @return array
	 */
	public static function check_updates() {
		if ( ! function_exists( 'wp_get_update_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/update.php';
		}
		$data  = wp_get_update_data();
		$count = isset( $data['counts']['total'] ) ? (int) $data['counts']['total'] : 0;
		if ( 0 === $count ) {
			return array( 'status' => 'good', 'detail' => __( 'Everything is up to date.', 'flexible-minimum-order' ) );
		}
		/* translators: %d: number of updates */
		return array( 'status' => 'warn', 'detail' => sprintf( _n( '%d update is available.', '%d updates are available.', $count, 'flexible-minimum-order' ), $count ) );
	}

	/**
	 * @return array
	 */
	public static function check_unused() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$all      = count( get_plugins() );
		$active   = count( (array) get_option( 'active_plugins', array() ) );
		$inactive = max( 0, $all - $active );
		if ( $inactive > 0 ) {
			/* translators: %d: count */
			return array( 'status' => 'warn', 'detail' => sprintf( _n( '%d inactive plugin could be removed.', '%d inactive plugins could be removed.', $inactive, 'flexible-minimum-order' ), $inactive ) );
		}
		return array( 'status' => 'good', 'detail' => __( 'No inactive plugins lying around.', 'flexible-minimum-order' ) );
	}

	/**
	 * Parse a PHP size string to bytes.
	 *
	 * @param string $raw e.g. "256M".
	 * @return int
	 */
	private static function bytes( $raw ) {
		$raw = trim( $raw );
		if ( '' === $raw || '-1' === $raw ) {
			return 0;
		}
		$unit = strtolower( substr( $raw, -1 ) );
		$val  = (int) $raw;
		switch ( $unit ) {
			case 'g':
				$val *= 1024;
				// Fall through.
			case 'm':
				$val *= 1024;
				// Fall through.
			case 'k':
				$val *= 1024;
		}
		return (int) $val;
	}
}
