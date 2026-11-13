<?php
/**
 * AJAX handlers for the Redirects feature.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirects AJAX handler.
 */
class Flexmior_Ajax_Redirects extends Flexmior_Ajax_Handler {

	const NONCE_ACTION = 'flexmior_redirects_nonce';

	/**
	 * Register AJAX hooks.
	 */
	public function register() {
		add_action( 'wp_ajax_flexmior_get_redirects', array( $this, 'ajax_get_redirects' ) );
		add_action( 'wp_ajax_flexmior_save_redirect', array( $this, 'ajax_save_redirect' ) );
		add_action( 'wp_ajax_flexmior_delete_redirect', array( $this, 'ajax_delete_redirect' ) );
		add_action( 'wp_ajax_flexmior_toggle_redirect', array( $this, 'ajax_toggle_redirect' ) );
	}

	/**
	 * Drop the cached front-end redirect map after any write, so the next page
	 * view rebuilds it. The feature class is lazy-loaded, hence the guard.
	 *
	 * @return void
	 */
	private function flush_redirect_cache() {
		if ( class_exists( 'Flexmior_Feature_Redirect' ) ) {
			Flexmior_Feature_Redirect::flush_cache();
			return;
		}
		delete_transient( 'flexmior_redirect_map' );
	}

	/**
	 * Return all redirects.
	 */
	public function ajax_get_redirects() {
		$this->verify_request( self::NONCE_ACTION );

		global $wpdb;
		$table_name = $wpdb->prefix . 'flexmior_redirects';

		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
			flexmior_create_redirects_table();
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name controlled (plugin prefix + static suffix), no user input.
		$redirects = $wpdb->get_results( "SELECT * FROM `{$table_name}` ORDER BY created_at DESC", ARRAY_A );

		wp_send_json_success( array( 'redirects' => $redirects ) );
	}

	/**
	 * Create or update a redirect.
	 */
	public function ajax_save_redirect() {
		$this->verify_request( self::NONCE_ACTION );

		$id            = $this->post_int( 'id' );
		$source_url    = $this->post_text( 'source_url' );
		$target_url    = $this->post_text( 'target_url' );
		$redirect_type = $this->post_text( 'redirect_type', '301' );
		$enabled       = $this->post_int( 'enabled', 1 );

		if ( empty( $source_url ) || empty( $target_url ) ) {
			wp_send_json_error( array( 'message' => __( 'Source and target URLs are required.', 'flexible-minimum-order' ) ) );
		}

		if ( ! in_array( $redirect_type, array( '301', '302', '410' ), true ) ) {
			$redirect_type = '301';
		}

		// Normalize source URL.
		$source_url = trim( $source_url, '/' );
		if ( ! empty( $source_url ) && '/' !== $source_url[0] ) {
			$source_url = '/' . $source_url;
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'flexmior_redirects';

		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
			flexmior_create_redirects_table();
		}

		// Check for duplicates.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id FROM `{$table_name}` WHERE source_url = %s AND id != %d",
				$source_url,
				$id
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( $existing ) {
			wp_send_json_error( array( 'message' => __( 'A redirect with this source URL already exists.', 'flexible-minimum-order' ) ) );
		}

		$data = array(
			'source_url'    => $source_url,
			'target_url'    => $target_url,
			'redirect_type' => $redirect_type,
			'enabled'       => $enabled,
		);

		if ( $id > 0 ) {
			$result = $wpdb->update(
				$table_name,
				$data,
				array( 'id' => $id ),
				array( '%s', '%s', '%s', '%d' ),
				array( '%d' )
			);

			if ( false === $result ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log( 'FlexMior Redirects – update failed: ' . $wpdb->last_error );
				wp_send_json_error( array( 'message' => __( 'Failed to update redirect.', 'flexible-minimum-order' ) ) );
			}

			$this->flush_redirect_cache();

			wp_send_json_success( array( 'message' => __( 'Redirect updated successfully.', 'flexible-minimum-order' ) ) );
		} else {
			$result = $wpdb->insert( $table_name, $data, array( '%s', '%s', '%s', '%d' ) );

			if ( false === $result ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log( 'FlexMior Redirects – insert failed: ' . $wpdb->last_error );
				wp_send_json_error( array( 'message' => __( 'Failed to create redirect.', 'flexible-minimum-order' ) ) );
			}

			$this->flush_redirect_cache();

			wp_send_json_success(
				array(
					'message' => __( 'Redirect created successfully.', 'flexible-minimum-order' ),
					'id'      => $wpdb->insert_id,
				)
			);
		}
	}

	/**
	 * Delete a redirect.
	 */
	public function ajax_delete_redirect() {
		$this->verify_request( self::NONCE_ACTION );

		$id = $this->post_int( 'id' );

		if ( $id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid redirect ID.', 'flexible-minimum-order' ) ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'flexmior_redirects';

		$result = $wpdb->delete( $table_name, array( 'id' => $id ), array( '%d' ) );

		if ( false === $result ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'FlexMior Redirects – delete failed: ' . $wpdb->last_error );
			wp_send_json_error( array( 'message' => __( 'Failed to delete redirect.', 'flexible-minimum-order' ) ) );
		}

		$this->flush_redirect_cache();

		wp_send_json_success( array( 'message' => __( 'Redirect deleted successfully.', 'flexible-minimum-order' ) ) );
	}

	/**
	 * Toggle enabled state of a redirect.
	 */
	public function ajax_toggle_redirect() {
		$this->verify_request( self::NONCE_ACTION );

		$id = $this->post_int( 'id' );

		if ( $id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid redirect ID.', 'flexible-minimum-order' ) ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'flexmior_redirects';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$redirect = $wpdb->get_row( $wpdb->prepare( "SELECT enabled FROM `{$table_name}` WHERE id = %d", $id ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! $redirect ) {
			wp_send_json_error( array( 'message' => __( 'Redirect not found.', 'flexible-minimum-order' ) ) );
		}

		$new_enabled = $redirect->enabled ? 0 : 1;

		$result = $wpdb->update(
			$table_name,
			array( 'enabled' => $new_enabled ),
			array( 'id' => $id ),
			array( '%d' ),
			array( '%d' )
		);

		if ( false === $result ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'FlexMior Redirects – toggle failed: ' . $wpdb->last_error );
			wp_send_json_error( array( 'message' => __( 'Failed to toggle redirect.', 'flexible-minimum-order' ) ) );
		}

		$this->flush_redirect_cache();

		wp_send_json_success(
			array(
				'message' => __( 'Redirect toggled successfully.', 'flexible-minimum-order' ),
				'enabled' => $new_enabled,
			)
		);
	}
}
