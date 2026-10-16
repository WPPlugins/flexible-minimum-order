<?php
/**
 * Flexible Minimum Order Plugin
 *
 * Note: The "Text Domain" header is set to 'flexible-minimum-order' which is correct.
 * Some linters may warn about mismatch with directory name 'trunk', but this is expected
 * as 'trunk' is just the SVN directory structure name, not the actual plugin slug.
 * The text domain 'flexible-minimum-order' matches the plugin's actual slug and is correct.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; } // Exit if accessed directly

/**
 * Plugin Name: ShopBoost – WooCommerce Toolkit
 * Plugin URI: https://wpsupporting.com/plugins/flexible-minimum-order/
 * Description: Powerful WooCommerce toolkit with minimum order amounts, category-based rules, auto-add products, and direct checkout links. Increase your average order value with modern admin interface and full HPOS compatibility.
 * Version: 1.8.7
 * Author: wpsupporting
 * Author URI: https://wpsupporting.com
 * Text Domain: flexible-minimum-order
 * Domain Path: /languages
 * Requires at least: 6.1
 * Tested up to: 7.1
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.5
 * Requires Plugins: woocommerce
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Flexible_Minimum_Order
 *
 * @phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
 * @phpcs:disable WordPress.WP.I18n.TextDomainMismatch
 * Text Domain 'flexible-minimum-order' is correct. Linter expects 'trunk' (directory name) which is incorrect.
 */

// Декларираме съвместимост с HPOS.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

// Check if WooCommerce is active.
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
if ( ! in_array( 'woocommerce/woocommerce.php', (array) apply_filters( 'active_plugins', get_option( 'active_plugins', array() ) ), true ) ) {
	return;
}

// Проверка за двойно зареждане - предотвратява фатални грешки ако плъгинът е инсталиран на няколко места.
if ( defined( 'FLEXIBLE_MINIMUM_ORDER_LOADED' ) ) {
	// Плъгинът вече е зареден от друга директория.
	return; // Тихо спираме изпълнението на плъгина
}
define( 'FLEXIBLE_MINIMUM_ORDER_LOADED', true );

