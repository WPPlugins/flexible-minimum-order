<?php
/**
 * Direct Checkout Links (Product Links).
 *
 * Builds "add to cart and go to checkout" links for a product, adds a Copy
 * Checkout Link row action on the products list, and serves the variation
 * picker used for variable products.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product Links feature module.
 */
class Flexmior_Feature_Product_Links extends Flexmior_Feature {

	/**
	 * Feature id.
	 *
	 * @return string
	 */
	public function id() {
		return 'product_links';
	}

	/**
	 * Register the front redirect and the admin helpers.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'template_redirect', array( $this, 'handle_direct_checkout_link' ) );

		if ( is_admin() ) {
			add_filter( 'post_row_actions', array( $this, 'add_product_copy_link_action' ), 10, 2 );
			add_filter( 'page_row_actions', array( $this, 'add_product_copy_link_action' ), 10, 2 );
			add_action( 'wp_ajax_flexmior_get_variations', array( $this, 'ajax_get_variations' ) );
			add_action( 'admin_footer', array( $this, 'add_variation_modal' ) );
		}
	}

	/**
	 * Обработва директни checkout линкове
	 *
	 * Note: Nonce verification is not required here as these are public shareable links.
	 * All inputs are properly sanitized and validated.
	 *
     * @phpcs:disable WordPress.Security.NonceVerification.Recommended
	 * Public shareable links do not require nonce verification.
	 */
	public function handle_direct_checkout_link() {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
		// Проверяваме дали функционалността е активирана.
		$product_links_enabled = get_option( 'flexmior_product_links_enabled', 1 );
		if ( ! $product_links_enabled ) {
			return;
		}

		// Проверяваме дали има параметри за директна checkout.
		// Public shareable links, nonce not required.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public shareable links
		if ( ! isset( $_GET['flexmior_add_to_cart'] ) || ! isset( $_GET['flexmior_redirect'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		// Проверяваме дали WooCommerce е активен.
		if ( ! function_exists( 'WC' ) || ! WC() ) {
			return;
		}

		// Public shareable links, nonce not required.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public shareable links
		$product_id = isset( $_GET['flexmior_add_to_cart'] ) ? intval( wp_unslash( $_GET['flexmior_add_to_cart'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Public shareable links
		$redirect_type = isset( $_GET['flexmior_redirect'] ) ? sanitize_text_field( wp_unslash( $_GET['flexmior_redirect'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Валидираме продукта.
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_purchasable() ) {
			return;
		}

		// Добавяме продукта в кошницата.
		// Public shareable links, nonce not required.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public shareable links
		$quantity = isset( $_GET['quantity'] ) ? intval( wp_unslash( $_GET['quantity'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$quantity = max( 1, $quantity );

		$added = false;

		// Проверяваме дали продуктът е вариация.
		if ( $product->is_type( 'variable' ) ) {
			// За вариации трябва да имаме variation_id.
			// Public shareable links, nonce not required.
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public shareable links
			if ( isset( $_GET['variation_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public shareable links
				$variation_id = intval( wp_unslash( $_GET['variation_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$variation    = wc_get_product( $variation_id );
				if ( $variation && $variation->is_purchasable() ) {
					$added = (bool) WC()->cart->add_to_cart( $variation_id, $quantity );
				}
			}
		} else {
			// Обикновен продукт.
			$added = (bool) WC()->cart->add_to_cart( $product_id, $quantity );
		}

		// A shared link for a variable product with no (or a sold-out) variation used to
		// redirect to an empty checkout with no explanation. Send the customer to the
		// product instead, with a notice.
		if ( ! $added ) {
			if ( function_exists( 'wc_add_notice' ) ) {
				wc_add_notice(
					__( 'That link could not add the product to your cart — please choose the options you want below.', 'flexible-minimum-order' ),
					'notice'
				);
			}
			wp_safe_redirect( get_permalink( $product_id ) );
			exit;
		}

		// Пренасочваме към checkout.
		if ( 'checkout' === $redirect_type ) {
			$checkout_url = wc_get_checkout_url();
			wp_safe_redirect( $checkout_url );
			exit;
		}
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Добавя "Copy Checkout Link" към реда на продукта в списъка с продукти.
	 *
	 * @param array   $actions Съществуващите row actions.
	 * @param WP_Post $post    Обектът на продукта.
	 * @return array
	 */
	public function add_product_copy_link_action( $actions, $post ) {
		// Проверяваме дали функционалността е активирана.
		$product_links_enabled = get_option( 'flexmior_product_links_enabled', 1 );
		if ( ! $product_links_enabled ) {
			return $actions;
		}

		// Проверяваме дали е WooCommerce продукт.
		if ( 'product' !== $post->post_type ) {
			return $actions;
		}

		// Проверяваме дали продуктът е публикуван.
		if ( 'publish' !== $post->post_status ) {
			return $actions;
		}

		// Проверяваме дали продуктът е variable.
		$product     = wc_get_product( $post->ID );
		$is_variable = $product && $product->is_type( 'variable' );

		// За variable продукти линкът се генерира чак след избор на вариация.
		$checkout_link = $is_variable ? '' : $this->generate_direct_checkout_link( $post->ID );

		// Добавяме action link с икона.
		$class     = $is_variable ? 'flexmior-copy-checkout-link flexmior-variable-product' : 'flexmior-copy-checkout-link';
		$data_attr = $is_variable ? 'data-is-variable="1"' : 'data-link="' . esc_attr( $checkout_link ) . '"';

		$actions['flexmior_copy_link'] = sprintf(
			'<a href="%s" class="%s" %s data-product-id="%d" title="%s" onclick="return false;">%s %s</a>',
			esc_url( '#' ),
			esc_attr( $class ),
			$data_attr,
			esc_attr( $post->ID ),
            // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
			esc_attr__( 'Copy direct checkout link', 'flexible-minimum-order' ),
			'<span class="dashicons dashicons-admin-links" style="font-size: 16px; vertical-align: middle; margin-right: 2px;"></span>',
            // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
			esc_html__( 'Copy Checkout Link', 'flexible-minimum-order' )
		);

		return $actions;
	}

	/**
	 * Генерира директен checkout линк за продукт.
	 *
	 * @param int $product_id   ID на продукта.
	 * @param int $variation_id ID на вариацията, или 0 за прост продукт.
	 * @return string
	 */
	public function generate_direct_checkout_link( $product_id, $variation_id = 0 ) {
		$base_url = home_url( '/' );
		$args     = array(
			'flexmior_add_to_cart' => $product_id,
			'flexmior_redirect'    => 'checkout',
		);

		// Ако има вариация, добавяме я.
		if ( $variation_id > 0 ) {
			$args['variation_id'] = $variation_id;
		}

		$link = add_query_arg( $args, $base_url );

		return $link;
	}

	/**
	 * AJAX метод за зареждане на вариации
	 */
	public function ajax_get_variations() {
		check_ajax_referer( 'flexmior-ajax-nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
            // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'flexible-minimum-order' ) ) );
		}

		$product_id = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : 0;

		if ( ! $product_id ) {
            // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
			wp_send_json_error( array( 'message' => __( 'Invalid product ID', 'flexible-minimum-order' ) ) );
		}

		$product = wc_get_product( $product_id );

		if ( ! $product || ! $product->is_type( 'variable' ) ) {
            // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
			wp_send_json_error( array( 'message' => __( 'Product is not variable', 'flexible-minimum-order' ) ) );
		}

		$variations    = array();
		$variation_ids = $product->get_children();

		foreach ( $variation_ids as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( $variation && $variation->is_purchasable() ) {
				$variation_name       = $variation->get_name();
				$variation_price      = $variation->get_price();
				$variation_attributes = wc_get_formatted_variation( $variation, true );

				$variations[] = array(
					'id'         => $variation_id,
					'name'       => $variation_name,
					'price'      => $variation_price,
					'price_html' => wc_price( $variation_price ),
					'attributes' => $variation_attributes,
				);
			}
		}

		wp_send_json_success(
			array(
				'product_name' => $product->get_name(),
				'variations'   => $variations,
			)
		);
	}

	/**
	 * Добавя модално прозорец за избор на вариация
	 */
	public function add_variation_modal() {
		$screen = get_current_screen();
		// The modal is only ever opened from the "Copy Checkout Link" row action on the
		// products list, so there is no reason to print its markup on every admin page.
		if ( ! $screen || ! is_admin() || 'edit-product' !== $screen->id ) {
			return;
		}
		?>
		<div id="flexmior-variation-modal" class="flexmior-modal" style="display: none;">
			<div class="flexmior-modal-overlay"></div>
			<div class="flexmior-modal-content">
				<div class="flexmior-modal-header">
					<h2 class="flexmior-modal-title">
					<?php
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
					esc_html_e( 'Select Variation', 'flexible-minimum-order' );
					?>
					</h2>
					<button class="flexmior-modal-close" aria-label="
					<?php
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
					esc_attr_e( 'Close', 'flexible-minimum-order' );
					?>
					">
						<span class="dashicons dashicons-no-alt"></span>
					</button>
				</div>
				<div class="flexmior-modal-body">
					<p class="flexmior-modal-product-name"></p>
					<div class="flexmior-modal-field">
						<label for="flexmior-modal-variation-select">
						<?php
                        // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
						esc_html_e( 'Choose a variation:', 'flexible-minimum-order' );
						?>
						</label>
						<select id="flexmior-modal-variation-select" class="flexmior-modal-select">
							<option value="">
							<?php
                            // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
							esc_html_e( '-- Select a variation --', 'flexible-minimum-order' );
							?>
							</option>
						</select>
					</div>
				</div>
				<div class="flexmior-modal-footer">
					<button class="flexmior-modal-btn flexmior-modal-btn-cancel">
					<?php
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
					esc_html_e( 'Cancel', 'flexible-minimum-order' );
					?>
					</button>
					<button class="flexmior-modal-btn flexmior-modal-btn-copy" disabled>
					<?php
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
					esc_html_e( 'Copy Link', 'flexible-minimum-order' );
					?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}
}
