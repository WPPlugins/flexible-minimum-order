<?php
/**
 * Buy X Get Y Free (BOGO) feature.
 *
 * For targeted products, every N purchased units of the SAME product grant M free
 * units of that product. The free units are added to the cart as a separate line at
 * price 0.00 (e.g. "buy 4 → the 5th is free"; buy 8 → 2 free).
 *
 * Targeting is additive: a product qualifies if it is individually selected OR it
 * belongs to one of the selected categories. Counting is per product line and the
 * ratio (N buy / M get) is configurable.
 * Free lines are flagged in cart item data, recomputed on every cart change behind
 * a re-entrancy guard, priced to zero, and shown as a locked "gift" line.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Buy X Get Y Free feature module.
 */
class Flexmior_Feature_Bogo extends Flexmior_Feature {

	/**
	 * Cart item data flag marking an auto-added free line.
	 */
	const FREE_FLAG = 'flexmior_bogo_free';

	/**
	 * Re-entrancy guard — cart mutations inside sync() re-trigger woocommerce_cart_updated.
	 *
	 * @var bool
	 */
	private $syncing = false;

	/**
	 * Feature id → option flexmior_feature_bogo_enabled.
	 *
	 * @return string
	 */
	public function id() {
		return 'bogo';
	}

	/**
	 * Register cart hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'sync' ), 20 );
		add_action( 'woocommerce_cart_updated', array( $this, 'sync' ), 20 );
		add_action( 'woocommerce_add_to_cart', array( $this, 'sync' ), 20 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'zero_free_prices' ), 999 );

		// Presentation of the free line.
		add_filter( 'woocommerce_cart_item_quantity', array( $this, 'lock_free_quantity' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_name', array( $this, 'label_free_item' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_remove_link', array( $this, 'hide_free_remove_link' ), 10, 2 );
	}

	/**
	 * Configured "buy N" quantity (minimum 1).
	 *
	 * @return int
	 */
	private function buy_qty() {
		return max( 1, (int) get_option( 'flexmior_bogo_buy', 4 ) );
	}

	/**
	 * Configured "get M free" quantity (minimum 1).
	 *
	 * @return int
	 */
	private function get_qty() {
		return max( 1, (int) get_option( 'flexmior_bogo_get', 1 ) );
	}

	/**
	 * Configured product category ids the promotion applies to.
	 *
	 * @return int[]
	 */
	private function category_ids() {
		$ids = get_option( 'flexmior_bogo_category_ids', array() );
		return is_array( $ids ) ? array_map( 'absint', $ids ) : array();
	}

	/**
	 * Configured individual product ids the promotion applies to.
	 *
	 * @return int[]
	 */
	private function product_ids() {
		$ids = get_option( 'flexmior_bogo_product_ids', array() );
		return is_array( $ids ) ? array_map( 'absint', $ids ) : array();
	}

	/**
	 * Whether the promotion is configured at all (at least one category or product).
	 *
	 * @return bool
	 */
	private function has_targets() {
		return ! empty( $this->category_ids() ) || ! empty( $this->product_ids() );
	}