// Дефинираме константи.
// Важно: тази версия се използва за cache-busting на CSS/JS (admin.js/admin.css)
define( 'FLEXMIOR_VERSION', '1.8.7' );
define( 'FLEXMIOR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLEXMIOR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );


/**
 * Главна клас на плъгина
 */
class FLEXMIOR_Plugin {

	/**
	 * Единствена инстанция на класа
	 */
	private static $instance = null;

	/**
	 * Мениджър за интеграции
	 */
	private $integration_manager;

	/**
	 * Връща единствената инстанция на класа
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Конструктор
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	/**
	 * Инициализиране на плъгина
	 */
	public function init() {

		// Проверяваме дали WooCommerce е активен.
		if ( ! $this->is_woocommerce_active() ) {
			return;
		}

		// Зареждаме файловете.
		$this->load_files();

		// Инициализираме интеграциите.
		$this->init_integrations();

		// Инициализираме хуковете.
		$this->init_hooks();
	}


	/**
	 * Проверява дали WooCommerce е активен
	 */
	public function is_woocommerce_active() {
		return is_plugin_active( 'woocommerce/woocommerce.php' );
	}

	/**
	 * Проверява дали cart е достъпен и не е празен
	 */
	public function is_cart_valid() {
		return function_exists( 'WC' ) && WC() && WC()->cart && ! WC()->cart->is_empty();
	}

	/**
	 * Връща сумата само от продуктите в количката (без доставка, данъци и такси).
	 * Минималната поръчка се проверява само по тази сума.
	 */
	public function get_cart_total() {
		if ( ! $this->is_cart_valid() ) {
			return 0;
		}

		$cart_total = floatval( WC()->cart->get_cart_contents_total() );
		return max( 0, min( 999999, $cart_total ) );
	}


	/**
	 * Load plugin files.
	 */
	private function load_files() {
		// Base classes.
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/abstract-class-flexmior-ajax-handler.php';

		// Service classes.
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/class-flexmior-url-transliterator.php';

		// Feature AJAX handlers (each owns its own AJAX endpoints).
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-redirects.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-checkout-fields.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-url-transliteration.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-product-generator.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-bulk-edit.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/class-flexmior-quick-order.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-quick-order.php';

		// Main settings screen (page HTML renderers and remaining settings logic).
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/class-settings-page.php';

		// Feature modules — each owns its own front-end hooks and registers them
		// only when enabled (see register_features()). Base class first.
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/abstract-class-flexmior-feature.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-bgn-eur.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-conditional-free-shipping.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-redirect.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-checkout-fields.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-price-variation.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-size-chart.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-auto-add-product.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-bogo.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-price-tracking.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-advent-calendar.php';

		// Email marketing providers + the capture feature that uses them.
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/email/abstract-class-flexmior-email-provider.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/email/class-flexmior-email-mailchimp.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/email/class-flexmior-email-brevo.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/email/class-flexmior-email-mailerlite.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/email/class-flexmior-email-klaviyo.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-email-capture.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-withdrawal.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-product-photo.php';

		// Health & Load Guard (performance monitor + overload protection).
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-store.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-advisor.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-killswitch.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-guard.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-recorder.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-perf-monitor.php';

		// Theme integrations.
		require_once FLEXMIOR_PLUGIN_DIR . 'integrations/class-integration-manager.php';

		// Bootstrap services + extracted AJAX handlers.
		$transliterator = Flexmior_Url_Transliterator::instance();
		$transliterator->register();

		( new Flexmior_Ajax_Redirects() )->register();
		( new Flexmior_Ajax_Checkout_Fields() )->register();
		( new Flexmior_Ajax_Url_Transliteration( $transliterator ) )->register();
		( new Flexmior_Ajax_Product_Generator() )->register();
		( new Flexmior_Ajax_Bulk_Edit() )->register();
		( new Flexmior_Ajax_Quick_Order() )->register();

		// Quick Order front-end (auto-render, shortcode) — only if feature is on.
		if ( get_option( 'flexmior_feature_quick_order_enabled', 0 ) ) {
			( new Flexmior_Quick_Order() )->register();
		}
	}

	/**
	 * Инициализиране на интеграциите
	 */
	private function init_integrations() {
		$this->integration_manager = new Flexmior_Integration_Manager( $this );
	}

	/**
	 * Инициализиране на хуковете.
	 *
	 * Hooks are grouped by feature and only registered when the corresponding option
	 * is enabled. A disabled feature is truly inert — its callbacks are never added
	 * to the WordPress hook graph, so there is zero per-request overhead.
	 */
	private function init_hooks() {
		// Always-on: admin settings screen, assets, settings link, shortcodes.
		if ( is_admin() ) {
			new FLEXMIOR_Settings_Page();
		}
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_scripts' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend_scripts' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_settings_link' ) );
		add_shortcode( 'flexmior_minimum_order_notice', array( $this, 'shortcode_minimum_order_notice' ) );
		// The [flexmior_size_chart] shortcode is registered by Flexmior_Feature_Size_Chart::register_always().

		// Minimum Order Amount — blocks checkout / shows cart notice / styles notices.
		// Both the master feature toggle AND the inner "Enable" checkbox must be on.
		if ( get_option( 'flexmior_feature_minimum_order_enabled', 0 ) && get_option( 'flexmior_min_order_enabled', 0 ) ) {
			add_action( 'woocommerce_after_checkout_validation', array( $this, 'check_minimum_amount_checkout' ), 10, 2 );
			add_action( 'woocommerce_checkout_process', array( $this, 'classic_checkout_validation' ) );
			add_filter( 'woocommerce_store_api_checkout_errors', array( $this, 'blocks_checkout_validation' ), 10, 2 );
			add_action( 'woocommerce_before_cart_table', array( $this, 'display_cart_notice' ) );
			add_filter( 'woocommerce_order_button_text', array( $this, 'modify_checkout_button' ) );
			// Color variables injected via wp_add_inline_style (priority 20, after frontend_scripts).
			add_action( 'wp_enqueue_scripts', array( $this, 'inject_color_css_variables' ), 20 );
			// Add body class to re-enable the WooCommerce ::before icon when the option is on.
			if ( get_option( 'flexmior_show_notice_icon', 0 ) ) {
				add_filter( 'body_class', array( $this, 'add_notice_icon_body_class' ) );
			}
		}

		// Redirects, Checkout Field Editor, Price Variation, Size Chart, Auto-Add Product,
		// Conditional Free Shipping and BGN↔EUR are now self-contained feature modules
		// (see includes/features/). They are registered via register_features() below.

		// Direct Checkout Links (master toggle on General Functions page).
		if ( get_option( 'flexmior_feature_product_links_enabled', 0 ) ) {
			add_action( 'template_redirect', array( $this, 'handle_direct_checkout_link' ) );
		}

		// Добавяме action link в списъка с продукти за копиране на checkout линк.
		if ( is_admin() ) {
			add_filter( 'post_row_actions', array( $this, 'add_product_copy_link_action' ), 10, 2 );
			add_filter( 'page_row_actions', array( $this, 'add_product_copy_link_action' ), 10, 2 );

			// AJAX за зареждане на вариации.
			add_action( 'wp_ajax_flexmior_get_variations', array( $this, 'ajax_get_variations' ) );

			// Добавяме модално прозорец в admin footer.
			add_action( 'admin_footer', array( $this, 'add_variation_modal' ) );
		}

		// URL Transliteration функционалност.
		if ( get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
			// Транслитерация на permalinks при създаване/редактиране на постове.
			add_filter( 'sanitize_title', array( $this, 'transliterate_permalink' ), 10, 3 );

			// Транслитерация при запазване на постове (за ръчно променени slug-ове)
			add_filter( 'wp_insert_post_data', array( $this, 'transliterate_post_slug' ), 10, 2 );

			// Транслитерация при запазване на термини.
			add_action( 'created_term', array( $this, 'transliterate_term_slug' ), 10, 3 );
			add_action( 'edited_term', array( $this, 'transliterate_term_slug' ), 10, 3 );

			// Display-time URL transliteration is intentionally removed.
			// Transliterating hrefs on output breaks links when the actual
			// slug has not been transliterated yet. WordPress menus already
			// resolve to the current permalink of linked objects, so menu
			// items update automatically when a slug is transliterated via
			// the save-time hooks or the manual scan.
		}

		// Self-contained feature modules (see includes/features/). Each checks its
		// own master toggle and registers zero hooks when disabled.
		$this->register_features();
	}

	/**
	 * Feature module class names, in load order.
	 *
	 * Single place to register a new feature: add its class here and require the
	 * file in load_files(). The class extends Flexmior_Feature.
	 *
	 * @return string[]
	 */
	private function get_feature_classes() {
		return array(
			'Flexmior_Feature_Bgn_Eur',
			'Flexmior_Feature_Conditional_Free_Shipping',
			'Flexmior_Feature_Redirect',
			'Flexmior_Feature_Checkout_Fields',
			'Flexmior_Feature_Price_Variation',
			'Flexmior_Feature_Size_Chart',
			'Flexmior_Feature_Auto_Add_Product',
			'Flexmior_Feature_Bogo',
			'Flexmior_Feature_Price_Tracking',
			'Flexmior_Feature_Advent_Calendar',
			'Flexmior_Feature_Email_Capture',
			'Flexmior_Feature_Perf_Monitor',
			'Flexmior_Feature_Withdrawal',
			'Flexmior_Feature_Product_Photo',
		);
	}

	/**
	 * Instantiate every feature module and let the enabled ones register their hooks.
	 * A disabled feature adds nothing to the hook graph.
	 *
	 * @return void
	 */
	private function register_features() {
		foreach ( $this->get_feature_classes() as $class ) {
			if ( ! class_exists( $class ) ) {
				continue;
			}
			$feature = new $class( $this );
			// Always-on parts (e.g. shortcodes) register regardless of the toggle so
			// existing content keeps working when the feature is switched off.
			$feature->register_always();
			if ( $feature->is_enabled() ) {
				$feature->register_hooks();
			}
		}
	}

	/**
	 * Проверява дали трябва да се показва в кошницата
	 */
	public function should_display_in_cart() {
		$display_locations = get_option( 'flexmior_display_locations', 'all' );
		return in_array( $display_locations, array( 'all', 'checkout_cart', 'cart_only' ), true );
	}

	/**
	 * Проверява дали трябва да се показва в checkout
	 */
	public function should_display_in_checkout() {
		$display_locations = get_option( 'flexmior_display_locations', 'all' );
		return in_array( $display_locations, array( 'all', 'checkout_cart', 'checkout_only' ), true );
	}

	/**
	 * Проверява дали трябва да се показва в shortcode
	 */
	public function should_display_in_shortcode() {
		$display_locations = get_option( 'flexmior_display_locations', 'all' );
		return in_array( $display_locations, array( 'all', 'shortcode_only' ), true );
	}

	/**
	 * Връща ефективната минимална сума за поръчката
	 * Стандартна логика: max(глобален минимум, най-високият минимум от категориите в количката)
	 */
	public function get_minimum_amount() {
		return $this->get_effective_minimum_for_cart();
	}

	/**
	 * Връща ефективната минимална сума за количката
	 * Стандартна логика: max(глобален минимум, най-високият минимум от категориите в количката)
	 */
	public function get_effective_minimum_for_cart() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return (float) get_option( 'flexmior_min_order_amount', 0 );
		}

		$global_min       = (float) get_option( 'flexmior_min_order_amount', 0 );
		$cat_mode_enabled = (bool) get_option( 'flexmior_min_order_categories_enabled', false );

		if ( ! $cat_mode_enabled ) {
			return $global_min;
		}

		$cat_settings    = (array) get_option( 'flexmior_min_order_categories_settings', array() );
		$applicable_mins = array();

		foreach ( WC()->cart->get_cart() as $item ) {
			$product_id = ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : (int) $item['product_id'];
			$term_ids   = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );

			foreach ( (array) $term_ids as $cat_id ) {
				if ( ! empty( $cat_settings[ $cat_id ]['enabled'] ) ) {
					$val = (float) ( $cat_settings[ $cat_id ]['amount'] ?? 0 );
					if ( $val > 0 ) {
						$applicable_mins[] = $val;
					}
				}
			}
		}

		if ( $applicable_mins ) {
			$cat_required = max( $applicable_mins );
			return max( $global_min, $cat_required ); // стандартно поведение
		}

		return $global_min;
	}

	/**
	 * Връща персонализирания текст за съобщението
	 */
	public function get_custom_message_text() {
		$custom_message_enabled = get_option( 'flexmior_custom_message_enabled', 0 );

		if ( $custom_message_enabled ) {
			$custom_text = get_option( 'flexmior_min_order_message_text', '' );
			if ( ! empty( $custom_text ) ) {
				return $custom_text;
			}
		}

		// Default message.
		/*
		translators: {minimum_amount}, {current_amount}, {remaining_amount} are placeholders for dynamic values */
		// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
		return __( 'Attention: The minimum order amount is {minimum_amount}. You currently have {current_amount}. Add {remaining_amount} more to complete your order.', 'flexible-minimum-order' );
	}

	/**
	 * Генерира персонализирани стилове за съобщенията
	 */
	public function get_custom_styles() {
		$text_color       = get_option( 'flexmior_text_color', '#333333' );
		$background_color = get_option( 'flexmior_background_color', '#f8f9fa' );
		$border_color     = get_option( 'flexmior_border_color', '#e5e7eb' );
		$font_family      = get_option( 'flexmior_font_family', 'inherit' );
		$font_size        = get_option( 'flexmior_font_size', 14 );
		$font_weight      = get_option( 'flexmior_font_weight', 'normal' );

		$styles = array();

		// Винаги прилагаме всички стилове с !important за да презапишем WooCommerce стиловете.
		$styles[] = 'color: ' . esc_attr( $text_color ) . ' !important';
		$styles[] = 'background-color: ' . esc_attr( $background_color ) . ' !important';
		$styles[] = 'border: 1px solid ' . esc_attr( $border_color ) . ' !important';
		$styles[] = 'padding: 15px !important';
		$styles[] = 'margin: 15px 0 !important';
		$styles[] = 'border-radius: 4px !important';

		if ( $font_family && $font_family !== 'inherit' ) {
			$styles[] = 'font-family: ' . esc_attr( $font_family ) . ' !important';
		}

		$styles[] = 'font-size: ' . esc_attr( $font_size ) . 'px !important';
		$styles[] = 'font-weight: ' . esc_attr( $font_weight ) . ' !important';

		$style_string = implode( '; ', $styles );

		return $style_string;
	}

	/**
	 * Обработва шорткодовете в текста
	 */
	public function process_message_shortcodes( $text, $minimum_amount, $current_amount, $remaining_amount ) {
		// Вземаме цветовете за плейсхолдърите.
		$minimum_amount_color   = get_option( 'flexmior_minimum_amount_color', '' );
		$current_amount_color   = get_option( 'flexmior_current_amount_color', '' );
		$remaining_amount_color = get_option( 'flexmior_remaining_amount_color', '' );

		// Форматираме сумите (wc_price() вече връща HTML)
		$minimum_price_html   = wc_price( $minimum_amount );
		$current_price_html   = wc_price( $current_amount );
		$remaining_price_html = wc_price( $remaining_amount );

		// Прилагаме цветовете чрез CSS класове ако са зададени.
		if ( ! empty( $minimum_amount_color ) ) {
			$minimum_price_html = '<span class="flexmior-minimum-amount">' . $minimum_price_html . '</span>';
		}
		if ( ! empty( $current_amount_color ) ) {
			$current_price_html = '<span class="flexmior-current-amount">' . $current_price_html . '</span>';
		}
		if ( ! empty( $remaining_amount_color ) ) {
			$remaining_price_html = '<span class="flexmior-remaining-amount">' . $remaining_price_html . '</span>';
		}

		// Заменяме плейсхолдърите.
		$text = str_replace( '{minimum_amount}', $minimum_price_html, $text );
		$text = str_replace( '{current_amount}', $current_price_html, $text );
		$text = str_replace( '{remaining_amount}', $remaining_price_html, $text );
		$text = str_replace( '{minimum_price}', $minimum_price_html, $text );
		$text = str_replace( '{current_price}', $current_price_html, $text );
		$text = str_replace( '{remaining_price}', $remaining_price_html, $text );

		return $text;
	}

	/**
	 * Записва аналитични данни за опит за checkout под минималната сума
	 */
	public function log_checkout_attempt( $cart_total, $minimum_amount ) {
		$analytics = get_option( 'flexible_minimum_order_analytics', array() );

		$today = wp_date( 'Y-m-d' );
		if ( ! isset( $analytics[ $today ] ) ) {
			$analytics[ $today ] = 0;
		}

		++$analytics[ $today ];

		// Запазваме само последните 30 дни.
		$analytics = array_slice( $analytics, -30, 30, true );

		update_option( 'flexible_minimum_order_analytics', $analytics );
	}

	/**
	 * Връща аналитичните данни
	 */
	public function get_analytics_data() {
		return get_option( 'flexible_minimum_order_analytics', array() );
	}

	/**
	 * Изчиства аналитичните данни
	 */
	public function clear_analytics_data() {
		delete_option( 'flexible_minimum_order_analytics' );
	}

	/**
	 * Shortcode за показване на съобщение за минимална сума
	 */
	public function shortcode_minimum_order_notice( $atts ) {
		if ( ! $this->is_enabled() || ! $this->should_display_in_shortcode() ) {
			return '';
		}

		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
			return '<div class="woocommerce-info flexible-minimum-order-shortcode-notice" style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 15px 0; border-radius: 4px;">WooCommerce is not active or cart is not available.</div>';
		}

		$minimum = $this->get_minimum_amount();
		if ( $minimum <= 0 ) {
			return '<div class="woocommerce-info flexible-minimum-order-shortcode-notice" style="background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; margin: 15px 0; border-radius: 4px;">Minimum order amount is not set. Please configure it in plugin settings.</div>';
		}

		$cart_total = WC()->cart->is_empty() ? 0 : $this->get_cart_total();
		$remaining  = max( 0, $minimum - $cart_total );

		$message = $this->process_message_shortcodes(
			$this->get_custom_message_text(),
			$minimum,
			$cart_total,
			$remaining
		);

		$styles = $this->get_custom_styles();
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

		return '<div class="woocommerce-info flexible-minimum-order-shortcode-notice" style="' . esc_attr( $styles ) . '">' . $message_safe . '</div>';
	}


	/**
	 * Проверява дали категориите минимална сума е активирана
	 */
	public function is_categories_enabled() {
		return (bool) get_option( 'flexmior_min_order_categories_enabled', 0 );
	}


	/**
	 * Проверява дали функционалността е активирана
	 */
	public function is_enabled() {
		return (bool) get_option( 'flexmior_feature_minimum_order_enabled', 0 )
			&& (bool) get_option( 'flexmior_min_order_enabled', 0 );
	}


	/**
	 * Класически Checkout (shortcode) валидация
	 */
	public function classic_checkout_validation() {
		if ( ! $this->is_enabled() || ! $this->is_cart_valid() ) {
			return;
		}

		$minimum    = $this->get_minimum_amount();
		$cart_total = $this->get_cart_total();

		if ( $minimum > 0 && $cart_total < $minimum ) {
			$remaining = $minimum - $cart_total;
			$message   = $this->process_message_shortcodes(
				$this->get_custom_message_text(),
				$minimum,
				$cart_total,
				$remaining
			);

			// Разрешаваме inline стилове за цветовете на плейсхолдърите.
			$allowed_html = wp_kses_allowed_html( 'post' );
			if ( ! isset( $allowed_html['span'] ) ) {
				$allowed_html['span'] = array();
			}
			$allowed_html['span']['style'] = array();
			$allowed_html['span']['class'] = array();
			$allowed_html['bdi']           = array();
			wc_add_notice( wp_kses( $message, $allowed_html ), 'error' );
		}
	}

	/**
	 * WooCommerce Blocks (Gutenberg) валидация за checkout
	 */
	public function blocks_checkout_validation( $errors, $request = null ) {
		return $this->blocks_validation( $errors );
	}

	/**
	 * WooCommerce Blocks (Gutenberg) валидация за cart
	 */
	public function blocks_cart_validation( $errors ) {
		return $this->blocks_validation( $errors );
	}

	/**
	 * Обща валидация за Blocks
	 */
	private function blocks_validation( $errors ) {
		if ( ! is_wp_error( $errors ) ) {
			$errors = new WP_Error();
		}

		if ( ! $this->is_enabled() || ! $this->is_cart_valid() ) {
			return $errors;
		}

		$minimum    = $this->get_minimum_amount();
		$cart_total = $this->get_cart_total();

		if ( $minimum > 0 && $cart_total < $minimum ) {
			$remaining = $minimum - $cart_total;
			$message   = $this->process_message_shortcodes(
				$this->get_custom_message_text(),
				$minimum,
				$cart_total,
				$remaining
			);

			$errors->add( 'flexmior_min_total', sanitize_text_field( $message ) );
		}

		return $errors;
	}

	/**
	 * Проверява минималната сума при checkout и блокира завършването
	 */
	public function check_minimum_amount_checkout( $data, $errors ) {
		if ( ! $this->is_enabled() || ! $this->is_cart_valid() ) {
			return;
		}

		$minimum    = $this->get_minimum_amount();
		$cart_total = $this->get_cart_total();

		if ( $minimum > 0 && $cart_total < $minimum ) {
			$this->log_checkout_attempt( $cart_total, $minimum );

			$remaining = $minimum - $cart_total;
			$message   = $this->process_message_shortcodes(
				$this->get_custom_message_text(),
				$minimum,
				$cart_total,
				$remaining
			);

			// Разрешаваме inline стилове за цветовете на плейсхолдърите.
			$allowed_html = wp_kses_allowed_html( 'post' );
			if ( ! isset( $allowed_html['span'] ) ) {
				$allowed_html['span'] = array();
			}
			$allowed_html['span']['style'] = array();
			$allowed_html['span']['class'] = array();
			$allowed_html['bdi']           = array();
			$errors->add( 'min_order_amount', wp_kses( $message, $allowed_html ) );
			// Разрешаваме inline стилове за цветовете на плейсхолдърите.
			$allowed_html = wp_kses_allowed_html( 'post' );
			if ( ! isset( $allowed_html['span'] ) ) {
				$allowed_html['span'] = array();
			}
			$allowed_html['span']['style'] = array();
			$allowed_html['span']['class'] = array();
			$allowed_html['bdi']           = array();
			wc_add_notice( wp_kses( $message, $allowed_html ), 'error' );
		}
	}


	/**
	 * Модифицира текста на checkout бутона ако не е достигната минималната сума
	 */
	public function modify_checkout_button( $button_text ) {
		if ( ! $this->is_enabled() || ! $this->is_cart_valid() ) {
			return $button_text;
		}

		$minimum    = $this->get_minimum_amount();
		$cart_total = $this->get_cart_total();

		return ( $minimum > 0 && $cart_total < $minimum ) ?
            // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
			esc_html__( 'Add more products', 'flexible-minimum-order' ) :
			$button_text;
	}


	/**
	 * Добавя предупреждение в checkout страницата
	 */
	public function add_checkout_warning() {
		// Проверяваме дали вече има съобщение на страницата.
		if ( $this->has_warning_displayed() || ! $this->is_enabled() || ! $this->is_cart_valid() ) {
			return;
		}

		$minimum    = $this->get_minimum_amount();
		$cart_total = $this->get_cart_total();

		if ( $minimum > 0 && $cart_total < $minimum ) {
			$remaining = $minimum - $cart_total;
			$message   = $this->process_message_shortcodes(
				$this->get_custom_message_text(),
				$minimum,
				$cart_total,
				$remaining
			);

			$styles        = $this->get_custom_styles();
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

			echo '<div class="woocommerce-error flexible-minimum-order-checkout-warning" style="' . esc_attr( $inline_styles ) . '">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped with wp_kses()
			echo $message_safe;
			echo '</div>';

			// Маркираме че съобщението е показано.
			$this->mark_warning_displayed();
		}
	}

	/**
	 * Проверява дали съобщението вече е показано
	 */
	private function has_warning_displayed() {
		static $warning_displayed = false;
		return $warning_displayed;
	}

	/**
	 * Маркира че съобщението е показано
	 */
	private function mark_warning_displayed() {
		static $warning_displayed = false;
		$warning_displayed        = true;
	}


	/**
	 * Показва съобщение в кошницата
	 */
	public function display_cart_notice() {
		if ( ! $this->is_enabled() || ! $this->is_cart_valid() || ! $this->should_display_in_cart() ) {
			return;
		}

		// Проверяваме дали е WooCommerce Blocks - ако е, не показваме тук, защото JavaScript версията ще го покаже.
		// Използваме множество проверки за да сме сигурни.
		$is_blocks = false;

		// Проверка 1: has_block() за cart/checkout блокове (проверяваме в текущия пост и в шаблоните)
		if ( has_block( 'woocommerce/checkout' ) || has_block( 'woocommerce/cart' ) ) {
			$is_blocks = true;
		}

		// Проверка 2: WooCommerce Blocks функции.
		if ( function_exists( 'is_wc_blocks_checkout' ) && is_wc_blocks_checkout() ) {
			$is_blocks = true;
		}
		if ( function_exists( 'is_wc_blocks_cart' ) && is_wc_blocks_cart() ) {
			$is_blocks = true;
		}

		if ( $is_blocks ) {
			// Не показваме тук, защото JavaScript версията ще го покаже.
			return;
		}

		// Проверяваме дали вече е показано съобщение от интеграция.
		if ( Flexmior_Integration_Manager::has_warning_displayed() ) {
			return;
		}

		$minimum    = $this->get_minimum_amount();
		$cart_total = $this->get_cart_total();

		if ( $minimum > 0 && $cart_total < $minimum ) {
			$remaining = $minimum - $cart_total;
			$message   = $this->process_message_shortcodes(
				$this->get_custom_message_text(),
				$minimum,
				$cart_total,
				$remaining
			);

			$styles        = $this->get_custom_styles();
			$inline_styles = $styles ? esc_attr( $styles ) : '';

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

			// Data attribute lets JS identify and remove this notice when a Blocks version is also rendered.
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped with wp_kses().
			echo '<div class="woocommerce-info flexible-minimum-order-cart-notice flexmior-php-notice"' . ( $inline_styles ? ' style="' . esc_attr( $inline_styles ) . '"' : '' ) . ' data-flexmior-source="php">' . $message_safe . '</div>';

			// Immediately remove this PHP notice if a Blocks notice is also present.
			$inline_js = '(function(){if(document.querySelector(".flexmior-blocks-warning")){var p=document.querySelector(".flexmior-php-notice");if(p){p.remove();}}})();';
			if ( function_exists( 'wp_print_inline_script_tag' ) ) {
				wp_print_inline_script_tag( $inline_js );
			} else {
				echo '<script type="text/javascript">' . $inline_js . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string, no user input.
			}
		}
	}

	/**
	 * Зареждане на frontend стилове – само на WooCommerce страници (cart, checkout, shop, product)
	 */
	/**
	 * Add body class to enable the WooCommerce ::before notice icon.
	 * Only registered when flexmior_show_notice_icon = 1.
	 */
	public function add_notice_icon_body_class( $classes ) {
		$classes[] = 'fmo-show-notice-icon';
		return $classes;
	}

	public function frontend_scripts() {
		if ( ! function_exists( 'is_cart' ) || ! function_exists( 'is_checkout' ) ) {
			return;
		}
		if ( ! is_cart() && ! is_checkout() && ! is_shop() && ! is_product() ) {
			return;
		}
		wp_enqueue_style(
			'flexmior-frontend-styles',
			FLEXMIOR_PLUGIN_URL . 'assets/frontend.css',
			array(),
			FLEXMIOR_VERSION
		);
	}

	/**
	 * Inject CSS custom properties for notice colours via wp_add_inline_style().
	 * Hooked to wp_enqueue_scripts at priority 20 (after frontend_scripts enqueues
	 * flexmior-frontend-styles at priority 10).
	 */
	public function inject_color_css_variables() {
		if ( ! function_exists( 'is_cart' ) || ! function_exists( 'is_checkout' ) ) {
			return;
		}
		if ( ! is_cart() && ! is_checkout() && ! is_shop() && ! is_product() ) {
			return;
		}

		$minimum_amount_color   = get_option( 'flexmior_minimum_amount_color', '' );
		$current_amount_color   = get_option( 'flexmior_current_amount_color', '' );
		$remaining_amount_color = get_option( 'flexmior_remaining_amount_color', '' );

		if ( empty( $minimum_amount_color ) && empty( $current_amount_color ) && empty( $remaining_amount_color ) ) {
			return;
		}

		$vars = ':root{';
		if ( ! empty( $minimum_amount_color ) ) {
			$vars .= '--flexmior-minimum-amount-color:' . esc_attr( $minimum_amount_color ) . ';';
		}
		if ( ! empty( $current_amount_color ) ) {
			$vars .= '--flexmior-current-amount-color:' . esc_attr( $current_amount_color ) . ';';
		}
		if ( ! empty( $remaining_amount_color ) ) {
			$vars .= '--flexmior-remaining-amount-color:' . esc_attr( $remaining_amount_color ) . ';';
		}
		$vars .= '}';

		wp_add_inline_style( 'flexmior-frontend-styles', $vars );
	}


	/**
	 * Зареждане на админ стилове и скриптове
	 */
	public function admin_scripts( $hook ) {
		$screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$screen_id = $screen ? (string) $screen->id : '';

		// WordPress builds sub-page screen IDs from the sanitised menu *title*
		// (sanitize_title('ShopBoost') = 'shopboost'), not from the menu slug.
		// So submenu screen IDs look like 'shopboost_page_flexmior-*'.
		// We therefore check for both the parent slug ('flexible-minimum-order')
		// AND the common submenu-slug prefix ('flexmior') to catch every plugin page.
		// The $hook parameter is used as a second safety net.
		$is_plugin_page = false !== strpos( $screen_id, 'flexible-minimum-order' )
			|| false !== strpos( $screen_id, 'flexmior' )
			|| false !== strpos( $hook, 'flexible-minimum-order' )
			|| false !== strpos( $hook, 'flexmior' );

		// The product list page only needs the admin bundle when Product Links is enabled
		// (the "Copy Checkout Link" row action). Avoid loading 86 KB on every products
		// list page visit when the feature is off.
		$is_product_list = ( 'edit-product' === $screen_id )
			&& get_option( 'flexmior_feature_product_links_enabled', 0 );

		if ( ! $is_plugin_page && ! $is_product_list ) {
			return;
		}

		wp_enqueue_style( 'fmo-admin-style', FLEXMIOR_PLUGIN_URL . 'assets/admin.css', array(), FLEXMIOR_VERSION );
		wp_enqueue_script( 'jquery-ui-sortable' );
		wp_enqueue_script( 'fmo-admin-script', FLEXMIOR_PLUGIN_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), FLEXMIOR_VERSION, true );

		// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
		$localize_data = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'flexmior-ajax-nonce' ),
			'debug'   => ( defined( 'WP_DEBUG' ) && WP_DEBUG ),
			'strings' => array(
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'loading'             => __( 'Loading...', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'error'               => __( 'Error loading variations', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'copied'              => __( 'Copied!', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'copyFailed'          => __( 'Failed to copy link. Please copy manually.', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'discountPercent'     => __( 'Enter the discount percentage (e.g., 10 for 10% discount).', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'discountFixed'       => __( 'Enter the fixed discount amount (e.g., 5.00).', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'discountPrice'       => __( 'Enter the specific price for the product (e.g., 20.00).', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'selectProduct'       => __( '-- Select Product --', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'remove'              => __( 'Remove', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'discountTypePercent' => __( 'Percentage (%)', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'discountTypeFixed'   => __( 'Fixed Amount', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'discountTypePrice'   => __( 'Set Price', 'flexible-minimum-order' ),
			),
		);

		// Auto Add Product page: inject full product list (limit 500 for performance).
		if ( false !== strpos( $hook, 'flexmior-auto-add-product' ) && class_exists( 'WooCommerce' ) ) {
			$products      = wc_get_products(
				array(
					'limit'   => 500,
					'status'  => 'publish',
					'orderby' => 'title',
					'order'   => 'ASC',
				)
			);
			$products_data = array();
			foreach ( $products as $product ) {
				$products_data[] = array(
					'id'   => $product->get_id(),
					'name' => $product->get_name(),
				);
			}
			$localize_data['allProducts'] = $products_data;
		}

		wp_localize_script( 'fmo-admin-script', 'flexmiorAdmin', $localize_data );

		// Order Progress extra script — only on that specific page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && 'flexmior-order-progress' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) {
			wp_enqueue_script( 'fmo-order-progress-script', FLEXMIOR_PLUGIN_URL . 'assets/order-progress.js', array( 'jquery' ), FLEXMIOR_VERSION, true );
		}
	}

	/**
	 * Добавя линк за настройки в списъка с плъгини
	 */
	public function add_settings_link( $links ) {
		// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=flexible-minimum-order-settings' ) ) . '">' . esc_html__( 'Settings', 'flexible-minimum-order' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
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
					WC()->cart->add_to_cart( $variation_id, $quantity );
				}
			}
		} else {
			// Обикновен продукт.
			WC()->cart->add_to_cart( $product_id, $quantity );
		}

		// Пренасочваме към checkout.
		if ( $redirect_type === 'checkout' ) {
			$checkout_url = wc_get_checkout_url();
			wp_safe_redirect( $checkout_url );
			exit;
		}
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Добавя action link в списъка с продукти за копиране на checkout линк
	 */
	public function add_product_copy_link_action( $actions, $post ) {
		// Проверяваме дали функционалността е активирана.
		$product_links_enabled = get_option( 'flexmior_product_links_enabled', 1 );
		if ( ! $product_links_enabled ) {
			return $actions;
		}

		// Проверяваме дали е WooCommerce продукт.
		if ( $post->post_type !== 'product' ) {
			return $actions;
		}

		// Проверяваме дали продуктът е публикуван.
		if ( $post->post_status !== 'publish' ) {
			return $actions;
		}

		// Проверяваме дали продуктът е variable.
		$product     = wc_get_product( $post->ID );
		$is_variable = $product && $product->is_type( 'variable' );

		// Генерираме линка (за variable продукти ще се генерира след избор на вариация)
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
	 * Генерира директна checkout линк за продукт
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
		// Показваме модалното прозорец на всички admin страници, за да работи правилно.
		if ( ! $screen || ! is_admin() ) {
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

	/**
	 * Транслитерира български текст в латиница
	 */
	private function transliterate_text( $text ) {
		if ( empty( $text ) ) {
			return $text;
		}

		// Вземаме персонализираните мапвания.
		$custom_mappings = get_option( 'flexmior_custom_mappings', array() );

		// Стандартни мапвания.
		$default_mappings = array(
			'А' => 'A',
			'а' => 'a',
			'Б' => 'B',
			'б' => 'b',
			'В' => 'V',
			'в' => 'v',
			'Г' => 'G',
			'г' => 'g',
			'Д' => 'D',
			'д' => 'd',
			'Е' => 'E',
			'е' => 'e',
			'Ж' => 'Zh',
			'ж' => 'zh',
			'З' => 'Z',
			'з' => 'z',
			'И' => 'I',
			'и' => 'i',
			'Й' => 'Y',
			'й' => 'y',
			'К' => 'K',
			'к' => 'k',
			'Л' => 'L',
			'л' => 'l',
			'М' => 'M',
			'м' => 'm',
			'Н' => 'N',
			'н' => 'n',
			'О' => 'O',
			'о' => 'o',
			'П' => 'P',
			'п' => 'p',
			'Р' => 'R',
			'р' => 'r',
			'С' => 'S',
			'с' => 's',
			'Т' => 'T',
			'т' => 't',
			'У' => 'U',
			'у' => 'u',
			'Ф' => 'F',
			'ф' => 'f',
			'Х' => 'H',
			'х' => 'h',
			'Ц' => 'Ts',
			'ц' => 'ts',
			'Ч' => 'Ch',
			'ч' => 'ch',
			'Ш' => 'Sh',
			'ш' => 'sh',
			'Щ' => 'Sht',
			'щ' => 'sht',
			'Ъ' => 'A',
			'ъ' => 'a',
			'Ь' => 'Y',
			'ь' => 'y',
			'Ю' => 'Yu',
			'ю' => 'yu',
			'Я' => 'Ya',
			'я' => 'ya',
		);

		// Обединяваме мапванията (персонализираните имат приоритет)
		$mappings = array_merge( $default_mappings, $custom_mappings );

		// Транслитерираме.
		return strtr( $text, $mappings );
	}

	/**
	 * Транслитерира permalink при създаване/редактиране на постове
	 */
	public function transliterate_permalink( $title, $raw_title = '', $context = 'save' ) {
		if ( 'save' !== $context ) {
			return $title;
		}

		// Проверяваме дали функцията е активирана.
		if ( ! get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
			return $title;
		}

		// Транслитерираме само ако има български букви.
		if ( preg_match( '/[А-Яа-я]/u', $title ) ) {
			$transliterated = $this->transliterate_text( $title );
			// Премахваме специални символи и ги заменяме с тирета.
			$transliterated = preg_replace( '/[^a-zA-Z0-9\-]/', '-', $transliterated );
			$transliterated = preg_replace( '/-+/', '-', $transliterated );
			$transliterated = trim( $transliterated, '-' );
			return strtolower( $transliterated );
		}

		return $title;
	}

	/**
	 * Транслитерира post slug при запазване на поста
	 */
	public function transliterate_post_slug( $data, $postarr ) {
		// Проверяваме дали функцията е активирана.
		if ( ! get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
			return $data;
		}

		// Проверяваме дали има post_name (slug)
		if ( isset( $data['post_name'] ) && ! empty( $data['post_name'] ) ) {
			$post_name = urldecode( $data['post_name'] );

			// Ако има български букви, транслитерираме.
			if ( preg_match( '/[А-Яа-я]/u', $post_name ) ) {
				$transliterated = $this->transliterate_text( $post_name );
				// Премахваме специални символи и ги заменяме с тирета.
				$transliterated    = preg_replace( '/[^a-zA-Z0-9\-]/', '-', $transliterated );
				$transliterated    = preg_replace( '/-+/', '-', $transliterated );
				$transliterated    = trim( $transliterated, '-' );
				$data['post_name'] = strtolower( $transliterated );
			}
		}

		return $data;
	}

	/**
	 * Транслитерира term slug при запазване на термина
	 */
	public function transliterate_term_slug( $term_id, $tt_id, $taxonomy ) {
		// Проверяваме дали функцията е активирана.
		if ( ! get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
			return;
		}

		$term = get_term( $term_id, $taxonomy );
		if ( is_wp_error( $term ) || ! $term ) {
			return;
		}

		$term_slug = urldecode( $term->slug );

		// Ако има български букви, транслитерираме.
		if ( preg_match( '/[А-Яа-я]/u', $term_slug ) ) {
			$transliterated = $this->transliterate_text( $term_slug );
			// Премахваме специални символи и ги заменяме с тирета.
			$transliterated = preg_replace( '/[^a-zA-Z0-9\-]/', '-', $transliterated );
			$transliterated = preg_replace( '/-+/', '-', $transliterated );
			$transliterated = trim( $transliterated, '-' );
			$new_slug       = strtolower( $transliterated );

			// Обновяваме slug-а.
			wp_update_term( $term_id, $taxonomy, array( 'slug' => $new_slug ) );
		}
	}

	/**
	 * Транслитерира URL-и в съдържанието
	 */
	public function transliterate_content_urls( $content ) {
		if ( empty( $content ) ) {
			return $content;
		}

		// Проверяваме дали функцията е активирана.
		if ( ! get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
			return $content;
		}

		// Транслитерираме всички URL-и в съдържанието.
		$pattern = '/(https?:\/\/[^\s<>"\'{}|\\^`\[\]]+)/i';
		$content = preg_replace_callback(
			$pattern,
			function ( $matches ) {
				return $this->transliterate_url( $matches[0] );
			},
			$content
		);

		return $content;
	}

	/**
	 * Транслитерира URL
	 */
	private function transliterate_url( $url ) {
		if ( empty( $url ) ) {
			return $url;
		}

		// Парсираме URL-а.
		$parsed = wp_parse_url( $url );
		if ( ! $parsed || ! isset( $parsed['path'] ) ) {
			return $url;
		}

		// Декодираме path-а за да видим българските букви.
		$decoded_path = urldecode( $parsed['path'] );

		// Проверяваме дали има български букви.
		if ( ! preg_match( '/[А-Яа-я]/u', $decoded_path ) ) {
			return $url;
		}

		// Разделяме path-а на сегменти.
		$path_segments           = explode( '/', trim( $decoded_path, '/' ) );
		$transliterated_segments = array();

		foreach ( $path_segments as $segment ) {
			if ( empty( $segment ) ) {
				continue;
			}

			// Транслитерираме сегмента.
			$transliterated_segment = $this->transliterate_text( $segment );

			// Премахваме специални символи и ги заменяме с тирета.
			$transliterated_segment = preg_replace( '/[^a-zA-Z0-9\-]/', '-', $transliterated_segment );
			$transliterated_segment = preg_replace( '/-+/', '-', $transliterated_segment );
			$transliterated_segment = trim( $transliterated_segment, '-' );
			$transliterated_segment = strtolower( $transliterated_segment );

			if ( ! empty( $transliterated_segment ) ) {
				$transliterated_segments[] = $transliterated_segment;
			}
		}

		// Построяваме новия path.
		$new_path = '/' . implode( '/', $transliterated_segments ) . '/';

		// Построяваме новия URL.
		$scheme   = isset( $parsed['scheme'] ) ? $parsed['scheme'] . '://' : '';
		$host     = isset( $parsed['host'] ) ? $parsed['host'] : '';
		$port     = isset( $parsed['port'] ) ? ':' . $parsed['port'] : '';
		$query    = isset( $parsed['query'] ) ? '?' . $parsed['query'] : '';
		$fragment = isset( $parsed['fragment'] ) ? '#' . $parsed['fragment'] : '';

		$new_url = $scheme . $host . $port . $new_path . $query . $fragment;

		return $new_url;
	}

	/**
	 * Транслитерира URL-и в менюта
	 */
	public function transliterate_menu_urls( $items ) {
		if ( empty( $items ) ) {
			return $items;
		}

		// Проверяваме дали функцията е активирана.
		if ( ! get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
			return $items;
		}

		// Транслитерираме всички URL-и в менюто.
		$pattern = '/(href=["\'])(https?:\/\/[^\s<>"\'{}|\\^`\[\]]+)(["\'])/i';
		$items   = preg_replace_callback(
			$pattern,
			function ( $matches ) {
				$transliterated_url = $this->transliterate_url( $matches[2] );
				return $matches[1] . $transliterated_url . $matches[3];
			},
			$items
		);

		return $items;
	}

}

/**
 * Функция за лесен достъп до главния клас
 */
function flexmior() {
	return FLEXMIOR_Plugin::get_instance();
}

/**
 * Функция за лесен достъп до минималната сума (за външни използвания)
 */
function flexmior_get_minimum_amount() {
	return flexmior()->get_minimum_amount();
}

// Инициализираме плъгина.
flexmior();

/**
 * Миграция на старите опции към новите
 */
function flexmior_upgrade_options() {
	$map = array(
		'wc_custom_min_order_amount'              => 'flexmior_min_order_amount',
		'wc_custom_min_order_enabled'             => 'flexmior_min_order_enabled',
		'wc_custom_min_order_categories_enabled'  => 'flexmior_min_order_categories_enabled',
		'wc_custom_min_order_categories_settings' => 'flexmior_min_order_categories_settings',
		'wc_custom_min_order_message_text'        => 'flexmior_min_order_message_text',
	);
	foreach ( $map as $old => $new ) {
		if ( get_option( $new, null ) === null ) {
			$v = get_option( $old, null );
			if ( $v !== null ) {
				update_option( $new, $v );
			}
		}
	}
}

/**
 * Функция за активиране на плъгина
 */
register_activation_hook( __FILE__, 'flexmior_activate' );
function flexmior_activate() {
	// Мигрираме старите опции.
	flexmior_upgrade_options();

	// Set default values (only if the option has never been saved).
	if ( false === get_option( 'flexmior_min_order_amount', false ) ) {
		update_option( 'flexmior_min_order_amount', 25 );
	}

	// By default the plugin is DISABLED on first activation.
	if ( false === get_option( 'flexmior_min_order_enabled', false ) ) {
		update_option( 'flexmior_min_order_enabled', 0 );
	}

	// Създаваме таблица за редиректи.
	flexmior_create_redirects_table();

	// Създаваме таблица за checkout полета.
	flexmior_create_checkout_fields_table();

	// Създаваме/обновяваме таблица за size charts.
	flexmior_create_size_charts_table();
	flexmior_migrate_size_charts_table();

	// Quick Order table.
	if ( class_exists( 'Flexmior_Quick_Order' ) ) {
		Flexmior_Quick_Order::maybe_install_table();
	} else {
		// Plugin file order means class may not be loaded yet at activation. Require explicitly.
		$qo_file = FLEXMIOR_PLUGIN_DIR . 'includes/class-flexmior-quick-order.php';
		if ( file_exists( $qo_file ) ) {
			require_once $qo_file;
			Flexmior_Quick_Order::maybe_install_table();
		}
	}

	// Price Tracking tables.
	$pt_file = FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-price-tracking.php';
	if ( file_exists( $pt_file ) ) {
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/abstract-class-flexmior-feature.php';
		require_once $pt_file;
		if ( class_exists( 'Flexmior_Feature_Price_Tracking' ) ) {
			Flexmior_Feature_Price_Tracking::install_tables();
		}
	}

	// Withdrawal requests table.
	$wd_file = FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-withdrawal.php';
	if ( file_exists( $wd_file ) ) {
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/abstract-class-flexmior-feature.php';
		require_once $wd_file;
		if ( class_exists( 'Flexmior_Feature_Withdrawal' ) ) {
			Flexmior_Feature_Withdrawal::install_table();
		}
	}

	// Health & Load Guard tables.
	$perf_file = FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-store.php';
	if ( file_exists( $perf_file ) ) {
		require_once $perf_file;
		if ( class_exists( 'Flexmior_Perf_Store' ) ) {
			Flexmior_Perf_Store::install();
		}
	}
}

/**
 * Създава таблица за редиректи
 */
function flexmior_create_redirects_table() {
	global $wpdb;

	$table_name      = $wpdb->prefix . 'flexmior_redirects';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        source_url varchar(255) NOT NULL,
        target_url varchar(255) NOT NULL,
        redirect_type varchar(10) NOT NULL DEFAULT '301',
        enabled tinyint(1) NOT NULL DEFAULT 1,
        hit_count bigint(20) UNSIGNED NOT NULL DEFAULT 0,
        last_hit datetime DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY source_url (source_url),
        KEY enabled (enabled),
        KEY redirect_type (redirect_type)
    ) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	// Проверяваме версията на таблицата.
	$db_version = get_option( 'flexmior_redirects_db_version', '0' );
	if ( version_compare( $db_version, '1.0', '<' ) ) {
		update_option( 'flexmior_redirects_db_version', '1.0' );
	}
}

/**
 * Създава таблица за size charts
 */
function flexmior_create_size_charts_table() {
	global $wpdb;

	$table_name      = esc_sql( $wpdb->prefix . 'flexmior_size_charts' );
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        title varchar(255) NOT NULL,
        content longtext,
        image_id bigint(20) UNSIGNED DEFAULT NULL,
        display_type varchar(20) NOT NULL DEFAULT 'tab',
        category_ids text DEFAULT NULL,
        product_ids text DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
}

/**
 * Мигрира съществуващата таблица за size charts (добавя нови колони)
 */
function flexmior_migrate_size_charts_table() {
	global $wpdb;

	$table_name = $wpdb->prefix . 'flexmior_size_charts';

	// Проверяваме дали таблицата съществува.
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
		return;
	}

	// Check whether the new columns already exist and add them if missing.
	// Table name derived from $wpdb->prefix; schema migration is required here.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$columns = $wpdb->get_col( "DESCRIBE `{$table_name}`" );

	if ( ! in_array( 'category_ids', $columns, true ) ) {
		$wpdb->query( "ALTER TABLE `{$table_name}` ADD COLUMN category_ids text DEFAULT NULL" );
	}

	if ( ! in_array( 'product_ids', $columns, true ) ) {
		$wpdb->query( "ALTER TABLE `{$table_name}` ADD COLUMN product_ids text DEFAULT NULL" );
	}
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
}

/**
 * Създава таблица за checkout полета
 */
function flexmior_create_checkout_fields_table() {
	global $wpdb;

	$table_name      = $wpdb->prefix . 'flexmior_checkout_fields';
	$charset_collate = $wpdb->get_charset_collate();

	// Създаваме таблица за size charts.
	flexmior_create_size_charts_table();
	flexmior_migrate_size_charts_table();

	$table_name = $wpdb->prefix . 'flexmior_checkout_fields';
	$sql        = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        field_key varchar(100) NOT NULL,
        field_type varchar(50) NOT NULL DEFAULT 'text',
        field_label varchar(255) NOT NULL,
        field_placeholder varchar(255) DEFAULT NULL,
        field_default_value text DEFAULT NULL,
        field_options text DEFAULT NULL,
        field_required tinyint(1) NOT NULL DEFAULT 0,
        field_enabled tinyint(1) NOT NULL DEFAULT 1,
        field_position varchar(50) NOT NULL DEFAULT 'billing',
        field_priority int(11) NOT NULL DEFAULT 100,
        field_validation varchar(255) DEFAULT NULL,
        field_conditional_logic text DEFAULT NULL,
        field_show_in_email tinyint(1) NOT NULL DEFAULT 1,
        field_show_in_order tinyint(1) NOT NULL DEFAULT 1,
        field_css_class varchar(255) DEFAULT NULL,
        field_wrapper_class varchar(255) DEFAULT NULL,
        field_description text DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY field_key (field_key),
        KEY field_position (field_position),
        KEY field_enabled (field_enabled),
        KEY field_priority (field_priority)
    ) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	// Проверяваме версията на таблицата.
	$db_version = get_option( 'flexmior_checkout_fields_db_version', '0' );
	if ( version_compare( $db_version, '1.0', '<' ) ) {
		update_option( 'flexmior_checkout_fields_db_version', '1.0' );
	}
}

/**
 * Функция за деактивиране на плъгина
 */
register_deactivation_hook( __FILE__, 'flexmior_deactivate' );
function flexmior_deactivate() {
	// Clear the Price Tracking daily cron so no orphaned event remains scheduled.
	wp_clear_scheduled_hook( 'flexmior_price_tracking_cron' );

	// Leave no scheduled work behind from the other features either.
	wp_clear_scheduled_hook( 'flexmior_perf_prune' );
	wp_clear_scheduled_hook( 'flexmior_photo_cleanup' );
	wp_clear_scheduled_hook( 'flexmior_email_sync' );

	// Health & Load Guard: remove the recovery must-use plugin and release the
	// quarantine. Nothing of ours should keep running — or keep another plugin
	// invisibly held down — once the user has switched this plugin off. Anything
	// the guard disabled simply stays deactivated in the normal way, visible and
	// fixable on the Plugins screen.
	$flexmior_ks_file = FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-killswitch.php';
	if ( file_exists( $flexmior_ks_file ) ) {
		require_once $flexmior_ks_file;
		if ( class_exists( 'Flexmior_Perf_Killswitch' ) ) {
			Flexmior_Perf_Killswitch::remove();
		}
	}
	delete_option( 'flexmior_perf_quarantine' );
}

