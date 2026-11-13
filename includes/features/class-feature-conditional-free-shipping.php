<?php
/**
 * Conditional Free Shipping feature.
 *
 * Sets selected shipping methods to free (cost 0) when the cart contains a
 * configured set of products (ANY / ALL matching), and optionally replaces the
 * "Not calculated" shipping label. Extracted verbatim from FLEXMIOR_Plugin.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Conditional Free Shipping feature module.
 */
class Flexmior_Feature_Conditional_Free_Shipping extends Flexmior_Feature {

	/**
	 * Wordings that mean "shipping is not calculated yet".
	 *
	 * Kept only as a fast path — the replacement does not depend on them, because a
	 * hard-coded English/Bulgarian list never matched on a German, Spanish or French
	 * store and the configured text silently did nothing there.
	 *
	 * @return array
	 */
	private function uncalculated_labels() {
		$labels = array(
			'Not calculated',
			'Not yet calculated',
			'Не е калкулирано',
			'Не е изчислено',
		);

		/**
		 * Filter the list of "not calculated yet" labels the replacement looks for.
		 *
		 * @param array $labels Label strings.
		 */
		return array_values( array_unique( array_filter( (array) apply_filters( 'flexmior_uncalculated_shipping_labels', $labels ) ) ) );
	}

	/**
	 * Feature id → option flexmior_feature_conditional_free_shipping_enabled.
	 *
	 * @return string
	 */
	public function id() {
		return 'conditional_free_shipping';
	}

	/**
	 * Register shipping-rate filter + checkout label script.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_filter( 'woocommerce_package_rates', array( $this, 'apply_conditional_free_shipping' ), 999, 2 );
		add_action( 'wp_footer', array( $this, 'render_custom_uncalculated_shipping_text_script' ), 20 );
	}

	/**
	 * Checks whether cart satisfies configured product condition.
	 *
	 * @param int[]  $required_product_ids Selected product IDs.
	 * @param string $mode                 any|all
	 * @return bool
	 */
	private function cart_matches_conditional_free_shipping_products( $required_product_ids, $mode ) {
		if ( empty( $required_product_ids ) || ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
			return false;
		}

		$required_map = array_fill_keys( array_map( 'absint', $required_product_ids ), false );
		foreach ( WC()->cart->get_cart() as $item ) {
			$pid = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
			$vid = isset( $item['variation_id'] ) ? absint( $item['variation_id'] ) : 0;
			if ( $pid && isset( $required_map[ $pid ] ) ) {
				$required_map[ $pid ] = true;
			}
			if ( $vid && isset( $required_map[ $vid ] ) ) {
				$required_map[ $vid ] = true;
			}
		}

		if ( 'all' === $mode ) {
			return ! in_array( false, $required_map, true );
		}
		return in_array( true, $required_map, true );
	}

	/**
	 * Sets selected shipping methods to free when cart contains configured products.
	 *
	 * @param array $rates   Shipping rates.
	 * @param array $package Current package.
	 * @return array
	 */
	public function apply_conditional_free_shipping( $rates, $package ) {
		if ( ! get_option( 'flexmior_feature_conditional_free_shipping_enabled', 0 ) ) {
			return $rates;
		}

		$selected_products = get_option( 'flexmior_cfs_product_ids', array() );
		$selected_methods  = get_option( 'flexmior_cfs_method_ids', array() );
		$mode              = get_option( 'flexmior_cfs_mode', 'any' );

		if ( ! is_array( $selected_products ) || ! is_array( $selected_methods ) || empty( $selected_products ) || empty( $selected_methods ) ) {
			return $rates;
		}

		$mode = in_array( $mode, array( 'any', 'all' ), true ) ? $mode : 'any';
		if ( ! $this->cart_matches_conditional_free_shipping_products( $selected_products, $mode ) ) {
			return $rates;
		}

		$method_tokens = array();
		foreach ( $selected_methods as $token ) {
			$token = sanitize_text_field( $token );
			if ( '' !== $token ) {
				$method_tokens[ $token ] = true;
			}
		}
		if ( empty( $method_tokens ) ) {
			return $rates;
		}

		foreach ( $rates as $rate_id => $rate ) {
			if ( ! $rate || ! is_object( $rate ) ) {
				continue;
			}

			$method_id = isset( $rate->method_id ) ? (string) $rate->method_id : '';
			$rate_key  = (string) $rate_id;
			$match     = isset( $method_tokens[ $rate_key ] ) || ( $method_id && isset( $method_tokens[ $method_id ] ) );
			if ( ! $match ) {
				continue;
			}

			if ( method_exists( $rate, 'set_cost' ) ) {
				$rate->set_cost( 0 );
			} else {
				$rate->cost = 0;
			}

			if ( isset( $rate->taxes ) && is_array( $rate->taxes ) ) {
				$taxes = array();
				foreach ( $rate->taxes as $tax_key => $value ) {
					$taxes[ $tax_key ] = 0;
				}
				if ( method_exists( $rate, 'set_taxes' ) ) {
					$rate->set_taxes( $taxes );
				} else {
					$rate->taxes = $taxes;
				}
			}
		}

		return $rates;
	}

	/**
	 * Replaces default "Not calculated" shipping text at checkout/cart.
	 * Some courier plugins render this text in dynamic fragments, so we
	 * apply the replacement repeatedly after WooCommerce updates.
	 *
	 * @return void
	 */
	public function render_custom_uncalculated_shipping_text_script() {
		if ( ! function_exists( 'is_checkout' ) || ! function_exists( 'is_cart' ) ) {
			return;
		}
		if ( ! is_checkout() && ! is_cart() ) {
			return;
		}

		$custom_text = get_option( 'flexmior_cfs_not_calculated_text', '' );
		$custom_text = is_string( $custom_text ) ? trim( $custom_text ) : '';
		if ( '' === $custom_text ) {
			return;
		}
		?>
		<script>
		jQuery(function($) {
			var replacement = <?php echo wp_json_encode( $custom_text ); ?>;
			var needles = <?php echo wp_json_encode( $this->uncalculated_labels() ); ?>;

			function normalize(str) {
				return String(str || '').replace(/\s+/g, ' ').trim().toLowerCase();
			}
			function shouldReplace(text) {
				var n = normalize(text);
				if (!n) {
					return false;
				}
				for (var i = 0; i < needles.length; i++) {
					if (n === normalize(needles[i])) {
						return true;
					}
				}
				// Language-independent fallback: a real shipping rate always shows a
				// number. A cell with words but no digits is a "not calculated yet"
				// message in whatever language the store runs in.
				return !/[0-9]/.test(n);
			}
			function replaceTexts() {
				$('.shop_table .shipping td, .woocommerce-checkout-review-order-table .shipping td, .cart_totals .shipping td').each(function() {
					var $td = $(this);
					var directText = $td.contents().filter(function() {
						return this.nodeType === 3 && normalize(this.nodeValue) !== '';
					});
					if (directText.length && shouldReplace(directText.text())) {
						directText.each(function() { this.nodeValue = replacement; });
					}

					$td.find('small, span, p, div').each(function() {
						var $el = $(this);
						if ($el.children().length) {
							return;
						}
						var t = $el.text();
						if (shouldReplace(t)) {
							$el.text(replacement);
						}
					});
				});
			}

			replaceTexts();
			$(document.body).on('updated_checkout updated_cart_totals wc_fragments_refreshed', replaceTexts);
			setTimeout(replaceTexts, 800);
		});
		</script>
		<?php
	}
}
