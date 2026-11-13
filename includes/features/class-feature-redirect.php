<?php
/**
 * Redirect Manager feature.
 *
 * Applies admin-managed 301/302/410 redirects on the front end via template_redirect.
 * Redirect CRUD lives in Flexmior_Ajax_Redirects; this module only performs the
 * front-end match/redirect.
 *
 * The enabled redirects are held in a transient and matched in PHP, so an ordinary
 * page view costs no database query at all. Flexmior_Ajax_Redirects clears that
 * transient through flush_cache() whenever a redirect is saved, toggled or deleted.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirect Manager feature module.
 */
class Flexmior_Feature_Redirect extends Flexmior_Feature {

	/**
	 * Transient holding the source_url => redirect map.
	 */
	const CACHE_KEY = 'flexmior_redirect_map';

	/**
	 * Safety cap: a table larger than this is not cached whole; such a site is
	 * better served by a dedicated redirect plugin anyway.
	 */
	const CACHE_MAX_ROWS = 5000;

	/**
	 * Feature id.
	 *
	 * @return string
	 */
	public function id() {
		return 'redirect';
	}

	/**
	 * Register the front-end redirect hook.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'template_redirect', array( $this, 'apply_redirects' ), 1 );
	}

	/**
	 * Drop the cached redirect map. Called after every write in Flexmior_Ajax_Redirects.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		delete_transient( self::CACHE_KEY );
	}

	/**
	 * The enabled redirects, keyed by their stored source_url.
	 *
	 * Built once and cached; an empty table is cached as an empty array so that a
	 * store with no redirects also costs no query per page view.
	 *
	 * @return array
	 */
	private function get_redirect_map() {
		$map = get_transient( self::CACHE_KEY );
		if ( is_array( $map ) ) {
			return $map;
		}

		global $wpdb;
		$table_name = esc_sql( $wpdb->prefix . 'flexmior_redirects' );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		// The table is created on activation; a site upgraded from an older version may
		// not have it yet, so check once here rather than on every request.
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
			set_transient( self::CACHE_KEY, array(), DAY_IN_SECONDS );
			return array();
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, source_url, target_url, redirect_type, hit_count
				FROM `{$table_name}`
				WHERE enabled = 1
				ORDER BY id ASC
				LIMIT %d",
				self::CACHE_MAX_ROWS
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$map = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				// First entry wins, mirroring the old "ORDER BY id ASC LIMIT 1" behaviour.
				if ( ! isset( $map[ $row->source_url ] ) ) {
					$map[ $row->source_url ] = array(
						'id'        => (int) $row->id,
						'target'    => $row->target_url,
						'type'      => (int) $row->redirect_type,
						'hit_count' => (int) $row->hit_count,
					);
				}
			}
		}

		set_transient( self::CACHE_KEY, $map, DAY_IN_SECONDS );

		return $map;
	}

	/**
	 * Прилага редиректи
	 */
	public function apply_redirects() {
		// Проверяваме дали сме в админ панела или в AJAX заявка.
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		// Проверяваме дали сме в login/register страници.
		if ( is_user_logged_in() === false ) {
			// Проверяваме дали сме на WordPress login страница.
			$request_uri_check = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			if ( strpos( $request_uri_check, 'wp-login.php' ) !== false || strpos( $request_uri_check, '/login' ) !== false || strpos( $request_uri_check, '/register' ) !== false ) {
				return;
			}

			// Проверяваме дали сме на WooCommerce account страница (която може да включва login/register).
			if ( function_exists( 'is_account_page' ) && is_account_page() ) {
				return;
			}
		}

		// Вземаме текущия URL.
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( empty( $request_uri ) ) {
			return;
		}

		// Премахваме query string за сравнение.
		$request_path = strtok( $request_uri, '?' );
		$request_path = trim( $request_path, '/' );

		// Нормализираме URL-а.
		$normalized_path             = '/' . $request_path . '/';
		$normalized_path_no_trailing = '/' . $request_path;

		$map = $this->get_redirect_map();
		if ( empty( $map ) ) {
			return;
		}

		// Source URLs are stored with a leading slash and no trailing slash (e.g. /products/old).
		// We try three variations to handle both slash styles: "/path/" (leading and
		// trailing slash), "/path" (leading only) and "path" (no slashes — legacy
		// entries saved before normalisation).
		// The query string is intentionally excluded: it is never stored in source_url.
		$redirect = null;
		foreach ( array( $normalized_path, $normalized_path_no_trailing, $request_path ) as $candidate ) {
			if ( isset( $map[ $candidate ] ) ) {
				$redirect = $map[ $candidate ];
				break;
			}
		}

		if ( null === $redirect ) {
			return;
		}

		// Увеличаваме hit count. Only runs on an actual redirect, not on every page view.
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$wpdb->prefix . 'flexmior_redirects',
			array(
				'hit_count' => $redirect['hit_count'] + 1,
				'last_hit'  => current_time( 'mysql' ),
			),
			array( 'id' => $redirect['id'] ),
			array( '%d', '%s' ),
			array( '%d' )
		);

		// Прилагаме редирект.
		$target_url    = $redirect['target'];
		$redirect_type = absint( $redirect['type'] );

		// Проверяваме дали target URL е относителен или абсолютен.
		if ( ! preg_match( '/^https?:\/\//', $target_url ) ) {
			// Относителен URL - добавяме домейна.
			$target_url = home_url( $target_url );
		}

		// Apply the redirect based on the configured type.
		// Note: wp_redirect() is used intentionally (not wp_safe_redirect) because store admins.
		// configure these redirect targets explicitly and may point them at external domains.
		// $target_url originates from the admin-managed redirects table.
		if ( 410 === $redirect_type ) {
			status_header( 410 );
			nocache_headers();
			die();
		} elseif ( 302 === $redirect_type ) {
			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- See note above; admin-configured external redirect.
			wp_redirect( esc_url_raw( $target_url ), 302 );
			exit;
		} else {
			// 301 and anything unexpected fall back to a permanent redirect.
			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- See note above; admin-configured external redirect.
			wp_redirect( esc_url_raw( $target_url ), 301 );
			exit;
		}
	}
}
