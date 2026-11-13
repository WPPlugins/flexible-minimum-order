<?php
/**
 * Checkout Field Editor feature.
 *
 * Adds/hides WooCommerce checkout fields, validates & saves custom field data to the
 * order (HPOS-safe CRUD), and renders it in the admin order screen and emails.
 * Field CRUD/admin AJAX lives in Flexmior_Ajax_Checkout_Fields. Extracted verbatim.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checkout Field Editor feature module.
 */
class Flexmior_Feature_Checkout_Fields extends Flexmior_Feature {

	/**
	 * Per-request memo for the table-exists probe. Null until first checked.
	 *
	 * @var bool|null
	 */
	private $table_exists = null;

	/**
	 * Feature id.
	 *
	 * @return string
	 */
	public function id() {
		return 'checkout_field_editor';
	}

	/**
	 * Register checkout field hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_filter( 'woocommerce_checkout_fields', array( $this, 'add_custom_checkout_fields' ), 999 );
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_custom_checkout_fields' ) );
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'save_custom_checkout_fields' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'display_custom_fields_in_admin' ), 10, 1 );
		add_action( 'woocommerce_email_order_meta_fields', array( $this, 'display_custom_fields_in_email' ), 10, 3 );
	}

	/**
	 * Добавя custom checkout полета и скрива стандартните
	 */
	public function add_custom_checkout_fields( $fields ) {
		// Проверяваме дали функцията е активирана.
		if ( ! get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 ) ) {
			return $fields;
		}

		// Скриваме стандартните полета които са маркирани като скрити.
		$hidden_fields = get_option( 'flexmior_hidden_checkout_fields', array() );
		foreach ( $hidden_fields as $hidden_key ) {
			// Проверяваме в коя секция е полето.
			foreach ( $fields as $position => $position_fields ) {
				if ( isset( $position_fields[ $hidden_key ] ) ) {
					unset( $fields[ $position ][ $hidden_key ] );
				}
			}
		}

		// Прилагаме промените в required статуса на стандартните полета.
		$required_fields = get_option( 'flexmior_default_fields_required', array() );
		foreach ( $required_fields as $field_key => $required_value ) {
			foreach ( $fields as $position => $position_fields ) {
				if ( isset( $position_fields[ $field_key ] ) ) {
					$fields[ $position ][ $field_key ]['required'] = (bool) $required_value;
				}
			}
		}

		// Прилагаме промените в priority на стандартните полета.
		$priority_fields = get_option( 'flexmior_default_fields_priority', array() );
		foreach ( $priority_fields as $field_key => $priority_value ) {
			foreach ( $fields as $position => $position_fields ) {
				if ( isset( $position_fields[ $field_key ] ) ) {
					$fields[ $position ][ $field_key ]['priority'] = (int) $priority_value;
				}
			}
		}

		// Прилагаме промените в label, placeholder и description на стандартните полета.
		$custom_fields = get_option( 'flexmior_default_fields_custom', array() );
		foreach ( $custom_fields as $field_key => $custom_data ) {
			foreach ( $fields as $position => $position_fields ) {
				if ( isset( $position_fields[ $field_key ] ) ) {
					if ( isset( $custom_data['label'] ) && ! empty( $custom_data['label'] ) ) {
						$fields[ $position ][ $field_key ]['label'] = $custom_data['label'];
					}
					if ( isset( $custom_data['placeholder'] ) ) {
						$fields[ $position ][ $field_key ]['placeholder'] = $custom_data['placeholder'];
					}
					if ( isset( $custom_data['description'] ) ) {
						$fields[ $position ][ $field_key ]['description'] = $custom_data['description'];
					}
				}
			}
		}

		global $wpdb;
		$table_name = esc_sql( $wpdb->prefix . 'flexmior_checkout_fields' );

		// Проверяваме дали таблицата съществува.
		if ( ! $this->fields_table_exists( $table_name ) ) {
			return $fields;
		}

