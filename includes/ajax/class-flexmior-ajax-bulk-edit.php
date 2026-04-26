<?php
/**
 * AJAX handlers for the Bulk Edit feature.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bulk Edit AJAX handler.
 */
class Flexmior_Ajax_Bulk_Edit extends Flexmior_Ajax_Handler {

	const NONCE_ACTION = 'flexmior_bulk_edit';

	/**
	 * Register AJAX hooks.
	 */
	public function register() {
		add_action( 'wp_ajax_flexmior_bulk_edit_get_products', array( $this, 'ajax_get_products' ) );
		add_action( 'wp_ajax_flexmior_bulk_edit_save', array( $this, 'ajax_save' ) );
		add_action( 'wp_ajax_flexmior_bulk_edit_save_single', array( $this, 'ajax_save_single' ) );
	}

	/**
	 * Ensure WooCommerce is active, otherwise terminate the AJAX request.
	 */
	protected function require_woocommerce() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'WooCommerce not active', 'flexible-minimum-order' ) ) );
		}
	}

	/**
	 * Sync variable product min/max prices after variation changes.
	 *
	 * @param int $parent_id Parent product ID.
	 */
	protected function sync_variable_parent( $parent_id ) {
		$parent_id = absint( $parent_id );
		if ( ! $parent_id ) {
			return;
		}
		if ( class_exists( 'WC_Product_Variable' ) && is_callable( array( 'WC_Product_Variable', 'sync' ) ) ) {
			\WC_Product_Variable::sync( $parent_id );
		}
	}

	/**
	 * Save current regular/sale prices once before bulk discount (only if no active backup).
	 * Variable products: backup each variation in JSON on parent.
	 *
	 * @param WC_Product $product Product object.
	 */
	protected function maybe_backup_prices( $product ) {
		$pid = $product->get_id();
		if ( get_post_meta( $pid, '_flexmior_bulk_discount_active', true ) ) {
			return;
		}
		if ( $product->is_type( 'variable' ) ) {
			$children = $product->get_children();
			$map      = array();
			foreach ( $children as $vid ) {
				$v = wc_get_product( $vid );
				if ( ! $v || ! $v->is_type( 'variation' ) ) {
					continue;
				}
				$reg                  = $v->get_regular_price( 'edit' );
				$sale                 = $v->get_sale_price( 'edit' );
				$map[ (string) $vid ] = array(
					'regular' => ( null !== $reg && '' !== $reg ) ? (string) $reg : '',
					'sale'    => ( null !== $sale && '' !== $sale ) ? (string) $sale : '',
				);
			}
			update_post_meta( $pid, '_flexmior_bulk_variation_backups', wp_json_encode( $map ) );
			delete_post_meta( $pid, '_flexmior_bulk_price_backup_regular' );
			delete_post_meta( $pid, '_flexmior_bulk_price_backup_sale' );
			update_post_meta( $pid, '_flexmior_bulk_discount_active', '1' );
			return;
		}
		update_post_meta( $pid, '_flexmior_bulk_price_backup_regular', $product->get_regular_price( 'edit' ) );
		$sale = $product->get_sale_price( 'edit' );
		update_post_meta( $pid, '_flexmior_bulk_price_backup_sale', ( null !== $sale && '' !== $sale ) ? (string) $sale : '' );
		delete_post_meta( $pid, '_flexmior_bulk_variation_backups' );
		update_post_meta( $pid, '_flexmior_bulk_discount_active', '1' );
	}

	/**
	 * Restore prices from backup and clear meta.
	 *
	 * @param WC_Product $product Product object.
	 * @return bool True if backup existed and was applied.
	 */
	protected function restore_product_prices( $product ) {
		$pid = $product->get_id();
		if ( ! get_post_meta( $pid, '_flexmior_bulk_discount_active', true ) ) {
			return false;
		}
		$var_json = get_post_meta( $pid, '_flexmior_bulk_variation_backups', true );
		if ( $var_json && $product->is_type( 'variable' ) ) {
			$map = json_decode( $var_json, true );
			if ( ! is_array( $map ) ) {
				$map = array();
			}
			foreach ( $map as $vid_key => $prices ) {
				$v = wc_get_product( absint( $vid_key ) );
				if ( ! $v || ! $v->is_type( 'variation' ) ) {
					continue;
				}
				$reg  = isset( $prices['regular'] ) ? $prices['regular'] : '';
				$sale = isset( $prices['sale'] ) ? $prices['sale'] : '';
				$v->set_regular_price( ( null !== $reg && '' !== $reg ) ? wc_format_decimal( $reg ) : '' );
				$v->set_sale_price( ( null !== $sale && '' !== $sale ) ? wc_format_decimal( $sale ) : '' );
				$v->save();
			}
			delete_post_meta( $pid, '_flexmior_bulk_variation_backups' );
			delete_post_meta( $pid, '_flexmior_bulk_price_backup_regular' );
			delete_post_meta( $pid, '_flexmior_bulk_price_backup_sale' );
			delete_post_meta( $pid, '_flexmior_bulk_discount_active' );
			$this->sync_variable_parent( $pid );
			return true;
		}
		$reg  = get_post_meta( $pid, '_flexmior_bulk_price_backup_regular', true );
		$sale = get_post_meta( $pid, '_flexmior_bulk_price_backup_sale', true );
		$product->set_regular_price( ( null !== $reg && '' !== $reg ) ? wc_format_decimal( $reg ) : '' );
		$product->set_sale_price( ( null !== $sale && '' !== $sale ) ? wc_format_decimal( $sale ) : '' );
		delete_post_meta( $pid, '_flexmior_bulk_price_backup_regular' );
		delete_post_meta( $pid, '_flexmior_bulk_price_backup_sale' );
		delete_post_meta( $pid, '_flexmior_bulk_variation_backups' );
		delete_post_meta( $pid, '_flexmior_bulk_discount_active' );
		return true;
	}

	/**
	 * Is the product variable with at least one variation?
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	protected function is_variable_with_variations( $product ) {
		return $product->is_type( 'variable' ) && count( $product->get_children() ) > 0;
	}

	/**
	 * AJAX: Get products for bulk edit.
	 */
	public function ajax_get_products() {
		$this->verify_request( self::NONCE_ACTION );
		$this->require_woocommerce();

		$page     = max( 1, $this->post_int( 'page', 1 ) );
		$per_page = min( 100, max( 5, $this->post_int( 'per_page', 20 ) ) );
		$search   = $this->post_text( 'search' );
		$category = $this->post_int( 'category' );

		$args = array(
			'limit'    => $per_page,
			'page'     => $page,
			'paginate' => true,
			'status'   => 'publish',
			'return'   => 'ids',
		);
		if ( $search ) {
			$args['s'] = $search;
		}
		if ( $category ) {
			$args['category'] = array( $category );
		}

		$results  = wc_get_products( $args );
		$products = array();

		if ( ! empty( $results->products ) ) {
			foreach ( $results->products as $product_id ) {
				$product = wc_get_product( $product_id );
				if ( ! $product ) {
					continue;
				}
				$cats      = wp_get_post_terms( $product_id, 'product_cat' );
				$cat_names = array();
				$cat_ids   = array();
				if ( ! is_wp_error( $cats ) ) {
					foreach ( $cats as $c ) {
						$cat_names[] = $c->name;
						$cat_ids[]   = (int) $c->term_id;
					}
				}
				$is_variable = $product->is_type( 'variable' );
				$var_count   = $is_variable ? count( $product->get_children() ) : 0;
				if ( $is_variable && $var_count > 0 ) {
					$min_reg       = $product->get_variation_regular_price( 'min', true );
					$max_reg       = $product->get_variation_regular_price( 'max', true );
					$min_sale      = $product->get_variation_sale_price( 'min', true );
					$max_sale      = $product->get_variation_sale_price( 'max', true );
					$reg_price     = $min_reg;
					$sale_pr       = $min_sale;
					$price_display = '';
					if ( '' !== $min_reg && null !== $min_reg ) {
						$min_f         = (float) $min_reg;
						$max_f         = (float) $max_reg;
						$price_display = ( $min_f === $max_f ) ? wc_price( $min_f ) : wc_price( $min_f ) . ' – ' . wc_price( $max_f );
					} else {
						$price_display = '—';
					}
					$sale_display = '—';
					if ( '' !== $min_sale && null !== $min_sale && (float) $min_sale > 0 ) {
						$min_sf       = (float) $min_sale;
						$max_sf       = (float) $max_sale;
						$sale_display = ( $min_sf === $max_sf ) ? wc_price( $min_sf ) : wc_price( $min_sf ) . ' – ' . wc_price( $max_sf );
					}
					$stock_qty = null;
				} else {
					$reg_price     = $product->get_regular_price();
					$sale_pr       = $product->get_sale_price();
					$price_display = $reg_price ? wc_price( $reg_price ) : '';
					$sale_display  = $sale_pr ? wc_price( $sale_pr ) : '';
					$stock_qty     = $product->get_stock_quantity();
				}
				$image_id  = $product->get_image_id();
				$image_url = '';
				if ( $image_id ) {
					$img       = wp_get_attachment_image_src( $image_id, 'thumbnail' );
					$image_url = $img && isset( $img[0] ) ? $img[0] : '';
				}
				$products[] = array(
					'id'              => $product->get_id(),
					'name'            => $product->get_name(),
					'is_variable'     => $is_variable && $var_count > 0,
					'variation_count' => $var_count,
					'has_backup'      => (bool) get_post_meta( $product_id, '_flexmior_bulk_discount_active', true ),
					'image_url'       => $image_url,
					'sku'             => $product->get_sku(),
					'price'           => $price_display,
					'price_raw'       => ( '' !== $reg_price && null !== $reg_price ) ? (float) $reg_price : '',
					'sale_price'      => $sale_display,
					'sale_price_raw'  => ( '' !== $sale_pr && null !== $sale_pr && (float) $sale_pr > 0 ) ? (float) $sale_pr : '',
					'manage_stock'    => $product->get_manage_stock(),
					'stock_quantity'  => ( null !== $stock_qty && '' !== $stock_qty ) ? (int) $stock_qty : '',
					'stock_status'    => $product->get_stock_status(),
					'categories'      => implode( ', ', $cat_names ),
					'category_ids'    => $cat_ids,
					'edit_link'       => get_edit_post_link( $product_id, 'raw' ),
				);
			}
		}

		wp_send_json_success(
			array(
				'products'    => $products,
				'page'        => $page,
				'total'       => $results->total,
				'total_pages' => $results->max_num_pages,
			)
		);
	}

	/**
	 * AJAX: Save bulk edit changes.
	 */
	public function ajax_save() {
		$this->verify_request( self::NONCE_ACTION );
		$this->require_woocommerce();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$product_ids = isset( $_POST['product_ids'] ) ? array_map( 'absint', (array) $_POST['product_ids'] ) : array();
		$action_type = $this->post_text( 'action_type' );
		$value       = $this->post_text( 'value' );

		if ( empty( $product_ids ) || ! $action_type ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request', 'flexible-minimum-order' ) ) );
		}

		$updated   = 0;
		$skipped   = 0;
		$value_num = floatval( $value );

		foreach ( $product_ids as $pid ) {
			$product = wc_get_product( $pid );
			if ( ! $product ) {
				continue;
			}
			$changed = false;
			$is_var  = $this->is_variable_with_variations( $product );

			switch ( $action_type ) {
				case 'set_price':
					if ( $is_var ) {
						foreach ( $product->get_children() as $vid ) {
							$v = wc_get_product( $vid );
							if ( $v && $v->is_type( 'variation' ) ) {
								$v->set_regular_price( $value_num );
								$v->save();
								$changed = true;
							}
						}
						if ( $changed ) {
							$this->sync_variable_parent( $product->get_id() );
						}
					} else {
						$product->set_regular_price( $value_num );
						$changed = true;
					}
					break;
				case 'increase_price':
					if ( $is_var ) {
						foreach ( $product->get_children() as $vid ) {
							$v = wc_get_product( $vid );
							if ( ! $v || ! $v->is_type( 'variation' ) ) {
								continue;
							}
							$curr = (float) $v->get_regular_price();
							if ( $curr > 0 ) {
								$v->set_regular_price( $curr * ( 1 + $value_num / 100 ) );
								$v->save();
								$changed = true;
							}
						}
						if ( $changed ) {
							$this->sync_variable_parent( $product->get_id() );
						}
					} else {
						$curr = (float) $product->get_regular_price();
						if ( $curr > 0 ) {
							$product->set_regular_price( $curr * ( 1 + $value_num / 100 ) );
							$changed = true;
						}
					}
					break;
				case 'decrease_price':
					if ( $is_var ) {
						$will_discount = false;
						foreach ( $product->get_children() as $vid ) {
							$v = wc_get_product( $vid );
							if ( $v && $v->is_type( 'variation' ) && (float) $v->get_regular_price() > 0 ) {
								$will_discount = true;
								break;
							}
						}
						if ( $will_discount ) {
							$this->maybe_backup_prices( $product );
						}
						foreach ( $product->get_children() as $vid ) {
							$v = wc_get_product( $vid );
							if ( ! $v || ! $v->is_type( 'variation' ) ) {
								continue;
							}
							$curr = (float) $v->get_regular_price();
							if ( $curr > 0 ) {
								$v->set_regular_price( max( 0, $curr * ( 1 - $value_num / 100 ) ) );
								$v->save();
								$changed = true;
							}
						}
						if ( $changed ) {
							$this->sync_variable_parent( $product->get_id() );
						}
					} else {
						$curr = (float) $product->get_regular_price();
						if ( $curr > 0 ) {
							$this->maybe_backup_prices( $product );
							$product->set_regular_price( max( 0, $curr * ( 1 - $value_num / 100 ) ) );
							$changed = true;
						}
					}
					break;
				case 'set_stock':
					if ( $is_var ) {
						foreach ( $product->get_children() as $vid ) {
							$v = wc_get_product( $vid );
							if ( $v && $v->is_type( 'variation' ) ) {
								$v->set_manage_stock( true );
								$v->set_stock_quantity( intval( $value ) );
								$v->save();
								$changed = true;
							}
						}
						if ( $changed ) {
							$this->sync_variable_parent( $product->get_id() );
						}
					} else {
						$product->set_manage_stock( true );
						$product->set_stock_quantity( intval( $value ) );
						$changed = true;
					}
					break;
				case 'add_sale':
					if ( $is_var ) {
						$this->maybe_backup_prices( $product );
						foreach ( $product->get_children() as $vid ) {
							$v = wc_get_product( $vid );
							if ( $v && $v->is_type( 'variation' ) ) {
								$v->set_sale_price( $value_num );
								$v->save();
								$changed = true;
							}
						}
						if ( $changed ) {
							$this->sync_variable_parent( $product->get_id() );
						}
					} else {
						$this->maybe_backup_prices( $product );
						$product->set_sale_price( $value_num );
						$changed = true;
					}
					break;
				case 'remove_sale':
					if ( $is_var ) {
						foreach ( $product->get_children() as $vid ) {
							$v = wc_get_product( $vid );
							if ( $v && $v->is_type( 'variation' ) ) {
								$v->set_sale_price( '' );
								$v->save();
								$changed = true;
							}
						}
						if ( $changed ) {
							$this->sync_variable_parent( $product->get_id() );
						}
					} else {
						$product->set_sale_price( '' );
						$changed = true;
					}
					break;
				case 'sale_percent':
					if ( $is_var ) {
						$will_discount = false;
						foreach ( $product->get_children() as $vid ) {
							$v = wc_get_product( $vid );
							if ( $v && $v->is_type( 'variation' ) && (float) $v->get_regular_price() > 0 ) {
								$will_discount = true;
								break;
							}
						}
						if ( $will_discount ) {
							$this->maybe_backup_prices( $product );
						}
						foreach ( $product->get_children() as $vid ) {
							$v = wc_get_product( $vid );
							if ( ! $v || ! $v->is_type( 'variation' ) ) {
								continue;
							}
							$curr = (float) $v->get_regular_price();
							if ( $curr > 0 ) {
								$sale = $curr * ( 1 - $value_num / 100 );
								$v->set_sale_price( max( 0, $sale ) );
								$v->save();
								$changed = true;
							}
						}
						if ( $changed ) {
							$this->sync_variable_parent( $product->get_id() );
						}
					} else {
						$curr = (float) $product->get_regular_price();
						if ( $curr > 0 ) {
							$this->maybe_backup_prices( $product );
							$sale = $curr * ( 1 - $value_num / 100 );
							$product->set_sale_price( max( 0, $sale ) );
							$changed = true;
						}
					}
					break;
				case 'restore_bulk_discount':
					if ( $this->restore_product_prices( $product ) ) {
						$changed = true;
					} else {
						++$skipped;
					}
					break;
			}

			if ( $changed && ! $is_var ) {
				$product->save();
			}
			if ( $changed ) {
				++$updated;
			}
		}

		if ( 'restore_bulk_discount' === $action_type ) {
			$msg = sprintf(
				/* translators: 1: restored count, 2: skipped count */
				__( '%1$d product(s) restored. %2$d skipped (no saved backup).', 'flexible-minimum-order' ),
				$updated,
				$skipped
			);
		} else {
			$msg = sprintf(
				/* translators: %d: number of updated products */
				__( '%d product(s) updated.', 'flexible-minimum-order' ),
				$updated
			);
		}

		wp_send_json_success( array( 'message' => $msg ) );
	}

	/**
	 * AJAX: Save a single product field (inline edit).
	 */
	public function ajax_save_single() {
		$this->verify_request( self::NONCE_ACTION );
		$this->require_woocommerce();

		$product_id = $this->post_int( 'product_id' );
		$field      = $this->post_text( 'field' );

		$value = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		if ( isset( $_POST['value'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Array is sanitized element-wise in the branch below.
			$raw_value = wp_unslash( $_POST['value'] );
			if ( is_array( $raw_value ) ) {
				$value = array_map( 'sanitize_text_field', $raw_value );
			} else {
				$value = sanitize_text_field( $raw_value );
			}
		}

		if ( ! $product_id || ! in_array( $field, array( 'price', 'sale_price', 'stock', 'categories' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request', 'flexible-minimum-order' ) ) );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'Product not found', 'flexible-minimum-order' ) ) );
		}
		if ( $product->is_type( 'variable' ) && count( $product->get_children() ) > 0 ) {
			if ( in_array( $field, array( 'price', 'sale_price', 'stock' ), true ) ) {
				wp_send_json_error(
					array(
						'message' => __( 'This product has variations. Use bulk actions to change prices/stock for all variations, or edit each variation in the product editor.', 'flexible-minimum-order' ),
					)
				);
			}
		}

		$display_value = '';
		switch ( $field ) {
			case 'price':
				$product->set_regular_price( floatval( $value ) );
				$product->save();
				$display_value = $product->get_regular_price() ? wc_price( $product->get_regular_price() ) : '';
				break;
			case 'sale_price':
				$val = '' === trim( $value ) ? '' : floatval( $value );
				$product->set_sale_price( $val );
				$product->save();
				$display_value = $product->get_sale_price() ? wc_price( $product->get_sale_price() ) : '—';
				break;
			case 'stock':
				$product->set_manage_stock( true );
				$product->set_stock_quantity( intval( $value ) );
				$product->save();
				$display_value = $product->get_stock_quantity();
				break;
			case 'categories':
				$cat_ids = array();
				if ( is_array( $value ) ) {
					$cat_ids = array_map( 'absint', $value );
				} elseif ( is_string( $value ) ) {
					$decoded = json_decode( $value, true );
					$cat_ids = is_array( $decoded ) ? array_map( 'absint', $decoded ) : array();
				}
				$cat_ids = array_filter( $cat_ids );
				wp_set_object_terms( $product_id, $cat_ids, 'product_cat' );
				$terms = wp_get_post_terms( $product_id, 'product_cat' );
				$names = array();
				if ( ! is_wp_error( $terms ) ) {
					foreach ( $terms as $t ) {
						$names[] = $t->name;
					}
				}
				$joined        = implode( ', ', $names );
				$display_value = '' !== $joined ? $joined : '—';
				break;
		}

		wp_send_json_success( array( 'display' => $display_value ) );
	}
}
