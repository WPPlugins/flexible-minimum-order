<?php
/**
 * Secondary Currency Prices feature (formerly "BGN ↔ EUR").
 *
 * Shows one or more secondary-currency equivalents next to every price across the
 * store. Works for ANY store currency: the admin configures a list of secondary
 * currencies, each with a manual conversion rate (interpreted as
 * "1 [store currency] = rate [secondary currency]").
 *
 * The BGN↔EUR pair is a special case: its rate is legally fixed at 1.95583 (EU law
 * for Bulgaria's Eurozone accession) and is always forced to that value regardless
 * of the entered rate.
 *
 * Backward compatibility: the feature id, option keys (flexmior_bgn_eur_*) and the
 * class name are unchanged. If no secondary currencies are configured yet and the
 * store is BGN or EUR, the module falls back to the original counterpart-at-fixed-rate
 * behaviour, so existing installs keep working with no reconfiguration.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Secondary currency feature module.
 */
class Flexmior_Feature_Bgn_Eur extends Flexmior_Feature {

	/**
	 * Fixed ECB rate (1 EUR = 1.95583 BGN). Set by EU law; not configurable for the
	 * BGN↔EUR pair.
	 */
	const BGN_EUR_RATE = 1.95583;

	/**
	 * Option holding the configured secondary currencies:
	 * array of array( 'currency' => 'EUR', 'rate' => 0.51129 ).
	 */
	const CURRENCIES_OPTION = 'flexmior_secondary_currencies';

	/**
	 * Feature id → option flexmior_feature_bgn_eur_enabled (kept for compatibility).
	 *
	 * @return string
	 */
	public function id() {
		return 'bgn_eur';
	}

	/**
	 * Register price-display filters across product, cart, order and mini-cart.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_filter( 'woocommerce_get_price_html',                  array( $this, 'bgn_eur_price_html' ),           20, 2 );
		add_filter( 'woocommerce_variable_price_html',             array( $this, 'bgn_eur_variable_price_html' ),  20, 2 );
		add_filter( 'woocommerce_cart_item_price',                 array( $this, 'bgn_eur_cart_item_price' ),      20, 3 );
		add_filter( 'woocommerce_cart_item_subtotal',              array( $this, 'bgn_eur_cart_item_subtotal' ),   20, 3 );
		add_filter( 'woocommerce_cart_totals_order_total_html',    array( $this, 'bgn_eur_cart_total' ),           20 );
		add_filter( 'woocommerce_order_formatted_line_subtotal',   array( $this, 'bgn_eur_order_line_subtotal' ),  20, 3 );
		add_filter( 'woocommerce_get_order_item_totals',           array( $this, 'bgn_eur_order_item_totals' ),    20, 3 );
		add_filter( 'woocommerce_widget_cart_item_quantity',       array( $this, 'bgn_eur_mini_cart_item' ),       20, 3 );
		// CSS for .fmo-eur-price is in frontend.css (always loaded on WooCommerce pages).
	}

	/**
	 * Whether dual pricing should render: WooCommerce present and at least one
	 * resolvable secondary currency configured (or the legacy BGN/EUR fallback).
	 *
	 * @return bool
	 */
	private function bgn_eur_should_display() {
		if ( ! function_exists( 'get_woocommerce_currency' ) ) {
			return false;
		}
		$currencies = $this->get_secondary_currencies();
		return ! empty( $currencies );
	}

	/**
	 * Resolve the store → secondary multiplier for a given secondary currency.
	 * The BGN↔EUR pair is always forced to the legal fixed rate; every other pair
	 * uses the admin-entered custom rate.
	 *
	 * @param string $store     Store currency code.
	 * @param string $secondary Secondary currency code.
	 * @param float  $custom    Admin-entered rate (store → secondary multiplier).
	 * @return float Multiplier, or 0 when unusable.
	 */
	private function resolve_rate( $store, $secondary, $custom ) {
		if ( 'BGN' === $store && 'EUR' === $secondary ) {
			return 1 / self::BGN_EUR_RATE;
		}
		if ( 'EUR' === $store && 'BGN' === $secondary ) {
			return self::BGN_EUR_RATE;
		}
		$custom = (float) $custom;
		return $custom > 0 ? $custom : 0.0;
	}