		// Fetch all enabled fields sorted by priority.
		// Table name derived from $wpdb->prefix and escaped via esc_sql; no user input in query.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$custom_fields = $wpdb->get_results(
			"SELECT * FROM `{$table_name}` WHERE field_enabled = 1 ORDER BY field_priority ASC, id ASC",
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( empty( $custom_fields ) ) {
			return $fields;
		}

		// Добавяме полетата според позицията им.
		foreach ( $custom_fields as $field_data ) {
			$position  = $field_data['field_position']; // billing, shipping, order
			$field_key = $field_data['field_key'];

			// Проверяваме условната логика.
			if ( ! empty( $field_data['field_conditional_logic'] ) ) {
				$conditional = json_decode( $field_data['field_conditional_logic'], true );
				if ( $conditional && ! $this->check_conditional_logic( $conditional ) ) {
					continue; // Пропускаме полето ако условието не е изпълнено
				}
			}

			// Инициализираме секцията ако не съществува.
			if ( ! isset( $fields[ $position ] ) ) {
				$fields[ $position ] = array();
			}

			// Подготвяме опциите за select/radio/checkbox.
			$options = array();
			if ( ! empty( $field_data['field_options'] ) ) {
				$options_raw = explode( "\n", $field_data['field_options'] );
				foreach ( $options_raw as $option ) {
					$option = trim( $option );
					if ( ! empty( $option ) ) {
						if ( strpos( $option, ':' ) !== false ) {
							list( $key, $value )     = explode( ':', $option, 2 );
							$options[ trim( $key ) ] = trim( $value );
						} else {
							$options[ $option ] = $option;
						}
					}
				}
			}

			// Създаваме полето.
			$field_config = array(
				'label'       => $field_data['field_label'],
				'placeholder' => ! empty( $field_data['field_placeholder'] ) ? $field_data['field_placeholder'] : '',
				'required'    => (bool) $field_data['field_required'],
				'class'       => $field_data['field_css_class'] ? explode( ' ', $field_data['field_css_class'] ) : array(),
				'priority'    => (int) $field_data['field_priority'],
			);

			// Добавяме wrapper class.
			if ( ! empty( $field_data['field_wrapper_class'] ) ) {
				$field_config['input_class'] = explode( ' ', $field_data['field_wrapper_class'] );
			}

			// Добавяме default value.
			if ( ! empty( $field_data['field_default_value'] ) ) {
				$field_config['default'] = $field_data['field_default_value'];
			}

			// Добавяме описание.
			if ( ! empty( $field_data['field_description'] ) ) {
				$field_config['description'] = $field_data['field_description'];
			}

			// Добавяме опции за select/radio/checkbox.
			if ( ! empty( $options ) ) {
				$field_config['options'] = $options;
			}

			// Добавяме валидация.
			if ( ! empty( $field_data['field_validation'] ) ) {
				$field_config['validate'] = explode( ',', $field_data['field_validation'] );
			}

			// Добавяме полето.
			$fields[ $position ][ $field_key ] = $field_config;
		}

