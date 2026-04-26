<?php
/**
 * Base class for Flexmior AJAX handlers.
 *
 * Every concrete handler extends this and calls verify_request() as the first
 * statement of each ajax_* method. That guarantees nonce + capability checks
 * are never forgotten when new handlers are added.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstract AJAX handler.
 */
abstract class Flexmior_Ajax_Handler {

	/**
	 * Capability required to use any admin AJAX endpoint in this plugin.
	 */
	const REQUIRED_CAP = 'manage_options';

	/**
	 * Register WordPress hooks for this handler.
	 *
	 * Concrete handlers implement this to call add_action( 'wp_ajax_...' ).
	 */
	abstract public function register();

	/**
	 * Verify nonce + capability. Terminates the request with wp_send_json_error
	 * on failure, so callers may proceed without further checks on success.
	 *
	 * @param string $nonce_action The nonce action string to verify against.
	 * @param string $field        POST/GET field containing the nonce (default 'nonce').
	 */
	protected function verify_request( $nonce_action, $field = 'nonce' ) {
		if ( ! check_ajax_referer( $nonce_action, $field, false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Security check failed. Please refresh the page and try again.', 'flexible-minimum-order' ) ),
				403
			);
		}

		if ( ! current_user_can( self::REQUIRED_CAP ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ),
				403
			);
		}
	}

	/**
	 * Read a sanitized POST string.
	 *
	 * Must be called after verify_request().
	 *
	 * @param string $key           POST key.
	 * @param string $default_value Default value when key missing.
	 * @return string
	 */
	protected function post_text( $key, $default_value = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified by verify_request() at caller entry.
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : $default_value;
	}

	/**
	 * Read an integer from POST.
	 *
	 * Must be called after verify_request().
	 *
	 * @param string $key           POST key.
	 * @param int    $default_value Default value.
	 * @return int
	 */
	protected function post_int( $key, $default_value = 0 ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified by verify_request() at caller entry.
		return isset( $_POST[ $key ] ) ? absint( wp_unslash( $_POST[ $key ] ) ) : $default_value;
	}
}