	/**
	 * Configured secondary currencies, resolved and filtered.
	 *
	 * Returns a list of array( 'currency' => CODE, 'rate' => float ) for every
	 * configured currency that differs from the store currency and has a usable rate.
	 * When nothing is configured, falls back to the original BGN↔EUR counterpart so
	 * existing installs are unaffected.
	 *
	 * @return array<int,array{currency:string,rate:float}>
	 */
	private function get_secondary_currencies() {
		$store = get_woocommerce_currency();

		$configured = get_option( self::CURRENCIES_OPTION, array() );
		if ( is_array( $configured ) && ! empty( $configured ) ) {
			$out = array();
			foreach ( $configured as $row ) {
				$code = isset( $row['currency'] ) ? strtoupper( (string) $row['currency'] ) : '';
				if ( '' === $code || $code === $store ) {
					continue;
				}
				$rate = $this->resolve_rate( $store, $code, isset( $row['rate'] ) ? $row['rate'] : 0 );
				if ( $rate > 0 ) {
					$out[] = array(
						'currency' => $code,
						'rate'     => $rate,
					);
				}
			}
			return $out;
		}

		// Legacy fallback — no currencies configured yet: preserve the original
		// BGN↔EUR behaviour so existing installs keep working unchanged.
		if ( 'BGN' === $store ) {
			return array(
				array(
					'currency' => 'EUR',
					'rate'     => $this->resolve_rate( 'BGN', 'EUR', 0 ),
				),
			);
		}
		if ( 'EUR' === $store ) {
			return array(
				array(
					'currency' => 'BGN',
					'rate'     => $this->resolve_rate( 'EUR', 'BGN', 0 ),
				),
			);
		}

		return array();
	}

	/**
	 * Convert a store-currency amount using a resolved multiplier.
	 *
	 * @param float $amount Store-currency amount.
	 * @param float $rate   store → secondary multiplier.
	 * @return float Secondary amount (2 decimals).
	 */
	private function bgn_eur_convert( $amount, $rate ) {
		return round( ( (float) $amount ) * (float) $rate, 2 );
	}

	/**
	 * Wrap a formatted list of secondary prices in the chosen format/position.
	 *
	 * @param string $primary_html   Original WooCommerce price HTML.
	 * @param string $secondary_inner Already-formatted secondary price(s) (may include
	 *                                a " / " separated list and ranges).
	 * @return string
	 */
	private function bgn_eur_wrap( $primary_html, $secondary_inner ) {
		$format   = get_option( 'flexmior_bgn_eur_format', 'brackets' );
		$position = get_option( 'flexmior_bgn_eur_position', 'after' );

		if ( 'slash' === $format ) {
			$secondary = '<span class="fmo-eur-price">/ ' . $secondary_inner . '</span>';
		} else {
			$secondary = '<span class="fmo-eur-price">(' . $secondary_inner . ')</span>';
		}

		return 'before' === $position
			? $secondary . '&nbsp;' . $primary_html
			: $primary_html . '&nbsp;' . $secondary;
	}

	/**
	 * Build the full dual-price HTML for a single amount across all secondary currencies.
	 *
	 * @param string $primary_html Original WooCommerce price HTML.
	 * @param float  $amount       Store-currency amount to convert.
	 * @return string
	 */
	private function bgn_eur_build_html( $primary_html, $amount ) {
		$currencies = $this->get_secondary_currencies();
		if ( empty( $currencies ) || (float) $amount <= 0 ) {
			return $primary_html;
		}

		$parts = array();
		foreach ( $currencies as $c ) {
			$parts[] = wc_price(
				$this->bgn_eur_convert( $amount, $c['rate'] ),
				array( 'currency' => $c['currency'] )
			);
		}

		return $this->bgn_eur_wrap( $primary_html, implode( ' / ', $parts ) );
	}