		return $fields;
	}

	/**
	 * Проверява условната логика
	 */
	/**
	 * The submitted value of a checkout field, or null when the request carries no
	 * form state at all.
	 *
	 * During update_order_review WooCommerce sends the whole form serialised in
	 * `post_data` rather than as top-level keys, so reading only $_POST[ $field ]
	 * missed every value on exactly the request that re-renders the fields.
	 *
	 * @param string $field Field key.
	 * @return string|null
	 */
	private function posted_checkout_value( $field ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- runs inside WooCommerce checkout handling, which verifies its own nonce.
		if ( isset( $_POST['post_data'] ) ) {
			parse_str( wp_unslash( $_POST['post_data'] ), $data ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( is_array( $data ) && isset( $data[ $field ] ) && is_scalar( $data[ $field ] ) ) {
				return sanitize_text_field( (string) $data[ $field ] );
			}
		}

		if ( isset( $_POST[ $field ] ) && is_scalar( $_POST[ $field ] ) ) {
			return sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
		}

		// A POST that carries checkout state but not this field means "empty"; a request
		// with no checkout state at all means "unknown".
		if ( isset( $_POST['post_data'] ) || isset( $_POST['woocommerce-process-checkout-nonce'] ) ) {
			return '';
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		return null;
	}

	/**
	 * Whether the custom-fields table is present, resolved once per request.
	 *
	 * WooCommerce re-renders the checkout fields several times per page load and again
	 * on every update_order_review call, so this used to issue a SHOW TABLES round trip
	 * a double-digit number of times per checkout.
	 *
	 * @param string $table_name Fully qualified table name.
	 * @return bool
	 */
	private function fields_table_exists( $table_name ) {
		if ( null !== $this->table_exists ) {
			return $this->table_exists;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$this->table_exists = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name );

		if ( ! $this->table_exists ) {
			// Silently returning the untouched input meant every configured field just
			// stopped appearing, with nothing anywhere to say why.
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'ShopBoost: the checkout fields table (' . $table_name . ') is missing, so custom checkout fields are not being applied.' );
		}

		return $this->table_exists;
	}

	private function check_conditional_logic( $conditional ) {
		if ( empty( $conditional ) || ! isset( $conditional['field'] ) || ! isset( $conditional['operator'] ) || ! isset( $conditional['value'] ) ) {
			return true; // Ако няма условие, показваме полето
		}

		$field    = $conditional['field'];
		$operator = $conditional['operator'];
		$value    = $conditional['value'];

		$field_value = $this->posted_checkout_value( $field );

		// Unknown state — this is the initial GET render of the checkout, where no form
		// data exists yet. Show the field rather than hide it: hiding it here while
		// validation (which does see $_POST) later decides the condition is met left the
		// customer with a required field that was never on the page and a checkout that
		// could not be completed.
		if ( null === $field_value ) {
			return true;
		}

		switch ( $operator ) {
			case 'equals':
				return $field_value === $value;
			case 'not_equals':
				return $field_value !== $value;
			case 'contains':
				return strpos( $field_value, $value ) !== false;
			case 'not_contains':
				return strpos( $field_value, $value ) === false;
			case 'empty':
				return empty( $field_value );
			case 'not_empty':
				return ! empty( $field_value );
			default:
				return true;
		}
	}

	/**
	 * Валидира custom checkout полета
	 */
	public function validate_custom_checkout_fields() {
		// Проверяваме дали функцията е активирана.
		if ( ! get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 ) ) {
			return;
		}

		global $wpdb;
		$table_name = esc_sql( $wpdb->prefix . 'flexmior_checkout_fields' );

		if ( ! $this->fields_table_exists( $table_name ) ) {
			return;
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$custom_fields = $wpdb->get_results(
			"SELECT * FROM `{$table_name}` WHERE field_enabled = 1 AND field_required = 1",
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( $custom_fields as $field ) {
			$field_key = $field['field_key'];
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Runs inside WooCommerce's own checkout processing; WC handles the nonce.
			$field_value = isset( $_POST[ $field_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field_key ] ) ) : '';

			// Conditional logic check.
			if ( ! empty( $field['field_conditional_logic'] ) ) {
				$conditional = json_decode( $field['field_conditional_logic'], true );
				if ( $conditional && ! $this->check_conditional_logic( $conditional ) ) {
					continue; // Пропускаме валидацията ако условието не е изпълнено
				}
			}

			// Required field check.
			if ( $field['field_required'] && empty( $field_value ) ) {
				/* translators: %s: Checkout field label. */
				wc_add_notice( sprintf( __( '%s is a required field.', 'flexible-minimum-order' ), $field['field_label'] ), 'error' );
			}

			// Apply custom validation rules.
			if ( ! empty( $field['field_validation'] ) && ! empty( $field_value ) ) {
				$validations = explode( ',', $field['field_validation'] );
				foreach ( $validations as $validation ) {
					$validation = trim( $validation );
					switch ( $validation ) {
						case 'email':
							if ( ! is_email( $field_value ) ) {
								/* translators: %s: Checkout field label. */
								wc_add_notice( sprintf( __( '%s must be a valid email address.', 'flexible-minimum-order' ), $field['field_label'] ), 'error' );
							}
							break;
						case 'phone':
							if ( ! preg_match( '/^[\d\s\-\+\(\)]+$/', $field_value ) ) {
								/* translators: %s: Checkout field label. */
								wc_add_notice( sprintf( __( '%s must be a valid phone number.', 'flexible-minimum-order' ), $field['field_label'] ), 'error' );
							}
							break;
						case 'numeric':
							if ( ! is_numeric( $field_value ) ) {
								/* translators: %s: Checkout field label. */
								wc_add_notice( sprintf( __( '%s must be a number.', 'flexible-minimum-order' ), $field['field_label'] ), 'error' );
							}
							break;
					}
				}
			}
		}
	}

	/**
	 * Запазва custom checkout полета в поръчката
	 */
	public function save_custom_checkout_fields( $order_id, $data ) {
		// Проверяваме дали функцията е активирана.
		if ( ! get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 ) ) {
			return;
		}

		global $wpdb;
		$table_name = esc_sql( $wpdb->prefix . 'flexmior_checkout_fields' );

		if ( ! $this->fields_table_exists( $table_name ) ) {
			return;
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$custom_fields = $wpdb->get_results(
			"SELECT * FROM `{$table_name}` WHERE field_enabled = 1",
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		foreach ( $custom_fields as $field ) {
			$field_key = $field['field_key'];
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce handled by WooCommerce checkout.
			if ( isset( $_POST[ $field_key ] ) ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce handled by WooCommerce checkout.
				$field_value = sanitize_text_field( wp_unslash( $_POST[ $field_key ] ) );
				$order->update_meta_data( $field_key, $field_value );
			}
		}
		$order->save();
	}

	/**
	 * Показва custom полета в админ панела (детайли на поръчката)
	 */
	public function display_custom_fields_in_admin( $order ) {
		// Проверяваме дали функцията е активирана.
		if ( ! get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 ) ) {
			return;
		}

		global $wpdb;
		$table_name = esc_sql( $wpdb->prefix . 'flexmior_checkout_fields' );

		if ( ! $this->fields_table_exists( $table_name ) ) {
			return;
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$custom_fields = $wpdb->get_results(
			"SELECT * FROM `{$table_name}` WHERE field_enabled = 1 AND field_show_in_order = 1",
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( empty( $custom_fields ) ) {
			return;
		}

		echo '<div class="address"><p><strong>' . esc_html__( 'Custom Fields', 'flexible-minimum-order' ) . ':</strong></p>';
		foreach ( $custom_fields as $field ) {
			$field_value = $order->get_meta( $field['field_key'], true );
			if ( ! empty( $field_value ) ) {
				echo '<p><strong>' . esc_html( $field['field_label'] ) . ':</strong> ' . esc_html( $field_value ) . '</p>';
			}
		}
		echo '</div>';
	}

	/**
	 * Показва custom полета в имейли
	 */
	public function display_custom_fields_in_email( $fields, $sent_to_admin, $order ) {
		// Проверяваме дали функцията е активирана.
		if ( ! get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 ) ) {
			return $fields;
		}

		global $wpdb;
		$table_name = esc_sql( $wpdb->prefix . 'flexmior_checkout_fields' );

		if ( ! $this->fields_table_exists( $table_name ) ) {
			return $fields;
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$custom_fields = $wpdb->get_results(
			"SELECT * FROM `{$table_name}` WHERE field_enabled = 1 AND field_show_in_email = 1",
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( $custom_fields as $field ) {
			$field_value = $order->get_meta( $field['field_key'], true );
			if ( ! empty( $field_value ) ) {
				$fields[ $field['field_key'] ] = array(
					'label' => $field['field_label'],
					'value' => $field_value,
				);
			}
		}

		return $fields;
	}
}
