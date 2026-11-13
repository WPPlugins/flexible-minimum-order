<?php
/**
 * AJAX endpoints for the Quick Order feature.
 *
 * Public endpoint:
 *  - wp_ajax_nopriv_flexmior_quick_order_submit / wp_ajax_flexmior_quick_order_submit
 *
 * Admin endpoints (require manage_options):
 *  - flexmior_quick_order_list
 *  - flexmior_quick_order_get
 *  - flexmior_quick_order_update_status
 *  - flexmior_quick_order_delete
 *  - flexmior_quick_order_convert
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.WP.I18n.TextDomainMismatch

/**
 * AJAX handler for Quick Order.
 */
class Flexmior_Ajax_Quick_Order extends Flexmior_Ajax_Handler {

	const PUBLIC_NONCE = 'flexmior-quick-order';
	/**
	 * Upper bound for a visitor-submitted quantity.
	 */
	const MAX_QTY = 1000;

	const ADMIN_NONCE  = 'flexmior-ajax-nonce';

	/**
	 * Register hooks.
	 */
	public function register() {
		// Public submit (logged-in and out).
		add_action( 'wp_ajax_nopriv_flexmior_quick_order_submit', array( $this, 'ajax_submit' ) );
		add_action( 'wp_ajax_flexmior_quick_order_submit', array( $this, 'ajax_submit' ) );

		// Admin only.
		add_action( 'wp_ajax_flexmior_quick_order_list', array( $this, 'ajax_list' ) );
		add_action( 'wp_ajax_flexmior_quick_order_get', array( $this, 'ajax_get' ) );
		add_action( 'wp_ajax_flexmior_quick_order_update_status', array( $this, 'ajax_update_status' ) );
		add_action( 'wp_ajax_flexmior_quick_order_delete', array( $this, 'ajax_delete' ) );
		add_action( 'wp_ajax_flexmior_quick_order_convert', array( $this, 'ajax_convert' ) );
		add_action( 'wp_ajax_flexmior_quick_order_save_fields', array( $this, 'ajax_save_fields' ) );
	}

	/* ---------------------------------------------------------------------
	 * Public submit
	 * ------------------------------------------------------------------- */