	/**
	 * Build the dual-price HTML for a min–max range across all secondary currencies.
	 *
	 * @param string $primary_html Original WooCommerce price HTML.
	 * @param float  $min          Store-currency minimum.
	 * @param float  $max          Store-currency maximum.
	 * @return string
	 */
	private function bgn_eur_build_range_html( $primary_html, $min, $max ) {
		$currencies = $this->get_secondary_currencies();
		if ( empty( $currencies ) || (float) $min <= 0 ) {
			return $primary_html;
		}

		$parts = array();
		foreach ( $currencies as $c ) {
			$min_html = wc_price( $this->bgn_eur_convert( $min, $c['rate'] ), array( 'currency' => $c['currency'] ) );
			if ( abs( (float) $min - (float) $max ) < 0.001 ) {
				$parts[] = $min_html;
			} else {
				$max_html = wc_price( $this->bgn_eur_convert( $max, $c['rate'] ), array( 'currency' => $c['currency'] ) );
				$parts[]  = $min_html . ' &ndash; ' . $max_html;
			}
		}

		return $this->bgn_eur_wrap( $primary_html, implode( ' / ', $parts ) );
	}

	/**
	 * Simple / grouped product price HTML.
	 *
	 * @param string     $price_html Original price HTML.
	 * @param WC_Product $product    Product object.
	 * @return string
	 */
	public function bgn_eur_price_html( $price_html, $product ) {
		if ( ! $this->bgn_eur_should_display() ) {
			return $price_html;
		}
		if ( ! get_option( 'flexmior_bgn_eur_show_single', 1 ) ) {
			return $price_html;
		}
		// Variable products are handled by bgn_eur_variable_price_html.
		if ( $product instanceof WC_Product && $product->is_type( 'variable' ) ) {
			return $price_html;
		}
		if ( empty( $price_html ) ) {
			return $price_html;
		}

		$price = $product instanceof WC_Product ? (float) $product->get_price() : 0;
		if ( $price <= 0 ) {
			return $price_html;
		}

		return $this->bgn_eur_build_html( $price_html, $price );
	}

	/**
	 * Variable product price range HTML.
	 *
	 * @param string     $price_html Original price HTML.
	 * @param WC_Product $product    Variable product object.
	 * @return string
	 */
	public function bgn_eur_variable_price_html( $price_html, $product ) {
		if ( ! $this->bgn_eur_should_display() ) {
			return $price_html;
		}
		if ( ! get_option( 'flexmior_bgn_eur_show_single', 1 ) ) {
			return $price_html;
		}
		if ( empty( $price_html ) || ! ( $product instanceof WC_Product ) ) {
			return $price_html;
		}

		$min_price = (float) $product->get_variation_price( 'min', true );
		if ( $min_price <= 0 ) {
			return $price_html;
		}
		$max_price = (float) $product->get_variation_price( 'max', true );

		return $this->bgn_eur_build_range_html( $price_html, $min_price, $max_price );
	}

	/**
	 * Cart item unit price.
	 *
	 * @param string $price_html    Price HTML.
	 * @param array  $cart_item     Cart item data.
	 * @param string $cart_item_key Cart item key.
	 * @return string
	 */
	public function bgn_eur_cart_item_price( $price_html, $cart_item, $cart_item_key ) {
		if ( ! $this->bgn_eur_should_display() ) {
			return $price_html;
		}
		if ( ! get_option( 'flexmior_bgn_eur_show_cart_item', 1 ) ) {
			return $price_html;
		}
		if ( empty( $price_html ) || ! isset( $cart_item['data'] ) ) {
			return $price_html;
		}

		$price = (float) $cart_item['data']->get_price();
		if ( $price <= 0 ) {
			return $price_html;
		}

		return $this->bgn_eur_build_html( $price_html, $price );
	}

	/**
	 * Cart item line subtotal (price × qty).
	 *
	 * @param string $subtotal_html Subtotal HTML.
	 * @param array  $cart_item     Cart item data.
	 * @param string $cart_item_key Cart item key.
	 * @return string
	 */
	public function bgn_eur_cart_item_subtotal( $subtotal_html, $cart_item, $cart_item_key ) {
		if ( ! $this->bgn_eur_should_display() ) {
			return $subtotal_html;
		}
		if ( ! get_option( 'flexmior_bgn_eur_show_cart_item', 1 ) ) {
			return $subtotal_html;
		}
		if ( empty( $subtotal_html ) || ! isset( $cart_item['data'] ) ) {
			return $subtotal_html;
		}

		$qty      = isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 1;
		$price    = (float) $cart_item['data']->get_price();
		$subtotal = $price * $qty;
		if ( $subtotal <= 0 ) {
			return $subtotal_html;
		}

		return $this->bgn_eur_build_html( $subtotal_html, $subtotal );
	}