	/**
	 * Whether a product is targeted by the promotion.
	 *
	 * A product qualifies when it is explicitly selected OR belongs to at least one
	 * selected category. The two targeting modes are additive, so a store can use
	 * categories only, individual products only, or a mix of both.
	 *
	 * @param int $product_id Product (parent) id.
	 * @return bool
	 */
	private function product_eligible( $product_id ) {
		$product_id = absint( $product_id );

		$products = $this->product_ids();
		if ( ! empty( $products ) && in_array( $product_id, $products, true ) ) {
			return true;
		}

		$cats = $this->category_ids();
		if ( ! empty( $cats ) && has_term( $cats, 'product_cat', $product_id ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Signature for grouping a product/variation across cart lines.
	 *
	 * @param int $product_id   Product id.
	 * @param int $variation_id Variation id (0 for simple).
	 * @return string
	 */
	private function signature( $product_id, $variation_id ) {
		return absint( $product_id ) . ':' . absint( $variation_id );
	}

	/**
	 * Recompute the free lines to match current paid quantities.
	 *
	 * @return void
	 */
	public function sync() {
		if ( $this->syncing ) {
			return;
		}
		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
			return;
		}
		if ( ! $this->has_targets() ) {
			return;
		}

		$cart = WC()->cart;
		$buy  = $this->buy_qty();
		$get  = $this->get_qty();

		// Tally paid quantities per eligible product, and index existing free lines.
		$paid          = array();
		$existing_free = array();
		foreach ( $cart->get_cart() as $key => $item ) {
			$product_id   = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
			$variation_id = isset( $item['variation_id'] ) ? absint( $item['variation_id'] ) : 0;
			$sig          = $this->signature( $product_id, $variation_id );

			if ( ! empty( $item[ self::FREE_FLAG ] ) ) {
				$existing_free[ $sig ] = $key;
				continue;
			}
			if ( ! $product_id || ! $this->product_eligible( $product_id ) ) {
				continue;
			}
			if ( ! isset( $paid[ $sig ] ) ) {
				$paid[ $sig ] = array(
					'product_id'   => $product_id,
					'variation_id' => $variation_id,
					'qty'          => 0,
				);
			}
			$paid[ $sig ]['qty'] += (int) $item['quantity'];
		}

		$this->syncing = true;

		// Create / adjust free lines to the desired quantity.
		foreach ( $paid as $sig => $p ) {
			$desired = intdiv( $p['qty'], $buy ) * $get;

			if ( isset( $existing_free[ $sig ] ) ) {
				$key     = $existing_free[ $sig ];
				$current = isset( $cart->get_cart()[ $key ] ) ? (int) $cart->get_cart()[ $key ]['quantity'] : 0;
				if ( $desired <= 0 ) {
					$cart->remove_cart_item( $key );
				} elseif ( $current !== $desired ) {
					$cart->set_quantity( $key, $desired, false );
				}
				unset( $existing_free[ $sig ] );
			} elseif ( $desired > 0 ) {
				// add_to_cart() returns false and queues a WooCommerce error notice when
				// the gift cannot be added (out of stock, sold individually, an "Any"
				// variation). Sync re-runs on every cart and checkout render, so that
				// notice used to come back on every page load with no way to clear it.
				// Swallow the notice and simply skip the gift for this request.
				$notices_before = function_exists( 'wc_get_notices' ) ? wc_get_notices( 'error' ) : array();

				$added = $cart->add_to_cart(
					$p['product_id'],
					$desired,
					$p['variation_id'],
					array(),
					array( self::FREE_FLAG => true )
				);

				if ( ! $added && function_exists( 'wc_set_notices' ) ) {
					wc_set_notices( array_merge( wc_get_notices(), array( 'error' => $notices_before ) ) );
				}
			}
		}

		// Remove orphaned free lines (parent removed or no longer eligible).
		foreach ( $existing_free as $key ) {
			$cart->remove_cart_item( $key );
		}

		$this->syncing = false;
	}

	/**
	 * Zero the price of every free line before totals are calculated.
	 *
	 * @param WC_Cart $cart Cart object.
	 * @return void
	 */
	public function zero_free_prices( $cart ) {
		if ( ! $cart || ! is_a( $cart, 'WC_Cart' ) ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( ! empty( $item[ self::FREE_FLAG ] ) && isset( $item['data'] ) && is_object( $item['data'] ) ) {
				$item['data']->set_price( 0 );
			}
		}
	}

	/**
	 * Render the free line quantity as static text (not editable).
	 *
	 * @param string $product_quantity Quantity HTML.
	 * @param string $cart_item_key    Cart item key.
	 * @param array  $cart_item        Cart item.
	 * @return string
	 */
	public function lock_free_quantity( $product_quantity, $cart_item_key, $cart_item ) {
		if ( ! empty( $cart_item[ self::FREE_FLAG ] ) ) {
			$qty = isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 0;
			return '<span class="fmo-bogo-free-qty">' . esc_html( $qty ) . '</span>';
		}
		return $product_quantity;
	}

	/**
	 * Append a "gift" badge to the free line name.
	 *
	 * @param string $name          Item name HTML.
	 * @param array  $cart_item     Cart item.
	 * @param string $cart_item_key Cart item key.
	 * @return string
	 */
	public function label_free_item( $name, $cart_item, $cart_item_key ) {
		if ( ! empty( $cart_item[ self::FREE_FLAG ] ) ) {
			$badge = ' <span class="fmo-bogo-gift-badge">🎁 ' . esc_html__( 'Free gift', 'flexible-minimum-order' ) . '</span>';
			return $name . $badge;
		}
		return $name;
	}

	/**
	 * Hide the remove link for free lines (they are managed automatically).
	 *
	 * @param string $link          Remove link HTML.
	 * @param string $cart_item_key Cart item key.
	 * @return string
	 */
	public function hide_free_remove_link( $link, $cart_item_key ) {
		$cart = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart() : array();
		if ( isset( $cart[ $cart_item_key ] ) && ! empty( $cart[ $cart_item_key ][ self::FREE_FLAG ] ) ) {
			return '';
		}
		return $link;
	}
}