	/**
	 * Public AJAX: store a new Quick Order submission.
	 */
	public function ajax_submit() {
		// Endpoint is registered unconditionally (the handler bootstraps with the
		// plugin), so refuse submissions when the feature itself is switched off.
		if ( ! get_option( 'flexmior_feature_quick_order_enabled', 0 ) ) {
			wp_send_json_error( array( 'message' => __( 'Quick Order is not available.', 'flexible-minimum-order' ) ), 403 );
		}

		// Public endpoint: verify only the dedicated nonce; no capability check.
		if ( ! check_ajax_referer( self::PUBLIC_NONCE, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'flexible-minimum-order' ) ), 403 );
		}

		// Honeypot — humans leave it blank. Bots fill it.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified above.
		if ( ! empty( $_POST['flexmior_qo_hp_field'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Submission rejected (honeypot).', 'flexible-minimum-order' ) ), 400 );
		}

		// Rate limit per IP.
		$ip = $this->get_client_ip();
		if ( $this->is_rate_limited( $ip ) ) {
			wp_send_json_error( array( 'message' => __( 'Too many submissions. Please wait a minute and try again.', 'flexible-minimum-order' ) ), 429 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		if ( ! $product_id ) {
			wp_send_json_error( array( 'message' => __( 'Product is required.', 'flexible-minimum-order' ) ) );
		}
		$product = wc_get_product( $product_id );
		// wc_get_product() also returns drafts, private and trashed products, so a
		// visitor could otherwise submit against an unpublished product by guessing ids.
		if ( ! $product || 'publish' !== $product->get_status() ) {
			wp_send_json_error( array( 'message' => __( 'Product not found.', 'flexible-minimum-order' ) ) );
		}

		// Optional variation (variable products). Must actually belong to this product.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		$variation_id = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0;
		if ( $variation_id > 0 ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation || ! $variation->is_type( 'variation' ) || (int) $variation->get_parent_id() !== $product_id ) {
				$variation_id = 0;
			}
		}

		// Sanitize submitted fields according to the configured field list.
		$config_fields = Flexmior_Quick_Order::get_fields();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw_fields    = isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : array();
		$clean_fields  = array();

		foreach ( $config_fields as $f ) {
			$k        = sanitize_key( $f['key'] );
			$type     = isset( $f['type'] ) ? $f['type'] : 'text';
			$required = ! empty( $f['required'] );
			$value    = isset( $raw_fields[ $k ] ) ? $raw_fields[ $k ] : '';

			// Only scalars are ever expected; an array here would fatal in sanitize_email().
			if ( ! is_scalar( $value ) ) {
				$value = '';
			}

			if ( $required && '' === $value ) {
				/* translators: %s: form field label */
				wp_send_json_error( array( 'message' => sprintf( __( 'Field "%s" is required.', 'flexible-minimum-order' ), $f['label'] ) ) );
			}

			switch ( $type ) {
				case 'email':
					$value = sanitize_email( $value );
					if ( $required && ! is_email( $value ) ) {
						/* translators: %s: form field label */
						wp_send_json_error( array( 'message' => sprintf( __( 'Field "%s" must be a valid email.', 'flexible-minimum-order' ), $f['label'] ) ) );
					}
					break;
				case 'textarea':
					$value = sanitize_textarea_field( $value );
					break;
				case 'number':
					$value = is_numeric( $value ) ? (float) $value : '';
					break;
				case 'checkbox':
					$value = $value ? 1 : 0;
					break;
				default:
					$value = sanitize_text_field( $value );
					break;
			}
			$clean_fields[ $k ] = $value;
		}

		$qty = 1;
		if ( isset( $clean_fields['qty'] ) && (int) $clean_fields['qty'] > 0 ) {
			// Cap it: the value is submitted by the visitor and ends up as a line
			// quantity if the submission is converted into a real order.
			$qty = min( (int) $clean_fields['qty'], self::MAX_QTY );
		}

		// Pull denormalised columns for fast admin filtering / sorting.
		$customer_name  = isset( $clean_fields['name'] ) ? (string) $clean_fields['name'] : '';
		$customer_phone = isset( $clean_fields['phone'] ) ? (string) $clean_fields['phone'] : '';
		$customer_email = isset( $clean_fields['email'] ) ? (string) $clean_fields['email'] : '';

		global $wpdb;
		$table = Flexmior_Quick_Order::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->insert(
			$table,
			array(
				'product_id'     => $product_id,
				'variation_id'   => $variation_id,
				'qty'            => $qty,
				'fields'         => wp_json_encode( $clean_fields ),
				'status'         => 'new',
				'wc_order_id'    => 0,
				'customer_name'  => $customer_name,
				'customer_phone' => $customer_phone,
				'customer_email' => $customer_email,
				'ip'             => $ip,
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash
				'user_agent'     => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '',
				'created_at'     => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( ! $inserted ) {
			wp_send_json_error( array( 'message' => __( 'Could not save submission. Please try again later.', 'flexible-minimum-order' ) ) );
		}

		$entry_id = (int) $wpdb->insert_id;
		$this->mark_submission_for_rate_limit( $ip );

		// Offer the address to the mailing list, if that capture point is enabled.
		// The field builder is user-defined, so look for the first value that is an
		// email rather than assuming a particular field key exists.
		if ( class_exists( 'Flexmior_Feature_Email_Capture' ) ) {
			foreach ( (array) $clean_fields as $qo_value ) {
				if ( is_string( $qo_value ) && is_email( $qo_value ) ) {
					Flexmior_Feature_Email_Capture::collect(
						$qo_value,
						array(
							'source' => 'quick_order',
							'name'   => $customer_name,
						)
					);
					break;
				}
			}
		}

		// Notifications (admin + customer).
		Flexmior_Quick_Order::send_notifications(
			$entry_id,
			array(
				'product_id'   => $product_id,
				'variation_id' => $variation_id,
				'qty'          => $qty,
				'fields'       => $clean_fields,
			)
		);

		wp_send_json_success(
			array(
				'id'      => $entry_id,
				'message' => get_option( Flexmior_Quick_Order::OPT_SUCCESS_TEXT, __( 'Thank you! We will contact you shortly.', 'flexible-minimum-order' ) ),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Admin endpoints
	 * ------------------------------------------------------------------- */

	/**
	 * List submissions (paginated).
	 */
	public function ajax_list() {
		$this->verify_request( self::ADMIN_NONCE );

		global $wpdb;
		$table   = Flexmior_Quick_Order::table_name();
		$page    = max( 1, $this->post_int( 'page', 1 ) );
		$per     = max( 1, min( 100, $this->post_int( 'per_page', 20 ) ) );
		$status  = $this->post_text( 'status' );
		$search  = $this->post_text( 'search' );
		$offset  = ( $page - 1 ) * $per;

		$where  = ' WHERE 1=1 ';
		$params = array();
		if ( $status ) {
			$where   .= ' AND status = %s';
			$params[] = $status;
		}
		if ( $search ) {
			$where   .= ' AND ( customer_name LIKE %s OR customer_phone LIKE %s OR customer_email LIKE %s OR id = %d )';
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = (int) $search;
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$total_sql = "SELECT COUNT(*) FROM $table $where";
		$total     = $params ? (int) $wpdb->get_var( $wpdb->prepare( $total_sql, $params ) ) : (int) $wpdb->get_var( $total_sql );

		$rows_sql = "SELECT * FROM $table $where ORDER BY id DESC LIMIT %d OFFSET %d";
		$rows_params = array_merge( $params, array( $per, $offset ) );
		$rows = $wpdb->get_results( $wpdb->prepare( $rows_sql, $rows_params ), ARRAY_A );
		// phpcs:enable

		$items = array();
		foreach ( (array) $rows as $r ) {
			// Prefer the variation for display — its name carries the chosen attributes.
			$product = (int) $r['variation_id'] > 0 ? wc_get_product( (int) $r['variation_id'] ) : null;
			if ( ! $product ) {
				$product = wc_get_product( (int) $r['product_id'] );
			}
			$items[] = array(
				'id'             => (int) $r['id'],
				'product_id'     => (int) $r['product_id'],
				'variation_id'   => (int) $r['variation_id'],
				'product_name'   => $product ? $product->get_name() : ( '#' . (int) $r['product_id'] ),
				'product_link'   => $product ? get_edit_post_link( (int) $r['product_id'], 'raw' ) : '',
				'qty'            => (int) $r['qty'],
				'status'         => $r['status'],
				'wc_order_id'    => (int) $r['wc_order_id'],
				'wc_order_link'  => $this->order_edit_link( (int) $r['wc_order_id'] ),
				'customer_name'  => $r['customer_name'],
				'customer_phone' => $r['customer_phone'],
				'customer_email' => $r['customer_email'],
				'created_at'     => $r['created_at'],
			);
		}

		wp_send_json_success(
			array(
				'items'       => $items,
				'total'       => $total,
				'page'        => $page,
				'per_page'    => $per,
				'total_pages' => (int) ceil( $total / $per ),
			)
		);
	}

	/**
	 * Get a single submission with full field detail.
	 */
	public function ajax_get() {
		$this->verify_request( self::ADMIN_NONCE );

		$id = $this->post_int( 'id' );
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid id.', 'flexible-minimum-order' ) ) );
		}

		$row = $this->fetch_row( $id );
		if ( ! $row ) {
			wp_send_json_error( array( 'message' => __( 'Submission not found.', 'flexible-minimum-order' ) ) );
		}

		$fields  = json_decode( $row['fields'], true );
		$product = (int) $row['variation_id'] > 0 ? wc_get_product( (int) $row['variation_id'] ) : null;
		if ( ! $product ) {
			$product = wc_get_product( (int) $row['product_id'] );
		}

		wp_send_json_success(
			array(
				'id'             => (int) $row['id'],
				'product_id'     => (int) $row['product_id'],
				'variation_id'   => (int) $row['variation_id'],
				'product_name'   => $product ? $product->get_name() : ( '#' . (int) $row['product_id'] ),
				'product_link'   => $product ? get_edit_post_link( (int) $row['product_id'], 'raw' ) : '',
				'qty'            => (int) $row['qty'],
				'status'         => $row['status'],
				'wc_order_id'    => (int) $row['wc_order_id'],
				'wc_order_link'  => $this->order_edit_link( (int) $row['wc_order_id'] ),
				'customer_name'  => $row['customer_name'],
				'customer_phone' => $row['customer_phone'],
				'customer_email' => $row['customer_email'],
				'ip'             => $row['ip'],
				'user_agent'     => $row['user_agent'],
				'created_at'     => $row['created_at'],
				'fields'         => is_array( $fields ) ? $fields : array(),
				'fields_config'  => Flexmior_Quick_Order::get_fields(),
			)
		);
	}

	/**
	 * Update status (new | processing | done | rejected).
	 */
	public function ajax_update_status() {
		$this->verify_request( self::ADMIN_NONCE );

		$id     = $this->post_int( 'id' );
		$status = $this->post_text( 'status' );
		$allowed = array( 'new', 'processing', 'done', 'rejected' );
		if ( ! $id || ! in_array( $status, $allowed, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid arguments.', 'flexible-minimum-order' ) ) );
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update( Flexmior_Quick_Order::table_name(), array( 'status' => $status ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );

		if ( false === $updated ) {
			wp_send_json_error( array( 'message' => __( 'Could not update the submission.', 'flexible-minimum-order' ) ) );
		}

		wp_send_json_success( array( 'status' => $status ) );
	}

	/**
	 * Delete one submission.
	 */
	public function ajax_delete() {
		$this->verify_request( self::ADMIN_NONCE );

		$id = $this->post_int( 'id' );
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid id.', 'flexible-minimum-order' ) ) );
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete( Flexmior_Quick_Order::table_name(), array( 'id' => $id ), array( '%d' ) );

		if ( false === $deleted ) {
			wp_send_json_error( array( 'message' => __( 'Could not delete the submission.', 'flexible-minimum-order' ) ) );
		}

		wp_send_json_success();
	}

	/**
	 * Convert a Quick Order submission into a real WooCommerce order.
	 */
	public function ajax_convert() {
		$this->verify_request( self::ADMIN_NONCE );

		$id = $this->post_int( 'id' );
		$row = $this->fetch_row( $id );
		if ( ! $row ) {
			wp_send_json_error( array( 'message' => __( 'Submission not found.', 'flexible-minimum-order' ) ) );
		}

		if ( (int) $row['wc_order_id'] > 0 ) {
			wp_send_json_error( array( 'message' => __( 'This submission has already been converted.', 'flexible-minimum-order' ) ) );
		}

		// Order line uses the chosen variation when recorded (a variable parent has no price).
		$product = (int) $row['variation_id'] > 0 ? wc_get_product( (int) $row['variation_id'] ) : null;
		if ( ! $product ) {
			$product = wc_get_product( (int) $row['product_id'] );
		}
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'Product no longer exists.', 'flexible-minimum-order' ) ) );
		}
		if ( $product->is_type( 'variable' ) ) {
			wp_send_json_error( array( 'message' => __( 'This is a variable product and no variation was recorded. Please create the order manually and pick the variation.', 'flexible-minimum-order' ) ) );
		}

		$fields = json_decode( $row['fields'], true );
		if ( ! is_array( $fields ) ) {
			$fields = array();
		}

		// Build the order.
		$order = wc_create_order();
		if ( is_wp_error( $order ) || ! $order ) {
			wp_send_json_error( array( 'message' => __( 'Failed to create WooCommerce order.', 'flexible-minimum-order' ) ) );
		}

		$order->add_product( $product, max( 1, (int) $row['qty'] ) );

		// Best-effort billing data from common field keys.
		$first_name = '';
		$last_name  = '';
		if ( ! empty( $row['customer_name'] ) ) {
			$parts      = preg_split( '/\s+/', trim( $row['customer_name'] ), 2 );
			$first_name = isset( $parts[0] ) ? $parts[0] : '';
			$last_name  = isset( $parts[1] ) ? $parts[1] : '';
		}
		$billing = array(
			'first_name' => $first_name,
			'last_name'  => $last_name,
			'phone'      => $row['customer_phone'],
			'email'      => $row['customer_email'],
		);
		foreach ( array( 'address_1', 'address', 'city', 'postcode', 'country', 'state' ) as $k ) {
			if ( isset( $fields[ $k ] ) && $fields[ $k ] !== '' ) {
				$billing[ $k === 'address' ? 'address_1' : $k ] = $fields[ $k ];
			}
		}
		$order->set_address( $billing, 'billing' );

		// Tag the order so it's distinguishable.
		$order->update_meta_data( '_flexmior_quick_order_id', (int) $row['id'] );

		// Attach any extra custom fields as order notes for visibility.
		$lines = array();
		foreach ( $fields as $k => $v ) {
			if ( in_array( $k, array( 'name', 'phone', 'email', 'qty', 'address_1', 'address', 'city', 'postcode', 'country', 'state' ), true ) ) {
				continue;
			}
			if ( is_array( $v ) ) {
				$v = implode( ', ', array_map( 'strval', $v ) );
			}
			$lines[] = $k . ': ' . $v;
		}
		if ( $lines ) {
			$order->add_order_note( __( 'Quick Order custom fields:', 'flexible-minimum-order' ) . "\n" . implode( "\n", $lines ) );
		}

		$order->calculate_totals();
		$order->set_status( 'pending', __( 'Created from Quick Order submission #', 'flexible-minimum-order' ) . (int) $row['id'] );
		$order->save();

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			Flexmior_Quick_Order::table_name(),
			array(
				'wc_order_id' => $order->get_id(),
				'status'      => 'done',
			),
			array( 'id' => $id ),
			array( '%d', '%s' ),
			array( '%d' )
		);

		wp_send_json_success(
			array(
				'wc_order_id'  => $order->get_id(),
				'wc_order_link' => $order->get_edit_order_url(),
			)
		);
	}

	/**
	 * Save the field builder configuration.
	 *
	 * Expects POST['fields'] as JSON-encoded array of field rows.
	 */
	public function ajax_save_fields() {
		$this->verify_request( self::ADMIN_NONCE );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
		$raw = isset( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : '';
		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid fields payload.', 'flexible-minimum-order' ) ) );
		}

		$allowed_types = array( 'text', 'textarea', 'email', 'tel', 'number', 'select', 'checkbox', 'radio' );
		$used_keys     = array();
		$clean         = array();

		foreach ( $decoded as $f ) {
			if ( ! is_array( $f ) ) {
				continue;
			}
			$key = isset( $f['key'] ) ? sanitize_key( $f['key'] ) : '';
			if ( ! $key ) {
				continue;
			}
			// Ensure unique keys.
			if ( in_array( $key, $used_keys, true ) ) {
				$suffix = 2;
				while ( in_array( $key . '_' . $suffix, $used_keys, true ) ) {
					$suffix++;
				}
				$key = $key . '_' . $suffix;
			}
			$used_keys[] = $key;

			$type = isset( $f['type'] ) && in_array( $f['type'], $allowed_types, true ) ? $f['type'] : 'text';
			$options = array();
			if ( in_array( $type, array( 'select', 'radio' ), true ) && isset( $f['options'] ) && is_array( $f['options'] ) ) {
				foreach ( $f['options'] as $opt ) {
					$opt = sanitize_text_field( $opt );
					if ( $opt !== '' ) {
						$options[] = $opt;
					}
				}
			}
			$clean[] = array(
				'key'         => $key,
				'label'       => sanitize_text_field( isset( $f['label'] ) ? $f['label'] : $key ),
				'type'        => $type,
				'required'    => ! empty( $f['required'] ) ? 1 : 0,
				'placeholder' => sanitize_text_field( isset( $f['placeholder'] ) ? $f['placeholder'] : '' ),
				'options'     => $options,
			);
		}

		if ( empty( $clean ) ) {
			wp_send_json_error( array( 'message' => __( 'You must keep at least one field.', 'flexible-minimum-order' ) ) );
		}

		update_option( Flexmior_Quick_Order::OPT_FIELDS, $clean );
		wp_send_json_success( array( 'fields' => $clean ) );
	}

	/* ---------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------- */

	/**
	 * Edit-screen URL for a WooCommerce order. HPOS-safe: get_edit_order_url()
	 * resolves to the wc-orders admin page when HPOS is active and to the
	 * classic post.php screen otherwise.
	 *
	 * @param int $order_id Order id (0 allowed).
	 * @return string Empty string when there is no resolvable order.
	 */
	private function order_edit_link( $order_id ) {
		$order_id = (int) $order_id;
		if ( $order_id <= 0 ) {
			return '';
		}
		$order = wc_get_order( $order_id );
		return $order ? $order->get_edit_order_url() : '';
	}

	/**
	 * Fetch a row by id (raw array).
	 */
	private function fetch_row( $id ) {
		global $wpdb;
		$table = Flexmior_Quick_Order::table_name();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", (int) $id ), ARRAY_A );
	}

	/**
	 * Best-effort client IP.
	 */
	private function get_client_ip() {
		// REMOTE_ADDR is the only value the client cannot set. Proxy headers are
		// attacker-controlled unless the site really sits behind that proxy, and this
		// value is the rate-limit key — trusting them lets a bot mint a fresh limit per
		// request. A site behind Cloudflare/a load balancer can opt in:
		//     add_filter( 'flexmior_trusted_proxy_headers', fn() => array( 'HTTP_CF_CONNECTING_IP' ) );
		$candidates = (array) apply_filters( 'flexmior_trusted_proxy_headers', array() );
		$candidates[] = 'REMOTE_ADDR';

		foreach ( $candidates as $k ) {
			if ( ! empty( $_SERVER[ $k ] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
				$val = wp_unslash( $_SERVER[ $k ] );
				$val = is_array( $val ) ? reset( $val ) : $val;
				if ( ! is_scalar( $val ) ) {
					continue;
				}
				$val = (string) $val;
				if ( strpos( $val, ',' ) !== false ) {
					$parts = explode( ',', $val );
					$val   = trim( $parts[0] );
				}
				return substr( sanitize_text_field( $val ), 0, 45 );
			}
		}
		return '';
	}

	/**
	 * Returns true when the IP has hit the per-minute submission cap.
	 */
	private function is_rate_limited( $ip ) {
		if ( ! $ip ) {
			return false;
		}
		$limit = max( 1, (int) get_option( Flexmior_Quick_Order::OPT_RATE_LIMIT, 5 ) );
		$key   = 'flexmior_qo_rl_' . md5( $ip );
		$count = (int) get_transient( $key );
		return $count >= $limit;
	}

	/**
	 * Increment the per-minute counter for this IP.
	 */
	private function mark_submission_for_rate_limit( $ip ) {
		if ( ! $ip ) {
			return;
		}
		$key   = 'flexmior_qo_rl_' . md5( $ip );
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
	}
}
