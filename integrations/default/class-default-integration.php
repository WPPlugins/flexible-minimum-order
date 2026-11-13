<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; } // Exit if accessed directly

/**
 * Default теми интеграция
 */
class Flexmior_Default_Integration {

	private $plugin;

	public function __construct( $plugin ) {
		$this->plugin = $plugin;
		$this->init_hooks();
	}

	private function init_hooks() {
		// Default теми специфични hook-ове.
		add_action( 'woocommerce_before_checkout_form', array( $this, 'add_checkout_warning' ) );
		add_action( 'woocommerce_checkout_before_customer_details', array( $this, 'add_checkout_warning' ) );
		add_action( 'woocommerce_checkout_before_order_review', array( $this, 'add_checkout_warning' ) );
		add_action( 'wp_footer', array( $this, 'add_checkout_warning_footer' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
	}

	/**
	 * Зарежда Default специфични стилове
	 */
	public function enqueue_styles() {
		if ( is_checkout() && $this->is_default_theme() ) {
			wp_enqueue_style(
				'flexmior-default-styles',
				FLEXMIOR_PLUGIN_URL . 'integrations/default/default-styles.css',
				array(),
				FLEXMIOR_VERSION
			);
		}
	}

	/**
	 * Добавя предупреждение в default checkout
	 */
	public function add_checkout_warning() {
		// Проверяваме дали е WooCommerce Blocks - ако е, не показваме тук.
		$is_blocks = has_block( 'woocommerce/checkout' ) ||
					has_block( 'woocommerce/cart' ) ||
					( function_exists( 'is_wc_blocks_checkout' ) && is_wc_blocks_checkout() ) ||
					( function_exists( 'is_wc_blocks_cart' ) && is_wc_blocks_cart() );

		if ( $is_blocks || ! $this->is_default_theme() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() || ! $this->plugin->should_display_in_checkout() || Flexmior_Integration_Manager::has_warning_displayed() ) {
			return;
		}

		$minimum    = $this->plugin->get_minimum_amount();
		$cart_total = $this->plugin->get_cart_total();

		if ( $minimum > 0 && $cart_total < $minimum ) {
			$remaining = $minimum - $cart_total;
			$message   = $this->plugin->process_message_shortcodes(
				$this->plugin->get_custom_message_text(),
				$minimum,
				$cart_total,
				$remaining
			);

			$styles        = $this->plugin->get_custom_styles();
			$inline_styles = $styles ? esc_attr( $styles ) . ' display: block !important; position: relative !important; z-index: 9999 !important;' : 'display: block !important; position: relative !important; z-index: 9999 !important;';

			// Разрешаваме inline стилове за цветовете на плейсхолдърите и всички тагове от wc_price()
			// Използваме wp_kses_post() като база и добавяме допълнителни разрешения.
			$allowed_html = wp_kses_allowed_html( 'post' );
			// Добавяме разрешение за style атрибута в span таговете.
			if ( ! isset( $allowed_html['span'] ) ) {
				$allowed_html['span'] = array();
			}
			$allowed_html['span']['style'] = array();
			$allowed_html['span']['class'] = array();
			$allowed_html['bdi']           = array();
			$message_safe                  = wp_kses( $message, $allowed_html );
			echo '<div class="woocommerce-error flexible-minimum-order-checkout-warning flexmior-default-warning" style="' . esc_attr( $inline_styles ) . '">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped with wp_kses()
			echo $message_safe;
			echo '</div>';

			Flexmior_Integration_Manager::mark_warning_displayed();
		}
	}

	/**
	 * Добавя предупреждение в footer за default теми
	 */
	public function add_checkout_warning_footer() {
		// Проверяваме дали е WooCommerce Blocks - ако е, не показваме тук.
		$is_blocks = has_block( 'woocommerce/checkout' ) ||
					has_block( 'woocommerce/cart' ) ||
					( function_exists( 'is_wc_blocks_checkout' ) && is_wc_blocks_checkout() ) ||
					( function_exists( 'is_wc_blocks_cart' ) && is_wc_blocks_cart() );

		if ( ! is_checkout() || $is_blocks || ! $this->is_default_theme() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() || ! $this->plugin->should_display_in_checkout() || Flexmior_Integration_Manager::has_warning_displayed() ) {
			return;
		}

		$minimum    = $this->plugin->get_minimum_amount();
		$cart_total = $this->plugin->get_cart_total();

		if ( $minimum > 0 && $cart_total < $minimum ) {
			$remaining = $minimum - $cart_total;
			$message   = $this->plugin->process_message_shortcodes(
				$this->plugin->get_custom_message_text(),
				$minimum,
				$cart_total,
				$remaining
			);

			$styles        = $this->plugin->get_custom_styles();
			$inline_styles = $styles ? esc_attr( $styles ) . ' display: block !important; position: fixed !important; top: 20px !important; left: 50% !important; transform: translateX(-50%) !important; z-index: 99999 !important; max-width: 90% !important; box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;' : 'display: block !important; position: fixed !important; top: 20px !important; left: 50% !important; transform: translateX(-50%) !important; z-index: 99999 !important; max-width: 90% !important; box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;';

			// Разрешаваме inline стилове за цветовете на плейсхолдърите и всички тагове от wc_price()
			// Използваме wp_kses_post() като база и добавяме допълнителни разрешения.
			$allowed_html = wp_kses_allowed_html( 'post' );
			// Добавяме разрешение за style атрибута в span таговете.
			if ( ! isset( $allowed_html['span'] ) ) {
				$allowed_html['span'] = array();
			}
			$allowed_html['span']['style'] = array();
			$allowed_html['span']['class'] = array();
			$allowed_html['bdi']           = array();
			$message_safe                  = wp_kses( $message, $allowed_html );
			echo '<div class="woocommerce-error flexible-minimum-order-checkout-warning flexmior-default-warning" style="' . esc_attr( $inline_styles ) . '">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped with wp_kses()
			echo $message_safe;
			echo '</div>';

			Flexmior_Integration_Manager::mark_warning_displayed();
		}
	}

	/**
	 * Проверява дали е default тема
	 */
	private function is_default_theme() {
		// This is the fallback integration: it must cover every theme that does NOT
		// have a dedicated integration. Listing only the bundled themes meant Astra,
		// OceanWP, Flatsome, Kadence and the rest — the themes with no integration of
		// their own — got no checkout warning at all.
		$current_theme = get_template();

		// Mirror the detection the dedicated integrations use, so a child theme or a
		// renamed parent cannot end up rendering the warning twice.
		$is_divi = function_exists( 'et_divi_fonts_url' )
			|| ( defined( 'ET_DIVI_VERSION' ) && ET_DIVI_VERSION )
			|| 0 === strcasecmp( $current_theme, 'Divi' );

		$is_woodmart = defined( 'WOODMART_THEME_DIR' )
			|| function_exists( 'woodmart_get_opt' )
			|| 0 === strcasecmp( $current_theme, 'woodmart' );

		return ! $is_divi && ! $is_woodmart;
	}
}
