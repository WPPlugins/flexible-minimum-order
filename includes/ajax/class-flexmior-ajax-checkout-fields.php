<?php
/**
 * AJAX handlers for the Checkout Field Editor feature.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checkout Fields AJAX handler.
 */
class Flexmior_Ajax_Checkout_Fields extends Flexmior_Ajax_Handler {

	/**
	 * Field types the checkout renderer knows how to output.
	 */
	const FIELD_TYPES = array( 'text', 'textarea', 'select', 'radio', 'checkbox', 'email', 'tel', 'number', 'date', 'password', 'url', 'country', 'state' );

	/**
	 * Checkout sections a field can be placed in.
	 */
	const FIELD_POSITIONS = array( 'billing', 'shipping', 'account', 'order' );

	/**
	 * Keep a stored value inside a known set, so a typo or a tampered request cannot
	 * save a field that then silently never renders at checkout.
	 *
	 * @param string $value    Submitted value.
	 * @param array  $allowed  Allowed values.
	 * @param string $fallback Value to use when the submitted one is unknown.
	 * @return string
	 */
	private function allowed_value( $value, $allowed, $fallback ) {
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	const NONCE_ACTION = 'flexmior_checkout_fields_nonce';

	/**
	 * Register AJAX hooks.
	 */
	public function register() {
		add_action( 'wp_ajax_flexmior_get_checkout_fields', array( $this, 'ajax_get_checkout_fields' ) );
		add_action( 'wp_ajax_flexmior_save_checkout_field', array( $this, 'ajax_save_checkout_field' ) );
		add_action( 'wp_ajax_flexmior_delete_checkout_field', array( $this, 'ajax_delete_checkout_field' ) );
		add_action( 'wp_ajax_flexmior_toggle_checkout_field', array( $this, 'ajax_toggle_checkout_field' ) );
		add_action( 'wp_ajax_flexmior_reorder_checkout_fields', array( $this, 'ajax_reorder_checkout_fields' ) );
		add_action( 'wp_ajax_flexmior_toggle_default_field', array( $this, 'ajax_toggle_default_field' ) );
		add_action( 'wp_ajax_flexmior_toggle_default_field_required', array( $this, 'ajax_toggle_default_field_required' ) );
		add_action( 'wp_ajax_flexmior_reorder_default_fields', array( $this, 'ajax_reorder_default_fields' ) );
		add_action( 'wp_ajax_flexmior_update_default_field', array( $this, 'ajax_update_default_field' ) );
	}

	/**
	 * Return all custom + default checkout fields along with their settings.
	 */
	public function ajax_get_checkout_fields() {
		$this->verify_request( self::NONCE_ACTION );

		global $wpdb;
		$table_name = $wpdb->prefix . 'flexmior_checkout_fields';

		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
			flexmior_create_checkout_fields_table();
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$custom_fields = $wpdb->get_results( "SELECT * FROM `{$table_name}` ORDER BY field_priority ASC, id ASC", ARRAY_A );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$default_fields = $this->get_default_checkout_fields();

		$hidden_default_fields = (array) get_option( 'flexmior_hidden_checkout_fields', array() );
		$required_fields       = (array) get_option( 'flexmior_default_fields_required', array() );
		$priority_fields       = (array) get_option( 'flexmior_default_fields_priority', array() );
		$custom_defaults       = (array) get_option( 'flexmior_default_fields_custom', array() );

		wp_send_json_success(
			array(
				'fields'                  => $custom_fields,
				'default_fields'          => $default_fields,
				'hidden_default_fields'   => array_values( $hidden_default_fields ),
				'default_fields_required' => $required_fields,
				'default_fields_priority' => $priority_fields,
				'default_fields_custom'   => $custom_defaults,
			)
		);
	}

	/**
	 * Fetch default WooCommerce checkout fields without our custom hook applied.
	 *
	 * @return array
	 */
	protected function get_default_checkout_fields() {
		if ( ! function_exists( 'WC' ) || ! WC()->checkout() ) {
			return array();
		}

		$plugin_instance = null;
		if ( function_exists( 'flexmior' ) ) {
			$plugin_instance = flexmior();
		} elseif ( class_exists( 'FLEXMIOR_Plugin' ) && method_exists( 'FLEXMIOR_Plugin', 'get_instance' ) ) {
			$plugin_instance = FLEXMIOR_Plugin::get_instance();
		}

		if ( $plugin_instance && is_object( $plugin_instance ) ) {
			remove_filter( 'woocommerce_checkout_fields', array( $plugin_instance, 'add_custom_checkout_fields' ), 999 );
		}

		$checkout = WC()->checkout();
		$fields   = $checkout->get_checkout_fields();

		if ( $plugin_instance && is_object( $plugin_instance ) ) {
			add_filter( 'woocommerce_checkout_fields', array( $plugin_instance, 'add_custom_checkout_fields' ), 999 );
		}

		$default_fields = array();
		foreach ( $fields as $position => $position_fields ) {
			foreach ( $position_fields as $key => $field ) {
				$default_fields[] = array(
					'field_key'      => $key,
					'field_type'     => isset( $field['type'] ) ? $field['type'] : 'text',
					'field_label'    => isset( $field['label'] ) ? $field['label'] : $key,
					'field_position' => $position,
					'field_priority' => isset( $field['priority'] ) ? $field['priority'] : 100,
					'field_required' => ! empty( $field['required'] ) ? 1 : 0,
					'is_default'     => true,
				);
			}
		}

		return $default_fields;
	}

	/**
	 * Toggle visibility of a default WooCommerce field.
	 */
	public function ajax_toggle_default_field() {
		$this->verify_request( self::NONCE_ACTION );

		$field_key = $this->post_text( 'field_key' );
		if ( empty( $field_key ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid field key.', 'flexible-minimum-order' ) ) );
		}

		$hidden_fields = (array) get_option( 'flexmior_hidden_checkout_fields', array() );
		$key_index     = array_search( $field_key, $hidden_fields, true );

		if ( false !== $key_index ) {
			unset( $hidden_fields[ $key_index ] );
			$hidden_fields = array_values( $hidden_fields );
		} else {
			$hidden_fields[] = $field_key;
		}

		update_option( 'flexmior_hidden_checkout_fields', $hidden_fields );

		$is_hidden = in_array( $field_key, (array) get_option( 'flexmior_hidden_checkout_fields', array() ), true );

		wp_send_json_success(
			array(
				'message'   => $is_hidden ? __( 'Field hidden successfully.', 'flexible-minimum-order' ) : __( 'Field shown successfully.', 'flexible-minimum-order' ),
				'hidden'    => $is_hidden,
				'field_key' => $field_key,
			)
		);
	}

	/**
	 * Toggle required status of a default WooCommerce field.
	 */
	public function ajax_toggle_default_field_required() {
		$this->verify_request( self::NONCE_ACTION );

		$field_key = $this->post_text( 'field_key' );
		if ( empty( $field_key ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid field key.', 'flexible-minimum-order' ) ) );
		}

		$required_fields  = (array) get_option( 'flexmior_default_fields_required', array() );
		$current_required = isset( $required_fields[ $field_key ] ) ? (bool) $required_fields[ $field_key ] : null;

		if ( null === $current_required && function_exists( 'WC' ) && WC()->checkout() ) {
			$fields = WC()->checkout()->get_checkout_fields();
			foreach ( $fields as $position_fields ) {
				if ( isset( $position_fields[ $field_key ] ) ) {
					$current_required = ! empty( $position_fields[ $field_key ]['required'] );
					break;
				}
			}
		}

		$required_fields[ $field_key ] = $current_required ? 0 : 1;
		update_option( 'flexmior_default_fields_required', $required_fields );

		wp_send_json_success(
			array(
				'message'  => __( 'Field required status updated.', 'flexible-minimum-order' ),
				'required' => (bool) $required_fields[ $field_key ],
			)
		);
	}

	/**
	 * Reorder default fields (priority).
	 */
	public function ajax_reorder_default_fields() {
		$this->verify_request( self::NONCE_ACTION );

		$fields = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		if ( isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
			$fields = array_map( 'sanitize_text_field', wp_unslash( $_POST['fields'] ) );
		}

		if ( empty( $fields ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid fields data.', 'flexible-minimum-order' ) ) );
		}

		$priorities = array();
		foreach ( $fields as $index => $field_key ) {
			$priorities[ sanitize_text_field( $field_key ) ] = ( $index + 1 ) * 10;
		}

		update_option( 'flexmior_default_fields_priority', $priorities );
		wp_send_json_success( array( 'message' => __( 'Fields reordered successfully.', 'flexible-minimum-order' ) ) );
	}

	/**
	 * Update label/placeholder/description of a default field.
	 */
	public function ajax_update_default_field() {
		$this->verify_request( self::NONCE_ACTION );

		$field_key = $this->post_text( 'field_key' );
		if ( empty( $field_key ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid field key.', 'flexible-minimum-order' ) ) );
		}

		$field_label       = $this->post_text( 'field_label' );
		$field_placeholder = $this->post_text( 'field_placeholder' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$field_description = isset( $_POST['field_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['field_description'] ) ) : '';

		$custom_defaults = (array) get_option( 'flexmior_default_fields_custom', array() );
		if ( ! isset( $custom_defaults[ $field_key ] ) ) {
			$custom_defaults[ $field_key ] = array();
		}

		if ( ! empty( $field_label ) ) {
			$custom_defaults[ $field_key ]['label'] = $field_label;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		if ( isset( $_POST['field_placeholder'] ) ) {
			$custom_defaults[ $field_key ]['placeholder'] = $field_placeholder;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		if ( isset( $_POST['field_description'] ) ) {
			$custom_defaults[ $field_key ]['description'] = $field_description;
		}

		update_option( 'flexmior_default_fields_custom', $custom_defaults );

		wp_send_json_success(
			array(
				'message'   => __( 'Field updated successfully.', 'flexible-minimum-order' ),
				'field_key' => $field_key,
			)
		);
	}

	/**
	 * Create or update a custom checkout field.
	 */
	public function ajax_save_checkout_field() {
		$this->verify_request( self::NONCE_ACTION );

		$id = $this->post_int( 'id' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$field_key   = isset( $_POST['field_key'] ) ? sanitize_key( wp_unslash( $_POST['field_key'] ) ) : '';
		$field_label = $this->post_text( 'field_label' );

		if ( empty( $field_key ) || empty( $field_label ) ) {
			wp_send_json_error( array( 'message' => __( 'Field key and label are required.', 'flexible-minimum-order' ) ) );
		}

		// Add prefix if key isn't already namespaced.
		if ( 0 !== strpos( $field_key, 'custom_' ) && 0 !== strpos( $field_key, 'billing_' ) && 0 !== strpos( $field_key, 'shipping_' ) && 0 !== strpos( $field_key, 'order_' ) ) {
			$field_key = 'custom_' . $field_key;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$data = array(
			'field_key'               => $field_key,
			'field_type'              => $this->allowed_value( $this->post_text( 'field_type', 'text' ), self::FIELD_TYPES, 'text' ),
			'field_label'             => $field_label,
			'field_placeholder'       => $this->post_text( 'field_placeholder' ),
			'field_default_value'     => $this->post_text( 'field_default_value' ),
			'field_options'           => isset( $_POST['field_options'] ) ? sanitize_textarea_field( wp_unslash( $_POST['field_options'] ) ) : '',
			'field_required'          => $this->post_int( 'field_required' ),
			'field_enabled'           => $this->post_int( 'field_enabled', 1 ),
			'field_position'          => $this->allowed_value( $this->post_text( 'field_position', 'billing' ), self::FIELD_POSITIONS, 'billing' ),
			'field_priority'          => $this->post_int( 'field_priority', 100 ),
			'field_validation'        => $this->post_text( 'field_validation' ),
			'field_conditional_logic' => isset( $_POST['field_conditional_logic'] ) ? sanitize_textarea_field( wp_unslash( $_POST['field_conditional_logic'] ) ) : '',
			'field_show_in_email'     => $this->post_int( 'field_show_in_email', 1 ),
			'field_show_in_order'     => $this->post_int( 'field_show_in_order', 1 ),
			'field_css_class'         => $this->post_text( 'field_css_class' ),
			'field_wrapper_class'     => $this->post_text( 'field_wrapper_class' ),
			'field_description'       => isset( $_POST['field_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['field_description'] ) ) : '',
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		global $wpdb;
		$table_name = $wpdb->prefix . 'flexmior_checkout_fields';

		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
			flexmior_create_checkout_fields_table();
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id FROM `{$table_name}` WHERE field_key = %s AND id != %d",
				$field_key,
				$id
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( $existing ) {
			wp_send_json_error( array( 'message' => __( 'A field with this key already exists.', 'flexible-minimum-order' ) ) );
		}

		if ( ! empty( $data['field_conditional_logic'] ) ) {
			$decoded = json_decode( $data['field_conditional_logic'], true );
			if ( JSON_ERROR_NONE !== json_last_error() ) {
				wp_send_json_error( array( 'message' => __( 'Invalid conditional logic JSON.', 'flexible-minimum-order' ) ) );
			}
			$data['field_conditional_logic'] = wp_json_encode( $decoded );
		}

		$formats = array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%d', '%s', '%s', '%d', '%d', '%s', '%s', '%s' );

		if ( $id > 0 ) {
			$result = $wpdb->update( $table_name, $data, array( 'id' => $id ), $formats, array( '%d' ) );
			if ( false === $result ) {
				wp_send_json_error( array( 'message' => __( 'Failed to update field.', 'flexible-minimum-order' ) ) );
			}
			wp_send_json_success( array( 'message' => __( 'Field updated successfully.', 'flexible-minimum-order' ) ) );
		}

		$result = $wpdb->insert( $table_name, $data, $formats );
		if ( false === $result ) {
			wp_send_json_error( array( 'message' => __( 'Failed to create field.', 'flexible-minimum-order' ) ) );
		}
		wp_send_json_success(
			array(
				'message' => __( 'Field created successfully.', 'flexible-minimum-order' ),
				'id'      => $wpdb->insert_id,
			)
		);
	}

	/**
	 * Delete a custom checkout field.
	 */
	public function ajax_delete_checkout_field() {
		$this->verify_request( self::NONCE_ACTION );

		$id = $this->post_int( 'id' );
		if ( $id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid field ID.', 'flexible-minimum-order' ) ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'flexmior_checkout_fields';

		$result = $wpdb->delete( $table_name, array( 'id' => $id ), array( '%d' ) );
		if ( false === $result ) {
			wp_send_json_error( array( 'message' => __( 'Failed to delete field.', 'flexible-minimum-order' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'Field deleted successfully.', 'flexible-minimum-order' ) ) );
	}

	/**
	 * Toggle a custom checkout field enabled state.
	 */
	public function ajax_toggle_checkout_field() {
		$this->verify_request( self::NONCE_ACTION );

		$id = $this->post_int( 'id' );
		if ( $id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid field ID.', 'flexible-minimum-order' ) ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'flexmior_checkout_fields';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$field = $wpdb->get_row( $wpdb->prepare( "SELECT field_enabled FROM `{$table_name}` WHERE id = %d", $id ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! $field ) {
			wp_send_json_error( array( 'message' => __( 'Field not found.', 'flexible-minimum-order' ) ) );
		}

		$new_enabled = $field->field_enabled ? 0 : 1;

		$result = $wpdb->update(
			$table_name,
			array( 'field_enabled' => $new_enabled ),
			array( 'id' => $id ),
			array( '%d' ),
			array( '%d' )
		);
		if ( false === $result ) {
			wp_send_json_error( array( 'message' => __( 'Failed to toggle field.', 'flexible-minimum-order' ) ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Field toggled successfully.', 'flexible-minimum-order' ),
				'enabled' => $new_enabled,
			)
		);
	}

	/**
	 * Reorder custom checkout fields.
	 */
	public function ajax_reorder_checkout_fields() {
		$this->verify_request( self::NONCE_ACTION );

		$fields = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		if ( isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
			$fields = array_map( 'absint', wp_unslash( $_POST['fields'] ) );
		}

		if ( empty( $fields ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid fields data.', 'flexible-minimum-order' ) ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'flexmior_checkout_fields';

		foreach ( $fields as $index => $field_id ) {
			$field_id = absint( $field_id );
			$priority = ( $index + 1 ) * 10;

			$wpdb->update(
				$table_name,
				array( 'field_priority' => $priority ),
				array( 'id' => $field_id ),
				array( '%d' ),
				array( '%d' )
			);
		}

		wp_send_json_success( array( 'message' => __( 'Fields reordered successfully.', 'flexible-minimum-order' ) ) );
	}
}
