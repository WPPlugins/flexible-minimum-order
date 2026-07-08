<?php
/**
 * Redirect Manager feature.
 *
 * Applies admin-managed 301/302/410 redirects on the front end via template_redirect.
 * Redirect CRUD lives in Flexmior_Ajax_Redirects; this module only performs the
 * front-end match/redirect. Extracted verbatim from FLEXMIOR_Plugin.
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
	 * Прилага редиректи
	 */
	public function apply_redirects() {
		// Проверяваме дали функцията е активирана.
		if ( ! get_option( 'flexmior_feature_redirect_enabled', 0 ) ) {
			return;
		}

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

			// Проверяваме дали сме на WooCommerce account страница (която може да включва login/register)
			if ( function_exists( 'is_account_page' ) && is_account_page() ) {
				return;
			}
		}

		global $wpdb;
		$table_name = esc_sql( $wpdb->prefix . 'flexmior_redirects' );

		// Проверяваме дали таблицата съществува.
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
			return;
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

		// Search for a matching redirect.
		// Source URLs are stored with a leading slash and no trailing slash (e.g. /products/old).
		// We try three variations to handle both slash styles:
		//   1. /path/   (leading + trailing slash)
		//   2. /path    (leading slash, no trailing)
		//   3. path     (no slashes — legacy entries saved before normalisation)
		// $request_uri is intentionally excluded: it may contain a query string that is never
		// stored in source_url, so that 4th variation could never match.
		// Table name derived from $wpdb->prefix and escaped via esc_sql; all user values use placeholders.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$redirect = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table_name}`
                WHERE enabled = 1
                AND ( source_url = %s OR source_url = %s OR source_url = %s )
                LIMIT 1",
				$normalized_path,
				$normalized_path_no_trailing,
				$request_path
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( ! $redirect ) {
			return;
		}

		// Увеличаваме hit count.
		$wpdb->update(
			$wpdb->prefix . 'flexmior_redirects',
			array(
				'hit_count' => $redirect->hit_count + 1,
				'last_hit'  => current_time( 'mysql' ),
			),
			array( 'id' => $redirect->id ),
			array( '%d', '%s' ),
			array( '%d' )
		);

		// Прилагаме редирект.
		$target_url    = $redirect->target_url;
		$redirect_type = absint( $redirect->redirect_type );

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
		} elseif ( 301 === $redirect_type ) {
			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- See note above; admin-configured external redirect.
			wp_redirect( esc_url_raw( $target_url ), 301 );
			exit;
		} elseif ( 302 === $redirect_type ) {
			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- See note above; admin-configured external redirect.
			wp_redirect( esc_url_raw( $target_url ), 302 );
			exit;
		} else {
			// Default to 301.
			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- See note above; admin-configured external redirect.
			wp_redirect( esc_url_raw( $target_url ), 301 );
			exit;
		}
	}
}
