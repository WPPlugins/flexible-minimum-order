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
		add_action( 'wp_ajax_flexmior_md_get_promotions',     array( $this, 'ajax_get_promotions' ) );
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
	 * Flush WooCommerce caches for a product (and its variations) so price
	 * changes are reflected immediately on the storefront.
	 *
	 * WC_Product::save() clears most transients, but stale prices can linger in
	 * the object cache / price-lookup table / page cache after a sale price is
	 * applied, removed, or its schedule changes — producing prices that only
	 * correct themselves after the scheduled-sales cron runs or a hard refresh.
	 * Clearing explicitly here keeps the displayed price in sync with checkout.
	 *
	 * @param WC_Product $product Product object.
	 */
	protected function flush_product_caches( $product ) {
		if ( ! $product ) {
			return;
		}

		$pid = $product->get_id();

		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $pid );
		}
		clean_post_cache( $pid );

		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $vid ) {
				if ( function_exists( 'wc_delete_product_transients' ) ) {
					wc_delete_product_transients( $vid );
				}
				clean_post_cache( $vid );
			}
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
				$v->set_date_on_sale_from( null );
				$v->set_date_on_sale_to( null );
				$v->save();
			}
			delete_post_meta( $pid, '_flexmior_bulk_variation_backups' );
			delete_post_meta( $pid, '_flexmior_bulk_price_backup_regular' );
			delete_post_meta( $pid, '_flexmior_bulk_price_backup_sale' );
			delete_post_meta( $pid, '_flexmior_bulk_discount_active' );
			delete_post_meta( $pid, '_flexmior_promotion_id' );
			$this->sync_variable_parent( $pid );
			return true;
		}
		$reg  = get_post_meta( $pid, '_flexmior_bulk_price_backup_regular', true );
		$sale = get_post_meta( $pid, '_flexmior_bulk_price_backup_sale', true );
		$product->set_regular_price( ( null !== $reg && '' !== $reg ) ? wc_format_decimal( $reg ) : '' );
		$product->set_sale_price( ( null !== $sale && '' !== $sale ) ? wc_format_decimal( $sale ) : '' );
		$product->set_date_on_sale_from( null );
		$product->set_date_on_sale_to( null );
		delete_post_meta( $pid, '_flexmior_bulk_price_backup_regular' );
		delete_post_meta( $pid, '_flexmior_bulk_price_backup_sale' );
		delete_post_meta( $pid, '_flexmior_bulk_variation_backups' );
		delete_post_meta( $pid, '_flexmior_bulk_discount_active' );
		delete_post_meta( $pid, '_flexmior_promotion_id' );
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

		$page             = max( 1, $this->post_int( 'page', 1 ) );
		$per_page         = min( 100, max( 5, $this->post_int( 'per_page', 20 ) ) );
		$search           = $this->post_text( 'search' );
		$category         = $this->post_int( 'category' );
		$promotion_filter = $this->post_text( 'promotion_filter' ); // 'active', 'none', or ''
		$promotion_id     = $this->post_text( 'promotion_id' );     // specific promotion ID

		// Use WP_Query directly — wc_get_products() does not reliably support
		// meta_query or post__in when combined with paginate => true.
		$wp_args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'fields'         => 'ids',
		);

		if ( $search ) {
			$wp_args['s'] = $search;
		}

		if ( $category ) {
			$wp_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => array( absint( $category ) ),
				),
			);
		}

		if ( $promotion_id ) {
			$wp_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_flexmior_promotion_id',
					'value'   => sanitize_text_field( $promotion_id ),
					'compare' => '=',
				),
			);
		} elseif ( 'active' === $promotion_filter ) {
			$wp_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_flexmior_bulk_discount_active',
					'value'   => '1',
					'compare' => '=',
				),
			);
		} elseif ( 'none' === $promotion_filter ) {
			$wp_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_flexmior_bulk_discount_active',
					'compare' => 'NOT EXISTS',
				),
			);
		}

		$query    = new WP_Query( $wp_args );
		$products = array();

		if ( ! empty( $query->posts ) ) {
			foreach ( $query->posts as $product_id ) {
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
					'slug'            => rawurldecode( get_post_field( 'post_name', $product_id ) ),
					'is_variable'     => $is_variable && $var_count > 0,
					'variation_count' => $var_count,
					'has_backup'      => (bool) get_post_meta( $product_id, '_flexmior_bulk_discount_active', true ),
					'promotion_id'    => (string) get_post_meta( $product_id, '_flexmior_promotion_id', true ),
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
				'total'       => $query->found_posts,
				'total_pages' => $query->max_num_pages,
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
		$product_ids      = isset( $_POST['product_ids'] ) ? array_map( 'absint', (array) $_POST['product_ids'] ) : array();
		$action_type      = $this->post_text( 'action_type' );
		$value            = $this->post_text( 'value' );
		$promotion_id     = $this->post_text( 'promotion_id' );
		$promotion_label  = $this->post_text( 'promotion_label' );
		$date_from        = $this->post_text( 'date_from' );
		$date_to          = $this->post_text( 'date_to' );
		// Validate date format YYYY-MM-DD; clear if invalid.
		if ( $date_from && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ) {
			$date_from = '';
		}
		if ( $date_to && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ) {
			$date_to = '';
		}

		// Generate a promotion ID for new promotions created via sale_percent.
		if ( 'sale_percent' === $action_type && empty( $promotion_id ) ) {
			$promotion_id = 'promo_' . time() . '_' . wp_rand( 1000, 9999 );
		}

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
								$v->set_date_on_sale_from( $date_from ? $date_from . ' 00:00:00' : null );
								$v->set_date_on_sale_to( $date_to ? $date_to . ' 23:59:59' : null );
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
							$product->set_date_on_sale_from( $date_from ? $date_from . ' 00:00:00' : null );
							$product->set_date_on_sale_to( $date_to ? $date_to . ' 23:59:59' : null );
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
				// Track which promotion this product belongs to.
				if ( 'sale_percent' === $action_type && $promotion_id ) {
					update_post_meta( $pid, '_flexmior_promotion_id', $promotion_id );
				}
				// Flush WooCommerce price caches so the new/restored price is shown
				// immediately everywhere (listings, cart, mini-cart) without waiting
				// for the scheduled-sales cron or a hard refresh.
				$this->flush_product_caches( $product );
			}
		}

		// Persist named promotion record.
		if ( 'sale_percent' === $action_type && $promotion_id && $updated > 0 ) {
			$promotions = get_option( 'flexmior_promotions', array() );
			$label      = $promotion_label ? sanitize_text_field( $promotion_label ) : sprintf( '%s%% off', $value_num );
			$promotions[ $promotion_id ] = array(
				'id'         => $promotion_id,
				'label'      => $label,
				'pct'        => $value_num,
				'created_at' => current_time( 'mysql' ),
				'date_from'  => $date_from,
				'date_to'    => $date_to,
			);
			update_option( 'flexmior_promotions', $promotions, false );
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

		wp_send_json_success( array( 'message' => $msg, 'promotion_id' => $promotion_id ) );
	}

	/**
	 * AJAX: Save a single product field (inline edit).
	 */
	/**
	 * AJAX: Return list of named promotions with live product counts.
	 */
	public function ajax_get_promotions() {
		$this->verify_request( self::NONCE_ACTION );

		global $wpdb;

		$stored = get_option( 'flexmior_promotions', array() );

		// Count products per promotion_id in a single query.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.meta_value AS promo_id, COUNT(DISTINCT pm.post_id) AS cnt
				 FROM {$wpdb->postmeta} pm
				 INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
				 WHERE pm.meta_key = %s AND pm.meta_value != ''
				   AND p.post_type = 'product' AND p.post_status = 'publish'
				 GROUP BY pm.meta_value",
				'_flexmior_promotion_id'
			),
			ARRAY_A
		);

		$counts = array();
		foreach ( $rows as $row ) {
			$counts[ $row['promo_id'] ] = (int) $row['cnt'];
		}

		// Total with any active discount (for the "All" row).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_active = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT pm.post_id)
				 FROM {$wpdb->postmeta} pm
				 INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
				 WHERE pm.meta_key = %s AND pm.meta_value = '1'
				   AND p.post_type = 'product' AND p.post_status = 'publish'",
				'_flexmior_bulk_discount_active'
			)
		);

		$result  = array();
		$changed = false;
		foreach ( $stored as $id => $promo ) {
			$cnt = isset( $counts[ $id ] ) ? $counts[ $id ] : 0;
			if ( 0 === $cnt ) {
				unset( $stored[ $id ] );
				$changed = true;
				continue;
			}
			$result[] = array(
				'id'        => $promo['id'],
				'label'     => $promo['label'],
				'pct'       => $promo['pct'],
				'date'      => isset( $promo['created_at'] ) ? $promo['created_at'] : '',
				'date_from' => isset( $promo['date_from'] ) ? $promo['date_from'] : '',
				'date_to'   => isset( $promo['date_to'] ) ? $promo['date_to'] : '',
				'count'     => $cnt,
			);
		}

		if ( $changed ) {
			update_option( 'flexmior_promotions', $stored, false );
		}

		// Sort newest first.
		usort(
			$result,
			function ( $a, $b ) {
				return strcmp( $b['date'], $a['date'] );
			}
		);

		// Products with a discount but no named promotion (legacy / unlabeled).
		$named_sum = array_sum( array_column( $result, 'count' ) );
		$unlabeled = max( 0, $total_active - $named_sum );

		wp_send_json_success(
			array(
				'promotions'   => $result,
				'total_active' => $total_active,
				'unlabeled'    => $unlabeled,
			)
		);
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

		if ( ! $product_id || ! in_array( $field, array( 'price', 'sale_price', 'stock', 'categories', 'sku', 'name', 'slug' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request', 'flexible-minimum-order' ) ) );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'Product not found', 'flexible-minimum-order' ) ) );
		}
		if ( $product->is_type( 'variable' ) && count( $product->get_children() ) > 0 ) {
			if ( in_array( $field, array( 'price', 'sale_price', 'stock' ), true ) ) { // SKU is allowed for variable products
				wp_send_json_error(
					array(
						'message' => __( 'This product has variations. Use bulk actions to change prices/stock for all variations, or edit each variation in the product editor.', 'flexible-minimum-order' ),
					)
				);
			}
		}

		$display_value = '';
		switch ( $field ) {
			case 'name':
				$name = sanitize_text_field( $value );
				if ( '' === $name ) {
					wp_send_json_error( array( 'message' => __( 'Product name cannot be empty.', 'flexible-minimum-order' ) ) );
				}
				$product->set_name( $name );
				$product->save();
				$display_value = $product->get_name();
				break;
			case 'slug':
				// rawurldecode first so encoded Cyrillic (%d0%bf…) is treated as plain text by sanitize_title.
				$slug = sanitize_title( rawurldecode( $value ) );
				if ( '' === $slug ) {
					wp_send_json_error( array( 'message' => __( 'Slug cannot be empty.', 'flexible-minimum-order' ) ) );
				}
				wp_update_post( array(
					'ID'        => $product_id,
					'post_name' => $slug,
				) );
				$post          = get_post( $product_id );
				// Return decoded slug so the cell shows human-readable text, not %xx sequences.
				$display_value = $post ? rawurldecode( $post->post_name ) : rawurldecode( $slug );
				break;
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
			case 'sku':
				$sku = sanitize_text_field( $value );
				if ( '' !== $sku && wc_product_has_unique_sku( $product_id, $sku ) === false ) {
					wp_send_json_error( array( 'message' => __( 'SKU already exists for another product.', 'flexible-minimum-order' ) ) );
				}
				$product->set_sku( $sku );
				$product->save();
				$display_value = $product->get_sku() ? $product->get_sku() : '—';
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