	/**
	 * Cart / checkout order total.
	 *
	 * @param string $total_html Total HTML.
	 * @return string
	 */
	public function bgn_eur_cart_total( $total_html ) {
		if ( ! $this->bgn_eur_should_display() ) {
			return $total_html;
		}
		if ( ! get_option( 'flexmior_bgn_eur_show_cart_total', 1 ) ) {
			return $total_html;
		}
		if ( empty( $total_html ) ) {
			return $total_html;
		}

		$cart  = function_exists( 'WC' ) ? WC()->cart : null;
		$total = $cart ? (float) $cart->get_total( 'edit' ) : 0;
		if ( $total <= 0 ) {
			return $total_html;
		}

		return $this->bgn_eur_build_html( $total_html, $total );
	}

	/**
	 * Order line item subtotal (order confirmation, My Account, emails).
	 *
	 * @param string         $subtotal_html Subtotal HTML.
	 * @param WC_Order_Item  $item          Order item.
	 * @param WC_Order       $order         Order object.
	 * @return string
	 */
	public function bgn_eur_order_line_subtotal( $subtotal_html, $item, $order ) {
		if ( ! $this->bgn_eur_should_display() ) {
			return $subtotal_html;
		}
		if ( ! get_option( 'flexmior_bgn_eur_show_order', 1 ) ) {
			return $subtotal_html;
		}
		if ( empty( $subtotal_html ) || ! ( $order instanceof WC_Order ) ) {
			return $subtotal_html;
		}

		// Include tax in display to match what the customer sees.
		$subtotal = (float) $order->get_line_subtotal( $item, false, true );
		if ( $subtotal <= 0 ) {
			return $subtotal_html;
		}

		return $this->bgn_eur_build_html( $subtotal_html, $subtotal );
	}

	/**
	 * Order totals table – appends the secondary currency to the grand-total row.
	 *
	 * @param array    $total_rows Associative array of total rows.
	 * @param WC_Order $order      Order object.
	 * @param string   $tax_display Tax display mode.
	 * @return array
	 */
	public function bgn_eur_order_item_totals( $total_rows, $order, $tax_display ) {
		if ( ! $this->bgn_eur_should_display() ) {
			return $total_rows;
		}
		if ( ! get_option( 'flexmior_bgn_eur_show_order', 1 ) ) {
			return $total_rows;
		}
		if ( ! isset( $total_rows['order_total'] ) || ! ( $order instanceof WC_Order ) ) {
			return $total_rows;
		}

		$order_total = (float) $order->get_total();
		if ( $order_total > 0 ) {
			$total_rows['order_total']['value'] = $this->bgn_eur_build_html(
				$total_rows['order_total']['value'],
				$order_total
			);
		}

		return $total_rows;
	}

	/**
	 * Mini-cart (cart widget) item quantity + price line.
	 *
	 * @param string $price_html    Price HTML (includes qty × price).
	 * @param array  $cart_item     Cart item data.
	 * @param string $cart_item_key Cart item key.
	 * @return string
	 */
	public function bgn_eur_mini_cart_item( $price_html, $cart_item, $cart_item_key ) {
		if ( ! $this->bgn_eur_should_display() ) {
			return $price_html;
		}
		if ( ! get_option( 'flexmior_bgn_eur_show_mini_cart', 1 ) ) {
			return $price_html;
		}
		if ( empty( $price_html ) || ! isset( $cart_item['data'] ) ) {
			return $price_html;
		}

		$qty      = isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 1;
		$price    = (float) $cart_item['data']->get_price();
		$subtotal = $price * $qty;
		if ( $subtotal <= 0 ) {
			return $price_html;
		}

		return $this->bgn_eur_build_html( $price_html, $subtotal );
	}
}
