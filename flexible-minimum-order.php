<?php
/**
 * Flexible Minimum Order Plugin
 * 
 * Note: The "Text Domain" header is set to 'flexible-minimum-order' which is correct.
 * Some linters may warn about mismatch with directory name 'trunk', but this is expected
 * as 'trunk' is just the SVN directory structure name, not the actual plugin slug.
 * The text domain 'flexible-minimum-order' matches the plugin's actual slug and is correct.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly

/**
 * Plugin Name: ShopBoost – WooCommerce Toolkit
 * Plugin URI: https://wpsupporting.com/plugins/flexible-minimum-order/
 * Description: Powerful WooCommerce toolkit with minimum order amounts, category-based rules, auto-add products, and direct checkout links. Increase your average order value with modern admin interface and full HPOS compatibility.
 * Version: 1.5.2
 * Author: wpsupporting
 * Author URI: https://wpsupporting.com
 * Text Domain: flexible-minimum-order
 * Domain Path: /languages
 * Requires at least: 6.1
 * Tested up to: 6.9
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

// Декларираме съвместимост с HPOS
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
});

// Проверяваме дали WooCommerce е активен
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook
if ( ! in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {
    return;
}

// Проверка за двойно зареждане - предотвратява фатални грешки ако плъгинът е инсталиран на няколко места
if ( defined( 'FLEXIBLE_MINIMUM_ORDER_LOADED' ) ) {
	// Плъгинът вече е зареден от друга директория
	return; // Тихо спираме изпълнението на плъгина
}
define( 'FLEXIBLE_MINIMUM_ORDER_LOADED', true );

// Дефинираме константи
// Важно: тази версия се използва за cache-busting на CSS/JS (admin.js/admin.css)
define( 'FLEXMIOR_VERSION', '1.5.2' );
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
        
        // Проверяваме дали WooCommerce е активен
        if ( ! $this->is_woocommerce_active() ) {
            return;
        }
        
        
        // Зареждаме файловете
        $this->load_files();
        
        // Инициализираме интеграциите
        $this->init_integrations();
        
        // Инициализираме хуковете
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
     * Зареждане на необходимите файлове
     */
    private function load_files() {
        require_once FLEXMIOR_PLUGIN_DIR . 'includes/class-settings-page.php';
        require_once FLEXMIOR_PLUGIN_DIR . 'integrations/class-integration-manager.php';
    }
    
    /**
     * Инициализиране на интеграциите
     */
    private function init_integrations() {
        $this->integration_manager = new Flexmior_Integration_Manager( $this );
    }

    /**
     * Инициализиране на хуковете
     */
    private function init_hooks() {
        // Инициализираме settings страницата
        if ( is_admin() ) {
            new FLEXMIOR_Settings_Page();
        }
        
        // Проверка при checkout - блокира завършването
        add_action( 'woocommerce_after_checkout_validation', array( $this, 'check_minimum_amount_checkout' ), 10, 2 );
        
        // Класически Checkout (shortcode) валидация
        add_action( 'woocommerce_checkout_process', array( $this, 'classic_checkout_validation' ) );
        
        // WooCommerce Blocks (Gutenberg) валидация
        add_filter( 'woocommerce_store_api_checkout_errors', array( $this, 'blocks_checkout_validation' ), 10, 2 );
        // ПРЕМАХНАТО: woocommerce_store_api_cart_errors - показва дублиращо се съобщение
        // JavaScript версията (Blocks интеграция) вече показва съобщението в cart
        // add_filter( 'woocommerce_store_api_cart_errors', array( $this, 'blocks_cart_validation' ), 10, 1 );
        // Показване на съобщение в кошницата - САМО когато е активирано
        add_action( 'woocommerce_before_cart_table', array( $this, 'display_cart_notice' ) );
        
        // Прилагане на редиректи
        add_action( 'template_redirect', array( $this, 'apply_redirects' ), 1 );
        
        // Checkout Field Editor - прилагане на полетата
        add_filter( 'woocommerce_checkout_fields', array( $this, 'add_custom_checkout_fields' ), 999 );
        add_action( 'woocommerce_checkout_process', array( $this, 'validate_custom_checkout_fields' ) );
        add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'save_custom_checkout_fields' ), 10, 2 );
        
        // Price Variation Display
        if ( get_option( 'flexmior_feature_price_variation_enabled', 0 ) ) {
            $position = get_option( 'flexmior_price_variation_position', 'after' );
            $hook_priority = ( $position === 'before' ) ? 25 : 35;
            add_action( 'woocommerce_single_product_summary', array( $this, 'display_price_variation_table' ), $hook_priority );
            add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_price_variation_styles' ) );
            
            // Заменяме оригиналната вариация форма ако е избрано
            if ( get_option( 'flexmior_price_variation_hide_original_variations', 0 ) ) {
                // Премахваме оригиналната форма
                remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
                add_action( 'woocommerce_single_product_summary', array( $this, 'replace_variations_form' ), 30 );
                add_action( 'wp_head', array( $this, 'hide_original_variations_form_css' ) );
            }
        }
        add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'display_custom_fields_in_admin' ), 10, 1 );
        add_action( 'woocommerce_email_order_meta_fields', array( $this, 'display_custom_fields_in_email' ), 10, 3 );
        
        // Блокиране на checkout бутона ако не е достигната минималната сума
        add_filter( 'woocommerce_order_button_text', array( $this, 'modify_checkout_button' ) );
        
        // Стилове и скриптове
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_scripts' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'frontend_scripts' ) );
        
        // Инжектиране на CSS променливи за цветовете на плейсхолдърите
        add_action( 'wp_head', array( $this, 'inject_color_css_variables' ), 10 );
        
        // Добавяме линк за настройки в списъка с плъгини
        add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_settings_link' ) );
        
        // Регистрираме shortcodes
        add_shortcode( 'flexmior_minimum_order_notice', array( $this, 'shortcode_minimum_order_notice' ) );
        add_shortcode( 'flexmior_size_chart', array( $this, 'size_chart_shortcode' ) );
        
        // Size Chart функционалност
        if ( get_option( 'flexmior_feature_size_chart_enabled', 0 ) ) {
            add_filter( 'woocommerce_product_tabs', array( $this, 'add_size_chart_tab' ), 98 );
            add_action( 'wp_footer', array( $this, 'size_chart_popup_html' ) );
        }

        // Conditional Free Shipping (by products + chosen shipping methods)
        if ( get_option( 'flexmior_feature_conditional_free_shipping_enabled', 0 ) ) {
            add_filter( 'woocommerce_package_rates', array( $this, 'apply_conditional_free_shipping' ), 999, 2 );
            add_action( 'wp_footer', array( $this, 'render_custom_uncalculated_shipping_text_script' ), 20 );
        }
        
        // Обработка на директни checkout линкове
        add_action( 'template_redirect', array( $this, 'handle_direct_checkout_link' ) );
        
        // Автоматично добавяне на продукт при достигната сума
        add_action( 'woocommerce_cart_updated', array( $this, 'maybe_auto_add_product' ) );
        add_action( 'woocommerce_after_cart_item_quantity_update', array( $this, 'maybe_auto_add_product' ), 10, 4 );
        add_action( 'woocommerce_add_to_cart', array( $this, 'maybe_auto_add_product' ), 10, 6 );
        
        // Скриване на продукта от магазина
        add_filter( 'woocommerce_product_is_visible', array( $this, 'hide_auto_add_product_from_shop' ), 10, 2 );
        add_action( 'pre_get_posts', array( $this, 'exclude_auto_add_product_from_queries' ) );
        
        // Прилагане на отстъпка за автоматично добавения продукт
        // Използваме по-висок приоритет за да работи правилно с други плъгини
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_auto_add_product_discount' ), 999, 1 );
        
        // Филтри за показване на отстъпката (за да работи с валутни плъгини)
        add_filter( 'woocommerce_cart_item_price', array( $this, 'display_auto_add_product_discount_price' ), 10, 3 );
        add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'display_auto_add_product_discount_subtotal' ), 10, 3 );
        
        // Показване на визуално съобщение за приложената отстъпка
        add_action( 'woocommerce_before_cart_table', array( $this, 'display_discount_notice' ), 5 );
        add_action( 'woocommerce_before_checkout_form', array( $this, 'display_discount_notice' ), 5 );
        
        // Добавяме action link в списъка с продукти за копиране на checkout линк
        if ( is_admin() ) {
            add_filter( 'post_row_actions', array( $this, 'add_product_copy_link_action' ), 10, 2 );
            add_filter( 'page_row_actions', array( $this, 'add_product_copy_link_action' ), 10, 2 );
            
            // AJAX за зареждане на вариации
            add_action( 'wp_ajax_flexmior_get_variations', array( $this, 'ajax_get_variations' ) );
            
            // Добавяме модално прозорец в admin footer
            add_action( 'admin_footer', array( $this, 'add_variation_modal' ) );
        }
        
        // URL Transliteration функционалност
        if ( get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
            // Транслитерация на permalinks при създаване/редактиране на постове
            add_filter( 'sanitize_title', array( $this, 'transliterate_permalink' ), 10, 3 );
            
            // Транслитерация при запазване на постове (за ръчно променени slug-ове)
            add_filter( 'wp_insert_post_data', array( $this, 'transliterate_post_slug' ), 10, 2 );
            
            // Транслитерация при запазване на термини
            add_action( 'created_term', array( $this, 'transliterate_term_slug' ), 10, 3 );
            add_action( 'edited_term', array( $this, 'transliterate_term_slug' ), 10, 3 );
            
            // Транслитерация на линкове в съдържанието
            add_filter( 'the_content', array( $this, 'transliterate_content_urls' ), 999 );
            add_filter( 'the_excerpt', array( $this, 'transliterate_content_urls' ), 999 );
            
            // Транслитерация на линкове в менюта
            add_filter( 'wp_nav_menu_items', array( $this, 'transliterate_menu_urls' ), 999 );
        }
    }

    /**
     * Проверява дали трябва да се показва в кошницата
     */
    public function should_display_in_cart() {
        $display_locations = get_option( 'flexmior_display_locations', 'all' );
        return in_array( $display_locations, array( 'all', 'checkout_cart', 'cart_only' ) );
    }
    
    /**
     * Проверява дали трябва да се показва в checkout
     */
    public function should_display_in_checkout() {
        $display_locations = get_option( 'flexmior_display_locations', 'all' );
        return in_array( $display_locations, array( 'all', 'checkout_cart', 'checkout_only' ) );
    }
    
    /**
     * Проверява дали трябва да се показва в shortcode
     */
    public function should_display_in_shortcode() {
        $display_locations = get_option( 'flexmior_display_locations', 'all' );
        return in_array( $display_locations, array( 'all', 'shortcode_only' ) );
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

        $global_min = (float) get_option( 'flexmior_min_order_amount', 0 );
        $cat_mode_enabled = (bool) get_option( 'flexmior_min_order_categories_enabled', false );
        
        if ( ! $cat_mode_enabled ) {
            return $global_min;
        }

        $cat_settings = (array) get_option( 'flexmior_min_order_categories_settings', [] );
        $applicable_mins = [];

        foreach ( WC()->cart->get_cart() as $item ) {
            $product_id = ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : (int) $item['product_id'];
            $term_ids = wp_get_post_terms( $product_id, 'product_cat', [ 'fields' => 'ids' ] );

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
        
        // Default message
        /* translators: {minimum_amount}, {current_amount}, {remaining_amount} are placeholders for dynamic values */
        // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
        return __( 'Attention: The minimum order amount is {minimum_amount}. You currently have {current_amount}. Add {remaining_amount} more to complete your order.', 'flexible-minimum-order' );
    }

    /**
     * Генерира персонализирани стилове за съобщенията
     */
    public function get_custom_styles() {
        $text_color = get_option( 'flexmior_text_color', '#333333' );
        $background_color = get_option( 'flexmior_background_color', '#f8f9fa' );
        $border_color = get_option( 'flexmior_border_color', '#e5e7eb' );
        $font_family = get_option( 'flexmior_font_family', 'inherit' );
        $font_size = get_option( 'flexmior_font_size', 14 );
        $font_weight = get_option( 'flexmior_font_weight', 'normal' );
        
        $styles = array();
        
        // Винаги прилагаме всички стилове с !important за да презапишем WooCommerce стиловете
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
        // Вземаме цветовете за плейсхолдърите
        $minimum_amount_color = get_option( 'flexmior_minimum_amount_color', '' );
        $current_amount_color = get_option( 'flexmior_current_amount_color', '' );
        $remaining_amount_color = get_option( 'flexmior_remaining_amount_color', '' );
        
        // Форматираме сумите (wc_price() вече връща HTML)
        $minimum_price_html = wc_price( $minimum_amount );
        $current_price_html = wc_price( $current_amount );
        $remaining_price_html = wc_price( $remaining_amount );
        
        // Прилагаме цветовете чрез CSS класове ако са зададени
        if ( ! empty( $minimum_amount_color ) ) {
            $minimum_price_html = '<span class="flexmior-minimum-amount">' . $minimum_price_html . '</span>';
        }
        if ( ! empty( $current_amount_color ) ) {
            $current_price_html = '<span class="flexmior-current-amount">' . $current_price_html . '</span>';
        }
        if ( ! empty( $remaining_amount_color ) ) {
            $remaining_price_html = '<span class="flexmior-remaining-amount">' . $remaining_price_html . '</span>';
        }
        
        // Заменяме плейсхолдърите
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
        
        $today = gmdate( 'Y-m-d' );
        if ( ! isset( $analytics[ $today ] ) ) {
            $analytics[ $today ] = 0;
        }
        
        $analytics[ $today ]++;
        
        // Запазваме само последните 30 дни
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
        $remaining = max( 0, $minimum - $cart_total );
        
        $message = $this->process_message_shortcodes( 
            $this->get_custom_message_text(), 
            $minimum, 
            $cart_total, 
            $remaining 
        );
        
        $styles = $this->get_custom_styles();
        // Разрешаваме inline стилове за цветовете на плейсхолдърите и всички тагове от wc_price()
        // Използваме wp_kses_post() като база и добавяме допълнителни разрешения
        $allowed_html = wp_kses_allowed_html( 'post' );
        // Добавяме разрешение за style атрибута в span таговете
        if ( ! isset( $allowed_html['span'] ) ) {
            $allowed_html['span'] = array();
        }
        $allowed_html['span']['style'] = array();
        $allowed_html['span']['class'] = array();
        $allowed_html['bdi'] = array();
        $message_safe = wp_kses( $message, $allowed_html );
        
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
        return (bool) get_option( 'flexmior_min_order_enabled', 0 );
    }


    /**
     * Класически Checkout (shortcode) валидация
     */
    public function classic_checkout_validation() {
        if ( ! $this->is_enabled() || ! $this->is_cart_valid() ) {
            return;
        }

        $minimum = $this->get_minimum_amount();
        $cart_total = $this->get_cart_total();
        
        if ( $minimum > 0 && $cart_total < $minimum ) {
            $remaining = $minimum - $cart_total;
            $message = $this->process_message_shortcodes( 
                $this->get_custom_message_text(), 
                $minimum, 
                $cart_total, 
                $remaining 
            );
            
            // Разрешаваме inline стилове за цветовете на плейсхолдърите
            $allowed_html = wp_kses_allowed_html( 'post' );
            if ( ! isset( $allowed_html['span'] ) ) {
                $allowed_html['span'] = array();
            }
            $allowed_html['span']['style'] = array();
            $allowed_html['span']['class'] = array();
            $allowed_html['bdi'] = array();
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

        $minimum = $this->get_minimum_amount();
        $cart_total = $this->get_cart_total();
        
        if ( $minimum > 0 && $cart_total < $minimum ) {
            $remaining = $minimum - $cart_total;
            $message = $this->process_message_shortcodes( 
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

        $minimum = $this->get_minimum_amount();
        $cart_total = $this->get_cart_total();
        
        if ( $minimum > 0 && $cart_total < $minimum ) {
            $this->log_checkout_attempt( $cart_total, $minimum );
            
            $remaining = $minimum - $cart_total;
            $message = $this->process_message_shortcodes( 
                $this->get_custom_message_text(), 
                $minimum, 
                $cart_total, 
                $remaining 
            );
            
            // Разрешаваме inline стилове за цветовете на плейсхолдърите
            $allowed_html = wp_kses_allowed_html( 'post' );
            if ( ! isset( $allowed_html['span'] ) ) {
                $allowed_html['span'] = array();
            }
            $allowed_html['span']['style'] = array();
            $allowed_html['span']['class'] = array();
            $allowed_html['bdi'] = array();
            $errors->add( 'min_order_amount', wp_kses( $message, $allowed_html ) );
            // Разрешаваме inline стилове за цветовете на плейсхолдърите
            $allowed_html = wp_kses_allowed_html( 'post' );
            if ( ! isset( $allowed_html['span'] ) ) {
                $allowed_html['span'] = array();
            }
            $allowed_html['span']['style'] = array();
            $allowed_html['span']['class'] = array();
            $allowed_html['bdi'] = array();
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

        $minimum = $this->get_minimum_amount();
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
        // Проверяваме дали вече има съобщение на страницата
        if ( $this->has_warning_displayed() || ! $this->is_enabled() || ! $this->is_cart_valid() ) {
            return;
        }

        $minimum = $this->get_minimum_amount();
        $cart_total = $this->get_cart_total();
        
        if ( $minimum > 0 && $cart_total < $minimum ) {
            $remaining = $minimum - $cart_total;
            $message = $this->process_message_shortcodes( 
                $this->get_custom_message_text(), 
                $minimum, 
                $cart_total, 
                $remaining 
            );
            
            $styles = $this->get_custom_styles();
            $inline_styles = $styles ? esc_attr( $styles ) . ' display: block !important; position: relative !important; z-index: 9999 !important;' : 'display: block !important; position: relative !important; z-index: 9999 !important;';
            
            // Разрешаваме inline стилове за цветовете на плейсхолдърите и всички тагове от wc_price()
            // Използваме wp_kses_post() като база и добавяме допълнителни разрешения
            $allowed_html = wp_kses_allowed_html( 'post' );
            // Добавяме разрешение за style атрибута в span таговете
            if ( ! isset( $allowed_html['span'] ) ) {
                $allowed_html['span'] = array();
            }
            $allowed_html['span']['style'] = array();
            $allowed_html['span']['class'] = array();
            $allowed_html['bdi'] = array();
            $message_safe = wp_kses( $message, $allowed_html );
            
            echo '<div class="woocommerce-error flexible-minimum-order-checkout-warning" style="' . esc_attr( $inline_styles ) . '">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped with wp_kses()
            echo $message_safe;
            echo '</div>';
            
            // Маркираме че съобщението е показано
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
        $warning_displayed = true;
    }


    /**
     * Показва съобщение в кошницата
     */
    public function display_cart_notice() {
        if ( ! $this->is_enabled() || ! $this->is_cart_valid() || ! $this->should_display_in_cart() ) {
            return;
        }

        // Проверяваме дали е WooCommerce Blocks - ако е, не показваме тук, защото JavaScript версията ще го покаже
        // Използваме множество проверки за да сме сигурни
        $is_blocks = false;
        
        // Проверка 1: has_block() за cart/checkout блокове (проверяваме в текущия пост и в шаблоните)
        if ( has_block( 'woocommerce/checkout' ) || has_block( 'woocommerce/cart' ) ) {
            $is_blocks = true;
        }
        
        // Проверка 2: WooCommerce Blocks функции
        if ( function_exists( 'is_wc_blocks_checkout' ) && is_wc_blocks_checkout() ) {
            $is_blocks = true;
        }
        if ( function_exists( 'is_wc_blocks_cart' ) && is_wc_blocks_cart() ) {
            $is_blocks = true;
        }
        
        if ( $is_blocks ) {
            // Не показваме тук, защото JavaScript версията ще го покаже
            return;
        }

        // Проверяваме дали вече е показано съобщение от интеграция
        if ( Flexmior_Integration_Manager::has_warning_displayed() ) {
            return;
        }

        $minimum = $this->get_minimum_amount();
        $cart_total = $this->get_cart_total();
        
        if ( $minimum > 0 && $cart_total < $minimum ) {
            $remaining = $minimum - $cart_total;
            $message = $this->process_message_shortcodes( 
                $this->get_custom_message_text(), 
                $minimum, 
                $cart_total, 
                $remaining 
            );
            
            $styles = $this->get_custom_styles();
            $inline_styles = $styles ? esc_attr( $styles ) : '';
            
            // Разрешаваме inline стилове за цветовете на плейсхолдърите и всички тагове от wc_price()
            // Използваме wp_kses_post() като база и добавяме допълнителни разрешения
            $allowed_html = wp_kses_allowed_html( 'post' );
            // Добавяме разрешение за style атрибута в span таговете
            if ( ! isset( $allowed_html['span'] ) ) {
                $allowed_html['span'] = array();
            }
            $allowed_html['span']['style'] = array();
            $allowed_html['span']['class'] = array();
            $allowed_html['bdi'] = array();
            $message_safe = wp_kses( $message, $allowed_html );
            
            // Добавяме data атрибут за да може JavaScript да идентифицира и премахне това съобщение ако има Blocks версия
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped with wp_kses()
            echo '<div class="woocommerce-info flexible-minimum-order-cart-notice flexmior-php-notice"' . ( $inline_styles ? ' style="' . esc_attr( $inline_styles ) . '"' : '' ) . ' data-flexmior-source="php">' . $message_safe . '</div>';
            
            // Добавяме JavaScript който веднага премахва това съобщение ако има Blocks версия
            echo '<script type="text/javascript">';
            echo '(function() {';
            echo 'if (document.querySelector(".flexmior-blocks-warning")) {';
            echo 'var phpNotice = document.querySelector(".flexmior-php-notice");';
            echo 'if (phpNotice) { phpNotice.remove(); }';
            echo '}';
            echo '})();';
            echo '</script>';
        }
    }

    /**
     * Зареждане на frontend стилове – само на WooCommerce страници (cart, checkout, shop, product)
     */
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
     * Инжектира CSS променливи за цветовете на плейсхолдърите в <head>
     */
    public function inject_color_css_variables() {
        if ( ! function_exists( 'is_cart' ) || ! function_exists( 'is_checkout' ) ) {
            return;
        }
        if ( ! is_cart() && ! is_checkout() && ! is_shop() && ! is_product() ) {
            return;
        }
        $minimum_amount_color = get_option( 'flexmior_minimum_amount_color', '' );
        $current_amount_color = get_option( 'flexmior_current_amount_color', '' );
        $remaining_amount_color = get_option( 'flexmior_remaining_amount_color', '' );
        if ( empty( $minimum_amount_color ) && empty( $current_amount_color ) && empty( $remaining_amount_color ) ) {
            return;
        }
        
        echo '<style id="flexmior-color-variables">';
        echo ':root {';
        
        if ( ! empty( $minimum_amount_color ) ) {
            echo '--flexmior-minimum-amount-color: ' . esc_attr( $minimum_amount_color ) . ';';
        }
        
        if ( ! empty( $current_amount_color ) ) {
            echo '--flexmior-current-amount-color: ' . esc_attr( $current_amount_color ) . ';';
        }
        
        if ( ! empty( $remaining_amount_color ) ) {
            echo '--flexmior-remaining-amount-color: ' . esc_attr( $remaining_amount_color ) . ';';
        }
        
        echo '}';
        echo '</style>';
    }


    /**
     * Зареждане на админ стилове и скриптове
     */
    public function admin_scripts( $hook ) {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $page   = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $match  = false;

        // Check for main menu page (About us)
        if ( 'toplevel_page_flexible-minimum-order-about' === $hook ) {
            $match = true;
        }
        
        // Check for Order Progress submenu page
        if ( 'flexible-minimum-order_page_flexmior-order-progress' === $hook ) {
            $match = true;
        }
        
        // Check for page parameter
        if (
            'flexible-minimum-order-about' === $page
            || 'flexible-minimum-order-settings' === $page
            || 'flexmior-minimum-order-settings' === $page
            || 'flexmior-order-progress' === $page
            || 'flexmior-product-links' === $page
            || 'flexmior-auto-add-product' === $page
            || 'flexmior-url-transliteration' === $page
            || 'flexmior-redirect' === $page
            || 'flexmior-checkout-field-editor' === $page
            || 'flexible-minimum-order-size-chart' === $page
            || 'flexible-minimum-order-product-generator' === $page
            || 'flexible-minimum-order-bulk-edit' === $page
        ) {
            $match = true;
        }

        // Check if current screen ID contains our plugin slug
        if ( $screen && isset( $screen->id ) && false !== strpos( (string) $screen->id, 'flexible-minimum-order' ) ) {
            $match = true;
        }

        // Check for Minimum Order page
        if ( 'flexible-minimum-order_page_flexmior-minimum-order-settings' === $hook ) {
            $match = true;
        }

        // Check for General Functions page
        if ( 'toplevel_page_flexible-minimum-order-settings' === $hook ) {
            $match = true;
        }

        // Check for Product Links page
        if ( 'flexible-minimum-order_page_flexmior-product-links' === $hook ) {
            $match = true;
        }

        // Check for Auto Add Product page
        if ( 'flexible-minimum-order_page_flexmior-auto-add-product' === $hook ) {
            $match = true;
        }

        // Check for Redirect page
        if ( 'flexible-minimum-order_page_flexmior-redirect' === $hook ) {
            $match = true;
        }

        // Check for Checkout Field Editor page
        if ( 'flexible-minimum-order_page_flexmior-checkout-field-editor' === $hook ) {
            $match = true;
        }

        // Check for URL Transliteration page
        if ( 'flexible-minimum-order_page_flexmior-url-transliteration' === $hook ) {
            $match = true;
        }

        // Check for products list page (to show copy link action)
        if ( $screen && isset( $screen->id ) && 'edit-product' === $screen->id ) {
            $match = true;
        }

        if ( $match ) {
            wp_enqueue_style( 'fmo-admin-style', FLEXMIOR_PLUGIN_URL . 'assets/admin.css', array(), FLEXMIOR_VERSION );
            // Зареждаме jQuery UI sortable за drag and drop функционалност
            wp_enqueue_script( 'jquery-ui-sortable' );
            
            wp_enqueue_script( 'fmo-admin-script', FLEXMIOR_PLUGIN_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), FLEXMIOR_VERSION, true );
            
            // Подготвяме данни за локализация
            $localize_data = array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'flexmior-ajax-nonce' ),
                'strings' => array(
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    'loading'    => __( 'Loading...', 'flexible-minimum-order' ),
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    'error'      => __( 'Error loading variations', 'flexible-minimum-order' ),
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    'copied'     => __( 'Copied!', 'flexible-minimum-order' ),
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    'copyFailed' => __( 'Failed to copy link. Please copy manually.', 'flexible-minimum-order' ),
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    'discountPercent' => __( 'Enter the discount percentage (e.g., 10 for 10% discount).', 'flexible-minimum-order' ),
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    'discountFixed' => __( 'Enter the fixed discount amount (e.g., 5.00).', 'flexible-minimum-order' ),
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    'discountPrice' => __( 'Enter the specific price for the product (e.g., 20.00).', 'flexible-minimum-order' ),
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    'selectProduct' => __( '-- Select Product --', 'flexible-minimum-order' ),
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    'remove' => __( 'Remove', 'flexible-minimum-order' ),
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    'discountTypePercent' => __( 'Percentage (%)', 'flexible-minimum-order' ),
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    'discountTypeFixed' => __( 'Fixed Amount', 'flexible-minimum-order' ),
                    // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    'discountTypePrice' => __( 'Set Price', 'flexible-minimum-order' ),
                ),
            );
            
            // Ако сме на Auto Add Product страницата, добавяме продуктите (лимит 500 за производителност)
            if ( 'flexible-minimum-order_page_flexmior-auto-add-product' === $hook && class_exists( 'WooCommerce' ) ) {
                $products = wc_get_products( array(
                    'limit'   => 500,
                    'status'  => 'publish',
                    'orderby' => 'title',
                    'order'   => 'ASC',
                ) );
                
                $products_data = array();
                foreach ( $products as $product ) {
                    $products_data[] = array(
                        'id'   => $product->get_id(),
                        'name' => $product->get_name(),
                    );
                }
                $localize_data['allProducts'] = $products_data;
            }
            
            // Локализираме скрипта с AJAX данни
            wp_localize_script( 'fmo-admin-script', 'flexmiorAdmin', $localize_data );
            
            // Зареждаме order-progress.js само на Order Progress страницата
            if ( 'flexmior-order-progress' === $page ) {
                wp_enqueue_script( 'fmo-order-progress-script', FLEXMIOR_PLUGIN_URL . 'assets/order-progress.js', array( 'jquery' ), FLEXMIOR_VERSION, true );
            }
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
        // Проверяваме дали функционалността е активирана
        $product_links_enabled = get_option( 'flexmior_product_links_enabled', 1 );
        if ( ! $product_links_enabled ) {
            return;
        }

        // Проверяваме дали има параметри за директна checkout
        // Public shareable links, nonce not required
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public shareable links
        if ( ! isset( $_GET['flexmior_add_to_cart'] ) || ! isset( $_GET['flexmior_redirect'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return;
        }

        // Проверяваме дали WooCommerce е активен
        if ( ! function_exists( 'WC' ) || ! WC() ) {
            return;
        }

        // Public shareable links, nonce not required
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public shareable links
        $product_id = isset( $_GET['flexmior_add_to_cart'] ) ? intval( wp_unslash( $_GET['flexmior_add_to_cart'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Public shareable links
        $redirect_type = isset( $_GET['flexmior_redirect'] ) ? sanitize_text_field( wp_unslash( $_GET['flexmior_redirect'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        // Валидираме продукта
        $product = wc_get_product( $product_id );
        if ( ! $product || ! $product->is_purchasable() ) {
            return;
        }

        // Добавяме продукта в кошницата
        // Public shareable links, nonce not required
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public shareable links
        $quantity = isset( $_GET['quantity'] ) ? intval( wp_unslash( $_GET['quantity'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $quantity = max( 1, $quantity );

        // Проверяваме дали продуктът е вариация
        if ( $product->is_type( 'variable' ) ) {
            // За вариации трябва да имаме variation_id
            // Public shareable links, nonce not required
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public shareable links
            if ( isset( $_GET['variation_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public shareable links
                $variation_id = intval( wp_unslash( $_GET['variation_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $variation = wc_get_product( $variation_id );
                if ( $variation && $variation->is_purchasable() ) {
                    WC()->cart->add_to_cart( $variation_id, $quantity );
                }
            }
        } else {
            // Обикновен продукт
            WC()->cart->add_to_cart( $product_id, $quantity );
        }

        // Пренасочваме към checkout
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
        // Проверяваме дали функционалността е активирана
        $product_links_enabled = get_option( 'flexmior_product_links_enabled', 1 );
        if ( ! $product_links_enabled ) {
            return $actions;
        }

        // Проверяваме дали е WooCommerce продукт
        if ( $post->post_type !== 'product' ) {
            return $actions;
        }

        // Проверяваме дали продуктът е публикуван
        if ( $post->post_status !== 'publish' ) {
            return $actions;
        }

        // Проверяваме дали продуктът е variable
        $product = wc_get_product( $post->ID );
        $is_variable = $product && $product->is_type( 'variable' );
        
        // Генерираме линка (за variable продукти ще се генерира след избор на вариация)
        $checkout_link = $is_variable ? '' : $this->generate_direct_checkout_link( $post->ID );
        
        // Добавяме action link с икона
        $class = $is_variable ? 'flexmior-copy-checkout-link flexmior-variable-product' : 'flexmior-copy-checkout-link';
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
        $args = array(
            'flexmior_add_to_cart' => $product_id,
            'flexmior_redirect'    => 'checkout',
        );
        
        // Ако има вариация, добавяме я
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

        $variations = array();
        $variation_ids = $product->get_children();
        
        foreach ( $variation_ids as $variation_id ) {
            $variation = wc_get_product( $variation_id );
            if ( $variation && $variation->is_purchasable() ) {
                $variation_name = $variation->get_name();
                $variation_price = $variation->get_price();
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

        wp_send_json_success( array(
            'product_name' => $product->get_name(),
            'variations'   => $variations,
        ) );
    }

    /**
     * Проверява и добавя автоматично продукти в количката при достигната сума
     */
    public function maybe_auto_add_product() {
        // Защита срещу безкраен цикъл
        static $processing = false;
        if ( $processing ) {
            return;
        }
        $processing = true;

        // Проверяваме дали функционалността е активирана
        $auto_add_enabled = get_option( 'flexmior_auto_add_enabled', 0 );
        if ( ! $auto_add_enabled ) {
            $processing = false;
            return;
        }

        // Проверяваме дали WooCommerce е активен
        if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
            $processing = false;
            return;
        }

        // Вземаме настройките за множество продукти
        $auto_add_products = get_option( 'flexmior_auto_add_products', array() );
        $remove_below = get_option( 'flexmior_auto_add_remove_below', 0 );

        // Миграция от стари настройки (за обратна съвместимост)
        if ( empty( $auto_add_products ) ) {
            $old_product_id = get_option( 'flexmior_auto_add_product_id', 0 );
            $old_threshold = get_option( 'flexmior_auto_add_threshold', 0 );
            if ( $old_product_id > 0 && $old_threshold > 0 ) {
                $auto_add_products = array(
                    array(
                        'product_id'    => $old_product_id,
                        'threshold'     => $old_threshold,
                        'discount_type' => get_option( 'flexmior_auto_add_discount_type', 'percent' ),
                        'discount_value' => get_option( 'flexmior_auto_add_discount_value', 0 ),
                    ),
                );
            }
        }

        if ( empty( $auto_add_products ) ) {
            $processing = false;
            return;
        }

        // Създаваме списък с ID-та на автоматично добавените продукти (без product_id = 0)
        $auto_add_product_ids = array();
        foreach ( $auto_add_products as $product_data ) {
            $product_id = intval( $product_data['product_id'] );
            if ( $product_id > 0 ) {
                $auto_add_product_ids[] = $product_id;
            }
        }

        // Изчисляваме текущата сума в количката (без автоматично добавените продукти)
        $cart_total = 0;
        foreach ( WC()->cart->get_cart() as $cart_item ) {
            $cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
            // Пропускаме автоматично добавените продукти при изчисляване на сумата
            if ( ! in_array( $cart_product_id, $auto_add_product_ids, true ) ) {
                $cart_total += floatval( $cart_item['line_subtotal'] );
            }
        }

        // Обработваме всеки продукт или отстъпка
        foreach ( $auto_add_products as $product_data ) {
            $product_id = intval( $product_data['product_id'] );
            $threshold = floatval( $product_data['threshold'] );

            // Пропускаме ако няма threshold
            if ( $threshold <= 0 ) {
                continue;
            }

            // Ако product_id = 0, това е "Discount Only" - пропускаме добавянето на продукт
            if ( $product_id === 0 ) {
                // За "Discount Only" не добавяме продукт, само отстъпката ще се приложи в apply_auto_add_product_discount()
                continue;
            }

            // Проверяваме дали продуктът съществува
            $product = wc_get_product( $product_id );
            if ( ! $product || ! $product->is_purchasable() ) {
                continue;
            }

            // Проверяваме дали продуктът вече е в количката
            $cart_item_key = $this->find_cart_item_key( $product_id );

            // Ако продуктът е в количката
            if ( $cart_item_key !== false ) {
                // Проверяваме дали трябва да го премахнем (ако сумата е под threshold и опцията е активирана)
                if ( $remove_below && $cart_total < $threshold ) {
                    WC()->cart->remove_cart_item( $cart_item_key );
                }
                continue;
            }

            // Ако продуктът не е в количката, проверяваме дали трябва да го добавим
            if ( $cart_total >= $threshold ) {
                // Добавяме продукта в количката
                $quantity = 1;
                if ( $product->is_type( 'variable' ) ) {
                    // За вариации трябва да вземем първата налична вариация
                    $variations = $product->get_available_variations();
                    if ( ! empty( $variations ) ) {
                        $variation_id = $variations[0]['variation_id'];
                        WC()->cart->add_to_cart( $product_id, $quantity, $variation_id );
                    }
                } else {
                    WC()->cart->add_to_cart( $product_id, $quantity );
                }
            }
        }

        $processing = false;
    }

    /**
     * Намира cart item key за даден продукт
     */
    private function find_cart_item_key( $product_id ) {
        if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
            return false;
        }

        foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
            $cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
            if ( $cart_product_id == $product_id ) {
                return $cart_item_key;
            }
        }

        return false;
    }

    /**
     * Скрива продуктите от магазина ако е настроено
     */
    public function hide_auto_add_product_from_shop( $visible, $product_id ) {
        // Проверяваме дали функционалността е активирана
        $auto_add_enabled = get_option( 'flexmior_auto_add_enabled', 0 );
        $auto_add_hide_product = get_option( 'flexmior_auto_add_hide_product', 0 );
        
        if ( ! $auto_add_enabled || ! $auto_add_hide_product ) {
            return $visible;
        }

        // Вземаме списъка с продукти за автоматично добавяне
        $auto_add_products = get_option( 'flexmior_auto_add_products', array() );
        
        // Миграция от стари настройки
        if ( empty( $auto_add_products ) ) {
            $old_product_id = get_option( 'flexmior_auto_add_product_id', 0 );
            if ( $old_product_id > 0 ) {
                $auto_add_products = array( array( 'product_id' => $old_product_id ) );
            }
        }

        // Проверяваме дали това е продукт за автоматично добавяне
        foreach ( $auto_add_products as $product_data ) {
            $auto_add_product_id = intval( $product_data['product_id'] );
            if ( $product_id == $auto_add_product_id ) {
                // Скриваме продукта от магазина, но го показваме в количката
                if ( is_cart() || is_checkout() ) {
                    return true; // Показваме в количката и checkout
                }
                return false; // Скриваме от shop, category, search страници
            }
        }

        return $visible;
    }

    /**
     * Изключва продуктите от заявките (shop, category, search)
     */
    public function exclude_auto_add_product_from_queries( $query ) {
        // Проверяваме дали функционалността е активирана
        $auto_add_enabled = get_option( 'flexmior_auto_add_enabled', 0 );
        $auto_add_hide_product = get_option( 'flexmior_auto_add_hide_product', 0 );
        
        if ( ! $auto_add_enabled || ! $auto_add_hide_product ) {
            return;
        }

        // Проверяваме дали това е WooCommerce заявка
        if ( ! $query->is_main_query() || is_admin() ) {
            return;
        }

        // Проверяваме дали сме на shop, category или search страница
        if ( ! ( is_shop() || is_product_category() || is_product_tag() || is_search() ) ) {
            return;
        }

        // Вземаме списъка с продукти за автоматично добавяне
        $auto_add_products = get_option( 'flexmior_auto_add_products', array() );
        
        // Миграция от стари настройки
        if ( empty( $auto_add_products ) ) {
            $old_product_id = get_option( 'flexmior_auto_add_product_id', 0 );
            if ( $old_product_id > 0 ) {
                $auto_add_products = array( array( 'product_id' => $old_product_id ) );
            }
        }

        if ( empty( $auto_add_products ) ) {
            return;
        }

        // Събираме ID-та на продуктите
        $product_ids = array();
        foreach ( $auto_add_products as $product_data ) {
            $product_id = intval( $product_data['product_id'] );
            if ( $product_id > 0 ) {
                $product_ids[] = $product_id;
            }
        }

        if ( empty( $product_ids ) ) {
            return;
        }

        // Изключваме продуктите от заявката
        $post__not_in = $query->get( 'post__not_in' );
        if ( ! is_array( $post__not_in ) ) {
            $post__not_in = array();
        }
        $post__not_in = array_merge( $post__not_in, $product_ids );
        $query->set( 'post__not_in', $post__not_in );
    }

    /**
     * Прилага отстъпка за автоматично добавените продукти (само ако сумата е над threshold)
     * Използва cart item meta за да избегне конфликти с други плъгини
     */
    public function apply_auto_add_product_discount( $cart ) {
        // Защита срещу множествено извикване
        static $processing = false;
        if ( $processing ) {
            return;
        }
        $processing = true;

        // Проверяваме дали функционалността е активирана
        $auto_add_enabled = get_option( 'flexmior_auto_add_enabled', 0 );
        
        if ( ! $auto_add_enabled ) {
            $processing = false;
            return;
        }

        // Проверяваме дали WooCommerce е активен
        if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
            $processing = false;
            return;
        }

        // Вземаме настройките за множество продукти
        $auto_add_products = get_option( 'flexmior_auto_add_products', array() );

        // Миграция от стари настройки (за обратна съвместимост)
        if ( empty( $auto_add_products ) ) {
            $old_product_id = get_option( 'flexmior_auto_add_product_id', 0 );
            $old_threshold = get_option( 'flexmior_auto_add_threshold', 0 );
            $old_discount_type = get_option( 'flexmior_auto_add_discount_type', 'percent' );
            $old_discount_value = get_option( 'flexmior_auto_add_discount_value', 0 );
            
            if ( $old_product_id > 0 && $old_threshold > 0 && $old_discount_value > 0 ) {
                $auto_add_products = array(
                    array(
                        'product_id'    => $old_product_id,
                        'threshold'     => $old_threshold,
                        'discount_type' => $old_discount_type,
                        'discount_value' => $old_discount_value,
                    ),
                );
            }
        }

        if ( empty( $auto_add_products ) ) {
            $processing = false;
            return;
        }

        // Създаваме мап на продуктите с техните настройки
        $products_map = array();
        $auto_add_product_ids = array();
        $discount_only_rules = array(); // Правила за "Discount Only" (product_id = 0)
        
        foreach ( $auto_add_products as $product_data ) {
            $product_id = intval( $product_data['product_id'] );
            if ( $product_id > 0 ) {
                $products_map[ $product_id ] = $product_data;
                $auto_add_product_ids[] = $product_id;
            } elseif ( $product_id === 0 ) {
                // Това е "Discount Only" правило
                $discount_only_rules[] = $product_data;
            }
        }

        // Изчисляваме текущата сума в количката (без автоматично добавените продукти)
        $cart_total = 0;
        foreach ( $cart->get_cart() as $cart_item ) {
            $cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
            // Пропускаме автоматично добавените продукти при изчисляване на сумата
            if ( ! in_array( $cart_product_id, $auto_add_product_ids, true ) ) {
                $cart_total += floatval( $cart_item['line_subtotal'] );
            }
        }

        // Прилагаме глобални отстъпки ("Discount Only") върху цялата количка
        if ( ! empty( $discount_only_rules ) ) {
            // Намираме най-високото правило което е приложимо (най-висок threshold който е достигнат)
            $applicable_discount_rule = null;
            foreach ( $discount_only_rules as $rule ) {
                $threshold = floatval( $rule['threshold'] );
                $discount_value = floatval( $rule['discount_value'] );
                
                if ( $cart_total >= $threshold && $discount_value > 0 ) {
                    if ( $applicable_discount_rule === null || $threshold > floatval( $applicable_discount_rule['threshold'] ) ) {
                        $applicable_discount_rule = $rule;
                    }
                }
            }
            
            // Прилагаме глобалната отстъпка върху всички продукти в количката (без автоматично добавените)
            if ( $applicable_discount_rule !== null ) {
                $discount_type = isset( $applicable_discount_rule['discount_type'] ) ? $applicable_discount_rule['discount_type'] : 'percent';
                $discount_value = floatval( $applicable_discount_rule['discount_value'] );
                
                foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
                    $cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
                    
                    // Пропускаме автоматично добавените продукти
                    if ( in_array( $cart_product_id, $auto_add_product_ids, true ) ) {
                        continue;
                    }
                    
                    // Вземаме оригиналната цена
                    if ( ! isset( $cart_item['flexmior_global_discount_original_price'] ) ) {
                        $original_price = floatval( $cart_item['data']->get_price() );
                        $cart->cart_contents[ $cart_item_key ]['flexmior_global_discount_original_price'] = $original_price;
                    } else {
                        $original_price = floatval( $cart_item['flexmior_global_discount_original_price'] );
                    }
                    
                    // Прилагаме отстъпката
                    $discounted_price = $original_price;
                    
                    if ( $discount_type === 'percent' ) {
                        $discount_amount = ( $original_price * $discount_value ) / 100;
                        $discounted_price = max( 0, $original_price - $discount_amount );
                    } elseif ( $discount_type === 'fixed' ) {
                        $discounted_price = max( 0, $original_price - $discount_value );
                    }
                    // За "price" тип не прилагаме при глобална отстъпка
                    
                    // Запазваме отстъпката
                    $cart->cart_contents[ $cart_item_key ]['flexmior_global_discount_applied'] = true;
                    $cart->cart_contents[ $cart_item_key ]['flexmior_global_discounted_price'] = $discounted_price;
                    
                    // Прилагаме отстъпката
                    $cart_item['data']->set_price( $discounted_price );
                }
            } else {
                // Премахваме глобалните отстъпки ако не са приложими
                foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
                    if ( isset( $cart_item['flexmior_global_discount_applied'] ) && $cart_item['flexmior_global_discount_applied'] ) {
                        if ( isset( $cart_item['flexmior_global_discount_original_price'] ) ) {
                            $original_price = floatval( $cart_item['flexmior_global_discount_original_price'] );
                            $cart_item['data']->set_price( $original_price );
                            unset( $cart->cart_contents[ $cart_item_key ]['flexmior_global_discount_applied'] );
                            unset( $cart->cart_contents[ $cart_item_key ]['flexmior_global_discounted_price'] );
                        }
                    }
                }
            }
        } else {
            // Премахваме глобалните отстъпки ако няма правила
            foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
                if ( isset( $cart_item['flexmior_global_discount_applied'] ) && $cart_item['flexmior_global_discount_applied'] ) {
                    if ( isset( $cart_item['flexmior_global_discount_original_price'] ) ) {
                        $original_price = floatval( $cart_item['flexmior_global_discount_original_price'] );
                        $cart_item['data']->set_price( $original_price );
                        unset( $cart->cart_contents[ $cart_item_key ]['flexmior_global_discount_applied'] );
                        unset( $cart->cart_contents[ $cart_item_key ]['flexmior_global_discounted_price'] );
                        unset( $cart->cart_contents[ $cart_item_key ]['flexmior_global_discount_original_price'] );
                    }
                }
            }
        }

        // Ако няма продукти за обработка, излизаме
        if ( empty( $products_map ) ) {
            $processing = false;
            return;
        }

        // Прилагаме отстъпка за всеки продукт САМО ако сумата е над неговия threshold
        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            $cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
            
            // Проверяваме дали това е автоматично добавен продукт
            if ( ! isset( $products_map[ $cart_product_id ] ) ) {
                continue;
            }

            $product_data = $products_map[ $cart_product_id ];
            $threshold = floatval( $product_data['threshold'] );
            $discount_type = isset( $product_data['discount_type'] ) ? $product_data['discount_type'] : 'percent';
            $discount_value = floatval( $product_data['discount_value'] );

            // Ако няма отстъпка, пропускаме
            if ( $discount_value <= 0 ) {
                continue;
            }

            // Вземаме оригиналната цена от продукта
            $product = wc_get_product( $cart_product_id );
            if ( ! $product ) {
                continue;
            }
            
            $original_price = floatval( $product->get_price() );
            
            // Запазваме оригиналната цена в cart item meta (за защита срещу презаписване)
            if ( ! isset( $cart_item['flexmior_original_price'] ) ) {
                $cart->cart_contents[ $cart_item_key ]['flexmior_original_price'] = $original_price;
            } else {
                // Използваме запазената оригинална цена
                $original_price = floatval( $cart_item['flexmior_original_price'] );
            }
            
            if ( $cart_total >= $threshold ) {
                // Прилагаме отстъпка
                $discounted_price = $original_price;
                
                if ( $discount_type === 'percent' ) {
                    // Процентна отстъпка
                    $discount_amount = ( $original_price * $discount_value ) / 100;
                    $discounted_price = max( 0, $original_price - $discount_amount );
                } elseif ( $discount_type === 'fixed' ) {
                    // Фиксирана отстъпка
                    $discounted_price = max( 0, $original_price - $discount_value );
                } elseif ( $discount_type === 'price' ) {
                    // Директна цена
                    $discounted_price = max( 0, $discount_value );
                }
                
                // Запазваме отстъпката в cart item meta
                $cart->cart_contents[ $cart_item_key ]['flexmior_discount_applied'] = true;
                $cart->cart_contents[ $cart_item_key ]['flexmior_discounted_price'] = $discounted_price;
                
                // Прилагаме отстъпката само ако цената не е променена от друг плъгин
                $current_price = floatval( $cart_item['data']->get_price() );
                if ( abs( $current_price - $original_price ) < 0.01 ) {
                    // Цената не е променена от друг плъгин, можем да приложим отстъпката
                    $cart_item['data']->set_price( $discounted_price );
                }
            } else {
                // Премахваме отстъпката (връщаме оригиналната цена)
                $cart->cart_contents[ $cart_item_key ]['flexmior_discount_applied'] = false;
                unset( $cart->cart_contents[ $cart_item_key ]['flexmior_discounted_price'] );
                
                // Връщаме оригиналната цена само ако не е променена от друг плъгин
                $current_price = floatval( $cart_item['data']->get_price() );
                if ( isset( $cart_item['flexmior_discounted_price'] ) && abs( $current_price - floatval( $cart_item['flexmior_discounted_price'] ) ) < 0.01 ) {
                    // Текущата цена е нашата отстъпка, можем да я върнем
                    $cart_item['data']->set_price( $original_price );
                }
            }
        }

        $processing = false;
    }

    /**
     * Показва отстъпката в цената (за съвместимост с валутни плъгини)
     */
    public function display_auto_add_product_discount_price( $price, $cart_item, $cart_item_key ) {
        // Проверяваме дали има приложена отстъпка
        if ( ! isset( $cart_item['flexmior_discount_applied'] ) || ! $cart_item['flexmior_discount_applied'] ) {
            return $price;
        }

        if ( ! isset( $cart_item['flexmior_discounted_price'] ) ) {
            return $price;
        }

        // Показваме отстъпката
        $discounted_price = floatval( $cart_item['flexmior_discounted_price'] );
        return wc_price( $discounted_price );
    }

    /**
     * Показва отстъпката в subtotal (за съвместимост с валутни плъгини)
     */
    public function display_auto_add_product_discount_subtotal( $subtotal, $cart_item, $cart_item_key ) {
        // Проверяваме дали има приложена отстъпка
        if ( ! isset( $cart_item['flexmior_discount_applied'] ) || ! $cart_item['flexmior_discount_applied'] ) {
            return $subtotal;
        }

        if ( ! isset( $cart_item['flexmior_discounted_price'] ) ) {
            return $subtotal;
        }

        // Показваме отстъпката
        $discounted_price = floatval( $cart_item['flexmior_discounted_price'] );
        $quantity = intval( $cart_item['quantity'] );
        $total = $discounted_price * $quantity;
        
        return wc_price( $total );
    }

    /**
     * Показва визуално съобщение за приложената отстъпка в количката и checkout
     */
    public function display_discount_notice() {
        // Проверяваме дали функционалността е активирана
        $auto_add_enabled = get_option( 'flexmior_auto_add_enabled', 0 );
        if ( ! $auto_add_enabled ) {
            return;
        }

        // Проверяваме дали WooCommerce е активен
        if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart || WC()->cart->is_empty() ) {
            return;
        }

        // Вземаме настройките за множество продукти
        $auto_add_products = get_option( 'flexmior_auto_add_products', array() );
        if ( empty( $auto_add_products ) ) {
            return;
        }

        // Проверяваме за глобална отстъпка ("Discount Only")
        $discount_only_rules = array();
        $auto_add_product_ids = array();
        foreach ( $auto_add_products as $product_data ) {
            $product_id = intval( $product_data['product_id'] );
            if ( $product_id === 0 ) {
                $discount_only_rules[] = $product_data;
            } elseif ( $product_id > 0 ) {
                $auto_add_product_ids[] = $product_id;
            }
        }

        // Изчисляваме текущата сума в количката (без автоматично добавените продукти)
        $cart_total = 0;
        foreach ( WC()->cart->get_cart() as $cart_item ) {
            $cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
            if ( ! in_array( $cart_product_id, $auto_add_product_ids, true ) ) {
                $cart_total += floatval( $cart_item['line_subtotal'] );
            }
        }

        $discount_message = '';
        $discount_type = '';
        $discount_value = 0;

        // Проверяваме за глобална отстъпка
        if ( ! empty( $discount_only_rules ) ) {
            $applicable_discount_rule = null;
            foreach ( $discount_only_rules as $rule ) {
                $threshold = floatval( $rule['threshold'] );
                $discount_val = floatval( $rule['discount_value'] );
                
                if ( $cart_total >= $threshold && $discount_val > 0 ) {
                    if ( $applicable_discount_rule === null || $threshold > floatval( $applicable_discount_rule['threshold'] ) ) {
                        $applicable_discount_rule = $rule;
                    }
                }
            }
            
            if ( $applicable_discount_rule !== null ) {
                $discount_type = isset( $applicable_discount_rule['discount_type'] ) ? $applicable_discount_rule['discount_type'] : 'percent';
                $discount_value = floatval( $applicable_discount_rule['discount_value'] );
                
                // Проверяваме дали наистина има приложена отстъпка в количката
                $has_applied_discount = false;
                foreach ( WC()->cart->get_cart() as $cart_item ) {
                    if ( isset( $cart_item['flexmior_global_discount_applied'] ) && $cart_item['flexmior_global_discount_applied'] ) {
                        $has_applied_discount = true;
                        break;
                    }
                }
                
                if ( $has_applied_discount ) {
                    if ( $discount_type === 'percent' ) {
                        $discount_message = sprintf(
                            /* translators: %s: Discount percentage */
                            esc_html__( '🎉 Промо код активен! Получавате %s%% отстъпка върху цялата количка!', 'flexible-minimum-order' ),
                            number_format( $discount_value, 0 )
                        );
                    } elseif ( $discount_type === 'fixed' ) {
                        $discount_message = sprintf(
                            /* translators: %s: Discount amount */
                            esc_html__( '🎉 Промо код активен! Получавате %s отстъпка върху цялата количка!', 'flexible-minimum-order' ),
                            wc_price( $discount_value )
                        );
                    }
                }
            }
        }

        // Проверяваме за отстъпки на отделни продукти
        if ( empty( $discount_message ) && ! empty( $auto_add_product_ids ) ) {
            $product_discounts = array();
            foreach ( WC()->cart->get_cart() as $cart_item ) {
                $cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
                
                if ( isset( $cart_item['flexmior_discount_applied'] ) && $cart_item['flexmior_discount_applied'] ) {
                    // Намираме настройките за този продукт
                    foreach ( $auto_add_products as $product_data ) {
                        $product_id = intval( $product_data['product_id'] );
                        if ( $product_id === $cart_product_id ) {
                            $disc_type = isset( $product_data['discount_type'] ) ? $product_data['discount_type'] : 'percent';
                            $disc_val = floatval( $product_data['discount_value'] );
                            
                            if ( $disc_type === 'percent' ) {
                                $product_discounts[] = sprintf(
                                    /* translators: %s: Discount percentage */
                                    esc_html__( '%s%%', 'flexible-minimum-order' ),
                                    number_format( $disc_val, 0 )
                                );
                            } elseif ( $disc_type === 'fixed' ) {
                                $product_discounts[] = wc_price( $disc_val );
                            } elseif ( $disc_type === 'price' ) {
                                $product_discounts[] = esc_html__( 'специална цена', 'flexible-minimum-order' );
                            }
                            break;
                        }
                    }
                }
            }
            
            if ( ! empty( $product_discounts ) ) {
                $discount_message = sprintf(
                    /* translators: %s: List of discounts */
                    esc_html__( '🎉 Промо код активен! Получавате отстъпка: %s', 'flexible-minimum-order' ),
                    implode( ', ', array_unique( $product_discounts ) )
                );
            }
        }

        // Показваме съобщението ако има приложена отстъпка
        if ( ! empty( $discount_message ) ) {
            echo '<div class="flexmior-discount-notice woocommerce-message woocommerce-info" style="background: #d4edda; border: 2px solid #28a745; color: #155724; padding: 15px 20px; margin: 20px 0; border-radius: 8px; font-weight: 600; font-size: 16px; text-align: center; box-shadow: 0 2px 8px rgba(40, 167, 69, 0.2);">';
            echo wp_kses_post( $discount_message );
            echo '</div>';
        }
    }

    /**
     * Добавя модално прозорец за избор на вариация
     */
    public function add_variation_modal() {
        $screen = get_current_screen();
        // Показваме модалното прозорец на всички admin страници, за да работи правилно
        if ( ! $screen || ! is_admin() ) {
            return;
        }
        ?>
        <div id="flexmior-variation-modal" class="flexmior-modal" style="display: none;">
            <div class="flexmior-modal-overlay"></div>
            <div class="flexmior-modal-content">
                <div class="flexmior-modal-header">
                    <h2 class="flexmior-modal-title"><?php // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    esc_html_e( 'Select Variation', 'flexible-minimum-order' ); ?></h2>
                    <button class="flexmior-modal-close" aria-label="<?php // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    esc_attr_e( 'Close', 'flexible-minimum-order' ); ?>">
                        <span class="dashicons dashicons-no-alt"></span>
                    </button>
                </div>
                <div class="flexmior-modal-body">
                    <p class="flexmior-modal-product-name"></p>
                    <div class="flexmior-modal-field">
                        <label for="flexmior-modal-variation-select"><?php // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                        esc_html_e( 'Choose a variation:', 'flexible-minimum-order' ); ?></label>
                        <select id="flexmior-modal-variation-select" class="flexmior-modal-select">
                            <option value=""><?php // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                            esc_html_e( '-- Select a variation --', 'flexible-minimum-order' ); ?></option>
                        </select>
                    </div>
                </div>
                <div class="flexmior-modal-footer">
                    <button class="flexmior-modal-btn flexmior-modal-btn-cancel"><?php // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    esc_html_e( 'Cancel', 'flexible-minimum-order' ); ?></button>
                    <button class="flexmior-modal-btn flexmior-modal-btn-copy" disabled><?php // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                    esc_html_e( 'Copy Link', 'flexible-minimum-order' ); ?></button>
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
        
        // Вземаме персонализираните мапвания
        $custom_mappings = get_option( 'flexmior_custom_mappings', array() );
        
        // Стандартни мапвания
        $default_mappings = array(
            'А' => 'A', 'а' => 'a',
            'Б' => 'B', 'б' => 'b',
            'В' => 'V', 'в' => 'v',
            'Г' => 'G', 'г' => 'g',
            'Д' => 'D', 'д' => 'd',
            'Е' => 'E', 'е' => 'e',
            'Ж' => 'Zh', 'ж' => 'zh',
            'З' => 'Z', 'з' => 'z',
            'И' => 'I', 'и' => 'i',
            'Й' => 'Y', 'й' => 'y',
            'К' => 'K', 'к' => 'k',
            'Л' => 'L', 'л' => 'l',
            'М' => 'M', 'м' => 'm',
            'Н' => 'N', 'н' => 'n',
            'О' => 'O', 'о' => 'o',
            'П' => 'P', 'п' => 'p',
            'Р' => 'R', 'р' => 'r',
            'С' => 'S', 'с' => 's',
            'Т' => 'T', 'т' => 't',
            'У' => 'U', 'у' => 'u',
            'Ф' => 'F', 'ф' => 'f',
            'Х' => 'H', 'х' => 'h',
            'Ц' => 'Ts', 'ц' => 'ts',
            'Ч' => 'Ch', 'ч' => 'ch',
            'Ш' => 'Sh', 'ш' => 'sh',
            'Щ' => 'Sht', 'щ' => 'sht',
            'Ъ' => 'A', 'ъ' => 'a',
            'Ь' => 'Y', 'ь' => 'y',
            'Ю' => 'Yu', 'ю' => 'yu',
            'Я' => 'Ya', 'я' => 'ya',
        );
        
        // Обединяваме мапванията (персонализираните имат приоритет)
        $mappings = array_merge( $default_mappings, $custom_mappings );
        
        // Транслитерираме
        return strtr( $text, $mappings );
    }

    /**
     * Транслитерира permalink при създаване/редактиране на постове
     */
    public function transliterate_permalink( $title, $raw_title = '', $context = 'save' ) {
        if ( 'save' !== $context ) {
            return $title;
        }
        
        // Проверяваме дали функцията е активирана
        if ( ! get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
            return $title;
        }
        
        // Транслитерираме само ако има български букви
        if ( preg_match( '/[А-Яа-я]/u', $title ) ) {
            $transliterated = $this->transliterate_text( $title );
            // Премахваме специални символи и ги заменяме с тирета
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
        // Проверяваме дали функцията е активирана
        if ( ! get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
            return $data;
        }
        
        // Проверяваме дали има post_name (slug)
        if ( isset( $data['post_name'] ) && ! empty( $data['post_name'] ) ) {
            $post_name = urldecode( $data['post_name'] );
            
            // Ако има български букви, транслитерираме
            if ( preg_match( '/[А-Яа-я]/u', $post_name ) ) {
                $transliterated = $this->transliterate_text( $post_name );
                // Премахваме специални символи и ги заменяме с тирета
                $transliterated = preg_replace( '/[^a-zA-Z0-9\-]/', '-', $transliterated );
                $transliterated = preg_replace( '/-+/', '-', $transliterated );
                $transliterated = trim( $transliterated, '-' );
                $data['post_name'] = strtolower( $transliterated );
            }
        }
        
        return $data;
    }

    /**
     * Транслитерира term slug при запазване на термина
     */
    public function transliterate_term_slug( $term_id, $tt_id, $taxonomy ) {
        // Проверяваме дали функцията е активирана
        if ( ! get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
            return;
        }
        
        $term = get_term( $term_id, $taxonomy );
        if ( is_wp_error( $term ) || ! $term ) {
            return;
        }
        
        $term_slug = urldecode( $term->slug );
        
        // Ако има български букви, транслитерираме
        if ( preg_match( '/[А-Яа-я]/u', $term_slug ) ) {
            $transliterated = $this->transliterate_text( $term_slug );
            // Премахваме специални символи и ги заменяме с тирета
            $transliterated = preg_replace( '/[^a-zA-Z0-9\-]/', '-', $transliterated );
            $transliterated = preg_replace( '/-+/', '-', $transliterated );
            $transliterated = trim( $transliterated, '-' );
            $new_slug = strtolower( $transliterated );
            
            // Обновяваме slug-а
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
        
        // Проверяваме дали функцията е активирана
        if ( ! get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
            return $content;
        }
        
        // Транслитерираме всички URL-и в съдържанието
        $pattern = '/(https?:\/\/[^\s<>"\'{}|\\^`\[\]]+)/i';
        $content = preg_replace_callback( $pattern, function( $matches ) {
            return $this->transliterate_url( $matches[0] );
        }, $content );
        
        return $content;
    }

    /**
     * Транслитерира URL
     */
    private function transliterate_url( $url ) {
        if ( empty( $url ) ) {
            return $url;
        }
        
        // Парсираме URL-а
        $parsed = wp_parse_url( $url );
        if ( ! $parsed || ! isset( $parsed['path'] ) ) {
            return $url;
        }
        
        // Декодираме path-а за да видим българските букви
        $decoded_path = urldecode( $parsed['path'] );
        
        // Проверяваме дали има български букви
        if ( ! preg_match( '/[А-Яа-я]/u', $decoded_path ) ) {
            return $url;
        }
        
        // Разделяме path-а на сегменти
        $path_segments = explode( '/', trim( $decoded_path, '/' ) );
        $transliterated_segments = array();
        
        foreach ( $path_segments as $segment ) {
            if ( empty( $segment ) ) {
                continue;
            }
            
            // Транслитерираме сегмента
            $transliterated_segment = $this->transliterate_text( $segment );
            
            // Премахваме специални символи и ги заменяме с тирета
            $transliterated_segment = preg_replace( '/[^a-zA-Z0-9\-]/', '-', $transliterated_segment );
            $transliterated_segment = preg_replace( '/-+/', '-', $transliterated_segment );
            $transliterated_segment = trim( $transliterated_segment, '-' );
            $transliterated_segment = strtolower( $transliterated_segment );
            
            if ( ! empty( $transliterated_segment ) ) {
                $transliterated_segments[] = $transliterated_segment;
            }
        }
        
        // Построяваме новия path
        $new_path = '/' . implode( '/', $transliterated_segments ) . '/';
        
        // Построяваме новия URL
        $scheme = isset( $parsed['scheme'] ) ? $parsed['scheme'] . '://' : '';
        $host = isset( $parsed['host'] ) ? $parsed['host'] : '';
        $port = isset( $parsed['port'] ) ? ':' . $parsed['port'] : '';
        $query = isset( $parsed['query'] ) ? '?' . $parsed['query'] : '';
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
        
        // Проверяваме дали функцията е активирана
        if ( ! get_option( 'flexmior_url_transliteration_enabled', 0 ) ) {
            return $items;
        }
        
        // Транслитерираме всички URL-и в менюто
        $pattern = '/(href=["\'])(https?:\/\/[^\s<>"\'{}|\\^`\[\]]+)(["\'])/i';
        $items = preg_replace_callback( $pattern, function( $matches ) {
            $transliterated_url = $this->transliterate_url( $matches[2] );
            return $matches[1] . $transliterated_url . $matches[3];
        }, $items );
        
        return $items;
    }

    /**
     * Прилага редиректи
     */
    public function apply_redirects() {
        // Проверяваме дали функцията е активирана
        if ( ! get_option( 'flexmior_feature_redirect_enabled', 0 ) ) {
            return;
        }

        // Проверяваме дали сме в админ панела или в AJAX заявка
        if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
            return;
        }

        // Проверяваме дали сме в login/register страници
        if ( is_user_logged_in() === false ) {
            // Проверяваме дали сме на WordPress login страница
            $request_uri_check = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
            if ( strpos( $request_uri_check, 'wp-login.php' ) !== false || strpos( $request_uri_check, '/login' ) !== false || strpos( $request_uri_check, '/register' ) !== false ) {
                return;
            }
            
            // Проверяваме дали сме на WooCommerce account страница (която може да включва login/register)
            if ( function_exists( 'is_account_page' ) && is_account_page() ) {
                return;
            }
        }

        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'flexmior_redirects' );
        
        // Проверяваме дали таблицата съществува
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
            return;
        }

        // Вземаме текущия URL
        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
        if ( empty( $request_uri ) ) {
            return;
        }

        // Премахваме query string за сравнение
        $request_path = strtok( $request_uri, '?' );
        $request_path = trim( $request_path, '/' );
        
        // Нормализираме URL-а
        $normalized_path = '/' . $request_path . '/';
        $normalized_path_no_trailing = '/' . $request_path;

        // Търсим редирект
        $redirect = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `{$table_name}` 
            WHERE enabled = 1 
            AND (source_url = %s OR source_url = %s OR source_url = %s OR source_url = %s)
            LIMIT 1",
            $request_path,
            $normalized_path,
            $normalized_path_no_trailing,
            $request_uri
        ) );

        if ( ! $redirect ) {
            return;
        }

        // Увеличаваме hit count
        $wpdb->update(
            $wpdb->prefix . 'flexmior_redirects',
            array(
                'hit_count' => $redirect->hit_count + 1,
                'last_hit' => current_time( 'mysql' ),
            ),
            array( 'id' => $redirect->id ),
            array( '%d', '%s' ),
            array( '%d' )
        );

        // Прилагаме редирект
        $target_url = $redirect->target_url;
        $redirect_type = absint( $redirect->redirect_type );

        // Проверяваме дали target URL е относителен или абсолютен
        if ( ! preg_match( '/^https?:\/\//', $target_url ) ) {
            // Относителен URL - добавяме домейна
            $target_url = home_url( $target_url );
        }

        // Прилагаме редирект според типа
        if ( 410 === $redirect_type ) {
            status_header( 410 );
            nocache_headers();
            die();
        } elseif ( 301 === $redirect_type ) {
            wp_redirect( $target_url, 301 );
            exit;
        } elseif ( 302 === $redirect_type ) {
            wp_redirect( $target_url, 302 );
            exit;
        } else {
            // По подразбиране 301
            wp_redirect( $target_url, 301 );
            exit;
        }
    }

    /**
     * Добавя custom checkout полета и скрива стандартните
     */
    public function add_custom_checkout_fields( $fields ) {
        // Проверяваме дали функцията е активирана
        if ( ! get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 ) ) {
            return $fields;
        }

        // Скриваме стандартните полета които са маркирани като скрити
        $hidden_fields = get_option( 'flexmior_hidden_checkout_fields', array() );
        foreach ( $hidden_fields as $hidden_key ) {
            // Проверяваме в коя секция е полето
            foreach ( $fields as $position => $position_fields ) {
                if ( isset( $position_fields[ $hidden_key ] ) ) {
                    unset( $fields[ $position ][ $hidden_key ] );
                }
            }
        }

        // Прилагаме промените в required статуса на стандартните полета
        $required_fields = get_option( 'flexmior_default_fields_required', array() );
        foreach ( $required_fields as $field_key => $required_value ) {
            foreach ( $fields as $position => $position_fields ) {
                if ( isset( $position_fields[ $field_key ] ) ) {
                    $fields[ $position ][ $field_key ]['required'] = (bool) $required_value;
                }
            }
        }

        // Прилагаме промените в priority на стандартните полета
        $priority_fields = get_option( 'flexmior_default_fields_priority', array() );
        foreach ( $priority_fields as $field_key => $priority_value ) {
            foreach ( $fields as $position => $position_fields ) {
                if ( isset( $position_fields[ $field_key ] ) ) {
                    $fields[ $position ][ $field_key ]['priority'] = (int) $priority_value;
                }
            }
        }

        // Прилагаме промените в label, placeholder и description на стандартните полета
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
        
        // Проверяваме дали таблицата съществува
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
            return $fields;
        }

        // Вземаме всички активирани полета, сортирани по priority
        $custom_fields = $wpdb->get_results(
            "SELECT * FROM `{$table_name}` 
            WHERE field_enabled = 1 
            ORDER BY field_priority ASC, id ASC",
            ARRAY_A
        );

        if ( empty( $custom_fields ) ) {
            return $fields;
        }

        // Добавяме полетата според позицията им
        foreach ( $custom_fields as $field_data ) {
            $position = $field_data['field_position']; // billing, shipping, order
            $field_key = $field_data['field_key'];
            
            // Проверяваме условната логика
            if ( ! empty( $field_data['field_conditional_logic'] ) ) {
                $conditional = json_decode( $field_data['field_conditional_logic'], true );
                if ( $conditional && ! $this->check_conditional_logic( $conditional ) ) {
                    continue; // Пропускаме полето ако условието не е изпълнено
                }
            }

            // Инициализираме секцията ако не съществува
            if ( ! isset( $fields[ $position ] ) ) {
                $fields[ $position ] = array();
            }

            // Подготвяме опциите за select/radio/checkbox
            $options = array();
            if ( ! empty( $field_data['field_options'] ) ) {
                $options_raw = explode( "\n", $field_data['field_options'] );
                foreach ( $options_raw as $option ) {
                    $option = trim( $option );
                    if ( ! empty( $option ) ) {
                        if ( strpos( $option, ':' ) !== false ) {
                            list( $key, $value ) = explode( ':', $option, 2 );
                            $options[ trim( $key ) ] = trim( $value );
                        } else {
                            $options[ $option ] = $option;
                        }
                    }
                }
            }

            // Създаваме полето
            $field_config = array(
                'label'       => $field_data['field_label'],
                'placeholder' => $field_data['field_placeholder'] ?: '',
                'required'    => (bool) $field_data['field_required'],
                'class'       => $field_data['field_css_class'] ? explode( ' ', $field_data['field_css_class'] ) : array(),
                'priority'    => (int) $field_data['field_priority'],
            );

            // Добавяме wrapper class
            if ( ! empty( $field_data['field_wrapper_class'] ) ) {
                $field_config['input_class'] = explode( ' ', $field_data['field_wrapper_class'] );
            }

            // Добавяме default value
            if ( ! empty( $field_data['field_default_value'] ) ) {
                $field_config['default'] = $field_data['field_default_value'];
            }

            // Добавяме описание
            if ( ! empty( $field_data['field_description'] ) ) {
                $field_config['description'] = $field_data['field_description'];
            }

            // Добавяме опции за select/radio/checkbox
            if ( ! empty( $options ) ) {
                $field_config['options'] = $options;
            }

            // Добавяме валидация
            if ( ! empty( $field_data['field_validation'] ) ) {
                $field_config['validate'] = explode( ',', $field_data['field_validation'] );
            }

            // Добавяме полето
            $fields[ $position ][ $field_key ] = $field_config;
        }

        return $fields;
    }

    /**
     * Проверява условната логика
     */
    private function check_conditional_logic( $conditional ) {
        if ( empty( $conditional ) || ! isset( $conditional['field'] ) || ! isset( $conditional['operator'] ) || ! isset( $conditional['value'] ) ) {
            return true; // Ако няма условие, показваме полето
        }

        $field = $conditional['field'];
        $operator = $conditional['operator'];
        $value = $conditional['value'];

        // Вземаме стойността на полето от POST данните
        $field_value = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';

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
        // Проверяваме дали функцията е активирана
        if ( ! get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 ) ) {
            return;
        }

        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'flexmior_checkout_fields' );
        
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
            return;
        }

        $custom_fields = $wpdb->get_results(
            "SELECT * FROM `{$table_name}` 
            WHERE field_enabled = 1 AND field_required = 1",
            ARRAY_A
        );

        foreach ( $custom_fields as $field ) {
            $field_key = $field['field_key'];
            $field_value = isset( $_POST[ $field_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field_key ] ) ) : '';

            // Проверяваме условната логика
            if ( ! empty( $field['field_conditional_logic'] ) ) {
                $conditional = json_decode( $field['field_conditional_logic'], true );
                if ( $conditional && ! $this->check_conditional_logic( $conditional ) ) {
                    continue; // Пропускаме валидацията ако условието не е изпълнено
                }
            }

            // Проверяваме дали е задължително
            if ( $field['field_required'] && empty( $field_value ) ) {
                wc_add_notice( sprintf( __( '%s is a required field.', 'flexible-minimum-order' ), $field['field_label'] ), 'error' );
            }

            // Прилагаме custom валидация
            if ( ! empty( $field['field_validation'] ) && ! empty( $field_value ) ) {
                $validations = explode( ',', $field['field_validation'] );
                foreach ( $validations as $validation ) {
                    $validation = trim( $validation );
                    switch ( $validation ) {
                        case 'email':
                            if ( ! is_email( $field_value ) ) {
                                wc_add_notice( sprintf( __( '%s must be a valid email address.', 'flexible-minimum-order' ), $field['field_label'] ), 'error' );
                            }
                            break;
                        case 'phone':
                            if ( ! preg_match( '/^[\d\s\-\+\(\)]+$/', $field_value ) ) {
                                wc_add_notice( sprintf( __( '%s must be a valid phone number.', 'flexible-minimum-order' ), $field['field_label'] ), 'error' );
                            }
                            break;
                        case 'numeric':
                            if ( ! is_numeric( $field_value ) ) {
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
        // Проверяваме дали функцията е активирана
        if ( ! get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 ) ) {
            return;
        }

        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'flexmior_checkout_fields' );
        
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
            return;
        }

        $custom_fields = $wpdb->get_results(
            "SELECT * FROM `{$table_name}` WHERE field_enabled = 1",
            ARRAY_A
        );

        foreach ( $custom_fields as $field ) {
            $field_key = $field['field_key'];
            if ( isset( $_POST[ $field_key ] ) ) {
                $field_value = sanitize_text_field( wp_unslash( $_POST[ $field_key ] ) );
                update_post_meta( $order_id, $field_key, $field_value );
            }
        }
    }

    /**
     * Показва custom полета в админ панела (детайли на поръчката)
     */
    public function display_custom_fields_in_admin( $order ) {
        // Проверяваме дали функцията е активирана
        if ( ! get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 ) ) {
            return;
        }

        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'flexmior_checkout_fields' );
        
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
            return;
        }

        $custom_fields = $wpdb->get_results(
            "SELECT * FROM `{$table_name}` 
            WHERE field_enabled = 1 AND field_show_in_order = 1",
            ARRAY_A
        );

        if ( empty( $custom_fields ) ) {
            return;
        }

        echo '<div class="address"><p><strong>' . esc_html__( 'Custom Fields', 'flexible-minimum-order' ) . ':</strong></p>';
        foreach ( $custom_fields as $field ) {
            $field_value = get_post_meta( $order->get_id(), $field['field_key'], true );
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
        // Проверяваме дали функцията е активирана
        if ( ! get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 ) ) {
            return $fields;
        }

        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'flexmior_checkout_fields' );
        
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
            return $fields;
        }

        $custom_fields = $wpdb->get_results(
            "SELECT * FROM `{$table_name}` 
            WHERE field_enabled = 1 AND field_show_in_email = 1",
            ARRAY_A
        );

        foreach ( $custom_fields as $field ) {
            $field_value = get_post_meta( $order->get_id(), $field['field_key'], true );
            if ( ! empty( $field_value ) ) {
                $fields[ $field['field_key'] ] = array(
                    'label' => $field['field_label'],
                    'value' => $field_value,
                );
            }
        }

        return $fields;
    }

    /**
     * Заменя оригиналната WooCommerce вариация форма с нашата
     */
    public function replace_variations_form() {
        global $product;
        
        if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->is_type( 'variable' ) ) {
            // Ако не е variable продукт, показваме оригиналния add to cart
            woocommerce_template_single_add_to_cart();
            return;
        }
        
        // Показваме само нашата таблица и add to cart бутона
        // Таблицата вече е показана чрез display_price_variation_table
        // Тук показваме само бутона за добавяне в количката
        ?>
        <div class="flexmior-custom-add-to-cart" style="margin-top: 20px;">
            <form class="cart" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype='multipart/form-data'>
                <?php
                // Quantity field
                woocommerce_quantity_input(
                    array(
                        'min_value'   => apply_filters( 'woocommerce_quantity_input_min', $product->get_min_purchase_quantity(), $product ),
                        'max_value'   => apply_filters( 'woocommerce_quantity_input_max', $product->get_max_purchase_quantity(), $product ),
                        'input_value' => isset( $_POST['quantity'] ) ? wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) : $product->get_min_purchase_quantity(),
                    )
                );
                
                // Hidden variation ID field - ще се попълва от JavaScript
                echo '<input type="hidden" name="variation_id" id="flexmior-selected-variation-id" value="">';
                echo '<input type="hidden" name="product_id" value="' . esc_attr( $product->get_id() ) . '">';
                echo '<input type="hidden" name="add-to-cart" value="' . esc_attr( $product->get_id() ) . '">';
                
                // Add to cart button - използваме оригиналния текст от WooCommerce
                $button_text = apply_filters( 'woocommerce_product_single_add_to_cart_text', $product->single_add_to_cart_text(), $product );
                echo '<button type="submit" name="add-to-cart" value="' . esc_attr( $product->get_id() ) . '" class="single_add_to_cart_button button alt" style="margin-top: 15px; padding: 12px 30px; font-size: 16px; background: #2271b1; color: #fff; border: none; border-radius: 4px; cursor: pointer;" disabled>';
                echo esc_html( $button_text );
                echo '</button>';
                ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Скрива оригиналната WooCommerce вариация форма чрез CSS
     */
    public function hide_original_variations_form_css() {
        if ( ! is_product() ) {
            return;
        }
        
        $product_id = get_the_ID();
        $product = wc_get_product( $product_id );
        
        if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->is_type( 'variable' ) ) {
            return;
        }
        
        ?>
        <style>
        /* Скриваме оригиналната вариация форма */
        .variations_form,
        .woocommerce-variation-add-to-cart,
        .single_variation_wrap,
        .woocommerce-variation,
        .woocommerce-variation-price,
        .woocommerce-variation-description {
            display: none !important;
        }
        /* Показваме нашата форма */
        .flexmior-custom-add-to-cart {
            display: block !important;
        }
        </style>
        <?php
    }

    /**
     * Показва таблица с ценови вариации за variable products
     */
    public function display_price_variation_table() {
        global $product;
        
        // Вземаме продукта правилно ако не е наличен
        if ( ! $product ) {
            $product = wc_get_product( get_the_ID() );
        }
        
        // Проверяваме дали продуктът е variable
        if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->is_type( 'variable' ) ) {
            return;
        }
        
        // Вземаме всички вариации
        $variations = $product->get_available_variations();
        
        if ( empty( $variations ) ) {
            return;
        }
        
        // Вземаме атрибутите на продукта
        $attributes = $product->get_variation_attributes();
        
        if ( empty( $attributes ) ) {
            return;
        }
        
        // Групираме вариациите по атрибути
        $variations_data = array();
        
        foreach ( $variations as $variation_data ) {
            $variation_id = $variation_data['variation_id'];
            $variation = wc_get_product( $variation_id );
            
            if ( ! $variation || ! $variation->is_purchasable() ) {
                continue;
            }
            
            $variation_attributes = $variation->get_variation_attributes();
            $variation_name = wc_get_formatted_variation( $variation, true, false );
            
            $price = $variation->get_price();
            $regular_price = $variation->get_regular_price();
            $sale_price = $variation->get_sale_price();
            
            $variations_data[] = array(
                'id' => $variation_id,
                'name' => $variation_name,
                'attributes' => $variation_attributes,
                'attributes_formatted' => $variation_attributes, // За използване в JavaScript
                'price' => $price,
                'regular_price' => $regular_price,
                'sale_price' => $sale_price,
                'in_stock' => $variation->is_in_stock(),
                'stock_status' => $variation->get_stock_status(),
                'sku' => $variation->get_sku(),
            );
        }
        
        if ( empty( $variations_data ) ) {
            return;
        }
        
        // Филтрираме вариациите според настройките
        $hide_out_of_stock = get_option( 'flexmior_price_variation_hide_out_of_stock', 0 );
        if ( $hide_out_of_stock ) {
            $variations_data = array_filter( $variations_data, function( $variation ) {
                return $variation['in_stock'];
            } );
        }
        
        if ( empty( $variations_data ) ) {
            return;
        }
        
        // Вземаме избрания темплейт
        $template = get_option( 'flexmior_price_variation_template', 'table' );
        
        // Вземаме настройките за показване
        $show_stock = get_option( 'flexmior_price_variation_show_stock', 1 );
        $show_sale_badge = get_option( 'flexmior_price_variation_show_sale_badge', 1 );
        $show_sku = get_option( 'flexmior_price_variation_show_sku', 0 );
        
        // Показваме съответния темплейт
        switch ( $template ) {
            case 'cards':
                $this->render_price_variation_cards( $variations_data, $attributes, $show_stock, $show_sale_badge, $show_sku );
                break;
            case 'compact':
                $this->render_price_variation_compact( $variations_data, $attributes, $show_stock, $show_sale_badge, $show_sku );
                break;
            case 'grid':
                $this->render_price_variation_grid( $variations_data, $attributes, $show_stock, $show_sale_badge, $show_sku );
                break;
            case 'table':
            default:
                $this->render_price_variation_table( $variations_data, $attributes, $show_stock, $show_sale_badge, $show_sku );
                break;
        }
    }
    
    /**
     * Рендира табличен темплейт
     */
    private function render_price_variation_table( $variations_data, $attributes, $show_stock = true, $show_sale_badge = true, $show_sku = false ) {
        // Debug информация
        $debug_info = array(
            'template' => 'table',
            'variations_count' => count( $variations_data ),
            'attributes_count' => count( $attributes ),
            'show_stock' => $show_stock,
            'show_sale_badge' => $show_sale_badge,
            'show_sku' => $show_sku,
        );
        ?>
        <!-- DEBUG: Price Variation Table Template -->
        <!-- <?php echo esc_html( wp_json_encode( $debug_info ) ); ?> -->
        <div class="flexmior-price-variation-wrapper flexmior-template-table" data-debug-template="table">
            <div class="flexmior-price-variation-header">
                <h3 class="flexmior-price-variation-title"><?php esc_html_e( 'Available Options & Prices', 'flexible-minimum-order' ); ?></h3>
                <span class="flexmior-variation-hint"><?php esc_html_e( 'Click on a row to select variation', 'flexible-minimum-order' ); ?></span>
            </div>
            <div class="flexmior-price-variation-table-container">
                <table class="flexmior-price-variation-table" style="display: table; width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <?php foreach ( $attributes as $attribute_name => $options ) : ?>
                                <th><?php echo esc_html( wc_attribute_label( $attribute_name ) ); ?></th>
                            <?php endforeach; ?>
                            <th class="flexmior-price-column"><?php esc_html_e( 'Price', 'flexible-minimum-order' ); ?></th>
                            <?php if ( $show_stock ) : ?>
                            <th class="flexmior-stock-column"><?php esc_html_e( 'Stock', 'flexible-minimum-order' ); ?></th>
                            <?php endif; ?>
                            <?php if ( $show_sku ) : ?>
                            <th class="flexmior-sku-column"><?php esc_html_e( 'SKU', 'flexible-minimum-order' ); ?></th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $variations_data as $variation_item ) : ?>
                            <tr class="flexmior-variation-row <?php echo $variation_item['in_stock'] ? 'in-stock' : 'out-of-stock'; ?>" 
                                data-variation-id="<?php echo esc_attr( $variation_item['id'] ); ?>"
                                data-variation-attributes="<?php echo esc_attr( wp_json_encode( $variation_item['attributes'] ) ); ?>"
                                <?php if ( ! $variation_item['in_stock'] ) : ?>style="cursor: not-allowed;"<?php else : ?>style="cursor: pointer;"<?php endif; ?>>
                                <?php foreach ( $attributes as $attribute_name => $options ) : ?>
                                    <td>
                                        <?php
                                        $attr_key = 'attribute_' . sanitize_title( $attribute_name );
                                        if ( isset( $variation_item['attributes'][ $attr_key ] ) ) {
                                            $term_slug = $variation_item['attributes'][ $attr_key ];
                                            $term = get_term_by( 'slug', $term_slug, $attribute_name );
                                            if ( $term ) {
                                                echo esc_html( $term->name );
                                            } else {
                                                echo esc_html( $term_slug );
                                            }
                                        } else {
                                            echo '—';
                                        }
                                        ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="flexmior-price-cell">
                                    <?php
                                    if ( $variation_item['sale_price'] && $variation_item['sale_price'] < $variation_item['regular_price'] ) {
                                        echo '<span class="flexmior-price-regular">' . wp_kses_post( wc_price( $variation_item['regular_price'] ) ) . '</span> ';
                                        echo '<span class="flexmior-price-sale">' . wp_kses_post( wc_price( $variation_item['sale_price'] ) ) . '</span>';
                                        if ( $show_sale_badge ) {
                                            echo ' <span class="flexmior-sale-badge">' . esc_html__( 'SALE', 'flexible-minimum-order' ) . '</span>';
                                        }
                                    } else {
                                        echo '<span class="flexmior-price">' . wp_kses_post( wc_price( $variation_item['price'] ) ) . '</span>';
                                    }
                                    ?>
                                </td>
                                <?php if ( $show_stock ) : ?>
                                <td class="flexmior-stock-cell">
                                    <?php
                                    if ( $variation_item['in_stock'] ) {
                                        echo '<span class="flexmior-stock-badge in-stock">' . esc_html__( 'In Stock', 'flexible-minimum-order' ) . '</span>';
                                    } else {
                                        echo '<span class="flexmior-stock-badge out-of-stock">' . esc_html__( 'Out of Stock', 'flexible-minimum-order' ) . '</span>';
                                    }
                                    ?>
                                </td>
                                <?php endif; ?>
                                <?php if ( $show_sku ) : ?>
                                <td class="flexmior-sku-cell">
                                    <?php echo $variation_item['sku'] ? esc_html( $variation_item['sku'] ) : '—'; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }
    
    /**
     * Рендира cards темплейт
     */
    private function render_price_variation_cards( $variations_data, $attributes, $show_stock = true, $show_sale_badge = true, $show_sku = false ) {
        ?>
        <div class="flexmior-price-variation-wrapper flexmior-template-cards">
            <div class="flexmior-price-variation-header">
                <h3 class="flexmior-price-variation-title"><?php esc_html_e( 'Available Options & Prices', 'flexible-minimum-order' ); ?></h3>
                <span class="flexmior-variation-hint"><?php esc_html_e( 'Click on a card to select variation', 'flexible-minimum-order' ); ?></span>
            </div>
            <div class="flexmior-price-variation-cards">
                <?php foreach ( $variations_data as $variation_item ) : ?>
                    <div class="flexmior-variation-card <?php echo $variation_item['in_stock'] ? 'in-stock' : 'out-of-stock'; ?>" 
                         data-variation-id="<?php echo esc_attr( $variation_item['id'] ); ?>"
                         data-variation-attributes="<?php echo esc_attr( wp_json_encode( $variation_item['attributes'] ) ); ?>"
                         <?php if ( ! $variation_item['in_stock'] ) : ?>style="cursor: not-allowed; opacity: 0.6;"<?php else : ?>style="cursor: pointer;"<?php endif; ?>>
                        <div class="flexmior-card-header">
                            <?php
                            $attr_labels = array();
                            foreach ( $attributes as $attribute_name => $options ) {
                                $attr_key = 'attribute_' . sanitize_title( $attribute_name );
                                if ( isset( $variation_item['attributes'][ $attr_key ] ) ) {
                                    $term_slug = $variation_item['attributes'][ $attr_key ];
                                    $term = get_term_by( 'slug', $term_slug, $attribute_name );
                                    if ( $term ) {
                                        $attr_labels[] = '<span class="flexmior-card-attr">' . esc_html( $term->name ) . '</span>';
                                    } else {
                                        $attr_labels[] = '<span class="flexmior-card-attr">' . esc_html( $term_slug ) . '</span>';
                                    }
                                }
                            }
                            echo wp_kses_post( implode( ' / ', $attr_labels ) );
                            ?>
                        </div>
                        <div class="flexmior-card-body">
                            <div class="flexmior-card-price">
                                <?php
                                if ( $variation_item['sale_price'] && $variation_item['sale_price'] < $variation_item['regular_price'] ) {
                                    echo '<span class="flexmior-price-regular">' . wp_kses_post( wc_price( $variation_item['regular_price'] ) ) . '</span> ';
                                    echo '<span class="flexmior-price-sale">' . wp_kses_post( wc_price( $variation_item['sale_price'] ) ) . '</span>';
                                    if ( $show_sale_badge ) {
                                        echo ' <span class="flexmior-sale-badge">' . esc_html__( 'SALE', 'flexible-minimum-order' ) . '</span>';
                                    }
                                } else {
                                    echo '<span class="flexmior-price">' . wp_kses_post( wc_price( $variation_item['price'] ) ) . '</span>';
                                }
                                ?>
                            </div>
                            <?php if ( $show_stock ) : ?>
                            <div class="flexmior-card-stock">
                                <?php
                                if ( $variation_item['in_stock'] ) {
                                    echo '<span class="flexmior-stock-badge in-stock">' . esc_html__( 'In Stock', 'flexible-minimum-order' ) . '</span>';
                                } else {
                                    echo '<span class="flexmior-stock-badge out-of-stock">' . esc_html__( 'Out of Stock', 'flexible-minimum-order' ) . '</span>';
                                }
                                ?>
                            </div>
                            <?php endif; ?>
                            <?php if ( $show_sku && $variation_item['sku'] ) : ?>
                            <div class="flexmior-card-sku" style="margin-top: 8px; font-size: 12px; color: #646970;">
                                <?php esc_html_e( 'SKU:', 'flexible-minimum-order' ); ?> <?php echo esc_html( $variation_item['sku'] ); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }
    
    /**
     * Рендира compact темплейт
     */
    private function render_price_variation_compact( $variations_data, $attributes, $show_stock = true, $show_sale_badge = true, $show_sku = false ) {
        ?>
        <div class="flexmior-price-variation-wrapper flexmior-template-compact">
            <div class="flexmior-price-variation-header">
                <h3 class="flexmior-price-variation-title"><?php esc_html_e( 'Available Options & Prices', 'flexible-minimum-order' ); ?></h3>
            </div>
            <div class="flexmior-price-variation-compact-list">
                <?php foreach ( $variations_data as $variation_item ) : ?>
                    <div class="flexmior-variation-compact-item <?php echo $variation_item['in_stock'] ? 'in-stock' : 'out-of-stock'; ?>" 
                         data-variation-id="<?php echo esc_attr( $variation_item['id'] ); ?>"
                         data-variation-attributes="<?php echo esc_attr( wp_json_encode( $variation_item['attributes'] ) ); ?>"
                         <?php if ( ! $variation_item['in_stock'] ) : ?>style="cursor: not-allowed; opacity: 0.6;"<?php else : ?>style="cursor: pointer;"<?php endif; ?>>
                        <div class="flexmior-compact-info">
                            <?php
                            $attr_labels = array();
                            foreach ( $attributes as $attribute_name => $options ) {
                                $attr_key = 'attribute_' . sanitize_title( $attribute_name );
                                if ( isset( $variation_item['attributes'][ $attr_key ] ) ) {
                                    $term_slug = $variation_item['attributes'][ $attr_key ];
                                    $term = get_term_by( 'slug', $term_slug, $attribute_name );
                                    if ( $term ) {
                                        $attr_labels[] = esc_html( $term->name );
                                    } else {
                                        $attr_labels[] = esc_html( $term_slug );
                                    }
                                }
                            }
                            echo '<span class="flexmior-compact-attributes">' . esc_html( implode( ' / ', $attr_labels ) ) . '</span>';
                            ?>
                        </div>
                        <div class="flexmior-compact-price">
                            <?php
                            if ( $variation_item['sale_price'] && $variation_item['sale_price'] < $variation_item['regular_price'] ) {
                                echo '<span class="flexmior-price-regular">' . wp_kses_post( wc_price( $variation_item['regular_price'] ) ) . '</span> ';
                                echo '<span class="flexmior-price-sale">' . wp_kses_post( wc_price( $variation_item['sale_price'] ) ) . '</span>';
                                if ( $show_sale_badge ) {
                                    echo ' <span class="flexmior-sale-badge">' . esc_html__( 'SALE', 'flexible-minimum-order' ) . '</span>';
                                }
                            } else {
                                echo '<span class="flexmior-price">' . wp_kses_post( wc_price( $variation_item['price'] ) ) . '</span>';
                            }
                            ?>
                            <?php if ( $show_sku && $variation_item['sku'] ) : ?>
                            <span style="margin-left: 12px; font-size: 11px; color: #8c8f94;">SKU: <?php echo esc_html( $variation_item['sku'] ); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ( $show_stock ) : ?>
                        <div class="flexmior-compact-stock">
                            <?php
                            if ( $variation_item['in_stock'] ) {
                                echo '<span class="flexmior-stock-dot in-stock"></span>';
                            } else {
                                echo '<span class="flexmior-stock-dot out-of-stock"></span>';
                            }
                            ?>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }
    
    /**
     * Рендира grid темплейт
     */
    private function render_price_variation_grid( $variations_data, $attributes, $show_stock = true, $show_sale_badge = true, $show_sku = false ) {
        ?>
        <div class="flexmior-price-variation-wrapper flexmior-template-grid">
            <div class="flexmior-price-variation-header">
                <h3 class="flexmior-price-variation-title"><?php esc_html_e( 'Available Options & Prices', 'flexible-minimum-order' ); ?></h3>
                <span class="flexmior-variation-hint"><?php esc_html_e( 'Select your preferred option', 'flexible-minimum-order' ); ?></span>
            </div>
            <div class="flexmior-price-variation-grid">
                <?php foreach ( $variations_data as $variation_item ) : ?>
                    <div class="flexmior-variation-grid-item <?php echo $variation_item['in_stock'] ? 'in-stock' : 'out-of-stock'; ?>" 
                         data-variation-id="<?php echo esc_attr( $variation_item['id'] ); ?>"
                         data-variation-attributes="<?php echo esc_attr( wp_json_encode( $variation_item['attributes'] ) ); ?>"
                         <?php if ( ! $variation_item['in_stock'] ) : ?>style="cursor: not-allowed; opacity: 0.6;"<?php else : ?>style="cursor: pointer;"<?php endif; ?>>
                        <div class="flexmior-grid-top">
                            <?php
                            $attr_labels = array();
                            foreach ( $attributes as $attribute_name => $options ) {
                                $attr_key = 'attribute_' . sanitize_title( $attribute_name );
                                if ( isset( $variation_item['attributes'][ $attr_key ] ) ) {
                                    $term_slug = $variation_item['attributes'][ $attr_key ];
                                    $term = get_term_by( 'slug', $term_slug, $attribute_name );
                                    if ( $term ) {
                                        $attr_labels[] = esc_html( $term->name );
                                    } else {
                                        $attr_labels[] = esc_html( $term_slug );
                                    }
                                }
                            }
                            echo '<div class="flexmior-grid-label">' . esc_html( implode( ' / ', $attr_labels ) ) . '</div>';
                            ?>
                            <?php if ( $show_stock ) : ?>
                                <?php if ( $variation_item['in_stock'] ) : ?>
                                    <div class="flexmior-grid-badge in-stock"><?php esc_html_e( 'Available', 'flexible-minimum-order' ); ?></div>
                                <?php else : ?>
                                    <div class="flexmior-grid-badge out-of-stock"><?php esc_html_e( 'Unavailable', 'flexible-minimum-order' ); ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <div class="flexmior-grid-price">
                            <?php
                            if ( $variation_item['sale_price'] && $variation_item['sale_price'] < $variation_item['regular_price'] ) {
                                echo '<div class="flexmior-grid-price-wrapper">';
                                echo '<span class="flexmior-price-regular">' . wp_kses_post( wc_price( $variation_item['regular_price'] ) ) . '</span>';
                                echo '<span class="flexmior-price-sale">' . wp_kses_post( wc_price( $variation_item['sale_price'] ) ) . '</span>';
                                if ( $show_sale_badge ) {
                                    echo ' <span class="flexmior-sale-badge" style="display: inline-block; margin-left: 8px; padding: 2px 8px; background: #dc2626; color: #fff; border-radius: 3px; font-size: 11px; font-weight: 600;">' . esc_html__( 'SALE', 'flexible-minimum-order' ) . '</span>';
                                }
                                echo '</div>';
                            } else {
                                echo '<span class="flexmior-price">' . wp_kses_post( wc_price( $variation_item['price'] ) ) . '</span>';
                            }
                            ?>
                            <?php if ( $show_sku && $variation_item['sku'] ) : ?>
                            <div style="margin-top: 8px; font-size: 12px; color: #646970;">
                                <?php esc_html_e( 'SKU:', 'flexible-minimum-order' ); ?> <?php echo esc_html( $variation_item['sku'] ); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Зарежда CSS стилове за price variation table
     */
    public function enqueue_price_variation_styles() {
        if ( ! is_product() ) {
            return;
        }
        
        // Вземаме продукта правилно - винаги използваме wc_get_product()
        $product_id = get_the_ID();
        if ( ! $product_id ) {
            return;
        }
        
        $product = wc_get_product( $product_id );
        
        if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->is_type( 'variable' ) ) {
            return;
        }
        
        // Вземаме настройките за цветове и размери - Table
        $table_border_color = get_option( 'flexmior_price_variation_table_border_color', '#d1d5db' );
        $table_header_bg = get_option( 'flexmior_price_variation_table_header_bg', '#f9fafb' );
        $table_header_text = get_option( 'flexmior_price_variation_table_header_text', '#1d2327' );
        $table_row_border = get_option( 'flexmior_price_variation_table_row_border', '#e5e7eb' );
        $table_hover_bg = get_option( 'flexmior_price_variation_table_hover_bg', '#f0f9f4' );
        $table_selected_bg = get_option( 'flexmior_price_variation_table_selected_bg', '#e3f2fd' );
        $table_font_size = get_option( 'flexmior_price_variation_table_font_size', 14 );
        $table_padding = get_option( 'flexmior_price_variation_table_padding', 12 );
        $table_header_font_size = get_option( 'flexmior_price_variation_table_header_font_size', 13 );
        
        // Badge and Element Colors
        $stock_badge_bg = get_option( 'flexmior_price_variation_stock_badge_bg', '#d4edda' );
        $stock_badge_text = get_option( 'flexmior_price_variation_stock_badge_text', '#155724' );
        $out_of_stock_badge_bg = get_option( 'flexmior_price_variation_out_of_stock_badge_bg', '#f8d7da' );
        $out_of_stock_badge_text = get_option( 'flexmior_price_variation_out_of_stock_badge_text', '#721c24' );
        $sale_badge_bg = get_option( 'flexmior_price_variation_sale_badge_bg', '#dc2626' );
        $sale_badge_text = get_option( 'flexmior_price_variation_sale_badge_text', '#ffffff' );
        $price_color = get_option( 'flexmior_price_variation_price_color', '#2271b1' );
        $sale_price_color = get_option( 'flexmior_price_variation_sale_price_color', '#dc2626' );
        $regular_price_color = get_option( 'flexmior_price_variation_regular_price_color', '#8c8f94' );
        $wrapper_bg = get_option( 'flexmior_price_variation_wrapper_bg', '#ffffff' );
        $wrapper_border = get_option( 'flexmior_price_variation_wrapper_border', '#e5e7eb' );
        $text_color = get_option( 'flexmior_price_variation_text_color', '#374151' );
        
        $css = "
        /* Общи стилове за всички темплейти */
        /* Custom Colors and Sizes */
        .flexmior-price-variation-wrapper {
            margin: 30px 0;
            padding: 24px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }
        .flexmior-price-variation-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 2px solid #2271b1;
        }
        .flexmior-price-variation-title {
            font-size: 20px;
            font-weight: 600;
            color: #1d2327;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .flexmior-variation-hint {
            font-size: 13px;
            color: #646970;
            font-style: italic;
        }
        .flexmior-price {
            color: " . esc_attr( $price_color ) . ";
            font-size: 18px;
            font-weight: 600;
        }
        .flexmior-price-regular {
            color: " . esc_attr( $regular_price_color ) . ";
            text-decoration: line-through;
            font-size: 14px;
            margin-right: 8px;
        }
        .flexmior-price-sale {
            color: " . esc_attr( $sale_price_color ) . ";
            font-size: 18px;
            font-weight: 700;
        }
        .flexmior-stock-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .flexmior-stock-badge.in-stock {
            background: " . esc_attr( $stock_badge_bg ) . ";
            color: " . esc_attr( $stock_badge_text ) . ";
        }
        .flexmior-stock-badge.out-of-stock {
            background: " . esc_attr( $out_of_stock_badge_bg ) . ";
            color: " . esc_attr( $out_of_stock_badge_text ) . ";
        }
        .flexmior-sale-badge {
            display: inline-block;
            margin-left: 8px;
            padding: 2px 8px;
            background: " . esc_attr( $sale_badge_bg ) . ";
            color: " . esc_attr( $sale_badge_text ) . ";
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
        }
        .flexmior-template-compact .flexmior-sale-badge {
            margin-left: 6px;
            padding: 1px 6px;
            font-size: 10px;
        }
        .flexmior-price-variation-wrapper {
            color: " . esc_attr( $text_color ) . ";
        }
        .flexmior-price-variation-wrapper .flexmior-price {
            color: " . esc_attr( $price_color ) . " !important;
        }
        .flexmior-price-variation-wrapper .flexmior-price-sale {
            color: " . esc_attr( $sale_price_color ) . " !important;
        }
        .flexmior-price-variation-wrapper .flexmior-price-regular {
            color: " . esc_attr( $regular_price_color ) . " !important;
        }
        
        /* Table Template - Подобрен */
        .flexmior-template-table .flexmior-price-variation-table-container {
            overflow-x: auto;
            width: 100%;
        }
        .flexmior-template-table .flexmior-price-variation-table {
            width: 100% !important;
            border-collapse: collapse !important;
            border-spacing: 0 !important;
            font-size: " . absint( $table_font_size ) . "px;
            display: table !important;
            table-layout: auto;
            margin: 0;
            background: #fff;
            border: 1px solid " . esc_attr( $table_border_color ) . ";
            border-radius: 4px;
            overflow: hidden;
        }
        .flexmior-template-table .flexmior-price-variation-table thead {
            display: table-header-group !important;
            background: " . esc_attr( $table_header_bg ) . ";
        }
        .flexmior-template-table .flexmior-price-variation-table tbody {
            display: table-row-group !important;
        }
        .flexmior-template-table .flexmior-price-variation-table tr {
            display: table-row !important;
        }
        .flexmior-template-table .flexmior-price-variation-table th,
        .flexmior-template-table .flexmior-price-variation-table td {
            display: table-cell !important;
            vertical-align: middle;
            border: 1px solid " . esc_attr( $table_row_border ) . ";
        }
        .flexmior-template-table .flexmior-price-variation-table th {
            padding: " . absint( $table_padding ) . "px 16px;
            text-align: left;
            font-weight: 600;
            color: " . esc_attr( $table_header_text ) . ";
            font-size: " . absint( $table_header_font_size ) . "px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: " . esc_attr( $table_header_bg ) . ";
            border-bottom: 2px solid " . esc_attr( $table_border_color ) . ";
            border-right: 1px solid " . esc_attr( $table_row_border ) . ";
        }
        .flexmior-template-table .flexmior-price-variation-table th:last-child {
            border-right: none;
        }
        .flexmior-template-table .flexmior-price-variation-table th.flexmior-price-column,
        .flexmior-template-table .flexmior-price-variation-table th.flexmior-stock-column,
        .flexmior-template-table .flexmior-price-variation-table th.flexmior-sku-column {
            text-align: center;
        }
        .flexmior-template-table .flexmior-price-variation-table tbody tr {
            border-bottom: 1px solid #e5e7eb;
            transition: all 0.25s ease;
            background: #fff;
        }
        .flexmior-template-table .flexmior-price-variation-table tbody tr:last-child {
            border-bottom: none;
        }
        .flexmior-template-table .flexmior-price-variation-table tbody tr.in-stock:hover {
            background: " . esc_attr( $table_hover_bg ) . ";
            box-shadow: inset 4px 0 0 #46b450;
            transform: translateX(2px);
        }
        .flexmior-template-table .flexmior-price-variation-table tbody tr.out-of-stock {
            opacity: 0.6;
        }
        .flexmior-template-table .flexmior-price-variation-table tbody tr.flexmior-variation-row.selected {
            background: " . esc_attr( $table_selected_bg ) . ";
            box-shadow: inset 4px 0 0 #2271b1;
        }
        .flexmior-template-table .flexmior-price-variation-table td {
            padding: " . absint( $table_padding ) . "px 16px;
            color: #374151;
            border-right: 1px solid " . esc_attr( $table_row_border ) . ";
            border-bottom: 1px solid " . esc_attr( $table_row_border ) . ";
        }
        .flexmior-template-table .flexmior-price-variation-table td:last-child {
            border-right: none;
        }
        .flexmior-template-table .flexmior-price-variation-table tbody tr:last-child td {
            border-bottom: none;
        }
        .flexmior-template-table .flexmior-price-variation-table .flexmior-price-cell {
            text-align: center;
            font-weight: 600;
        }
        .flexmior-template-table .flexmior-price-variation-table .flexmior-stock-cell {
            text-align: center;
        }
        .flexmior-template-table .flexmior-price-variation-table .flexmior-sku-cell {
            text-align: center;
            font-size: 13px;
            color: #646970;
        }
        
        /* Cards Template */
        .flexmior-template-cards .flexmior-price-variation-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 16px;
            margin-top: 0;
        }
        .flexmior-template-cards .flexmior-variation-card {
            background: #f8f9fa;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 18px;
            transition: all 0.25s ease;
            display: flex;
            flex-direction: column;
            min-height: 120px;
        }
        .flexmior-template-cards .flexmior-variation-card.in-stock:hover {
            border-color: #2271b1;
            box-shadow: 0 4px 12px rgba(34, 113, 177, 0.15);
            transform: translateY(-2px);
        }
        .flexmior-template-cards .flexmior-variation-card.selected {
            border-color: #2271b1;
            background: #e3f2fd;
            box-shadow: 0 4px 12px rgba(34, 113, 177, 0.2);
        }
        .flexmior-template-cards .flexmior-card-header {
            font-weight: 600;
            color: #1d2327;
            margin-bottom: 12px;
            font-size: 14px;
            line-height: 1.4;
        }
        .flexmior-template-cards .flexmior-card-attr {
            color: #2271b1;
        }
        .flexmior-template-cards .flexmior-card-body {
            display: flex;
            flex-direction: column;
            gap: 10px;
            flex: 1;
        }
        .flexmior-template-cards .flexmior-card-price {
            font-size: 20px;
            font-weight: 700;
            line-height: 1.2;
        }
        .flexmior-template-cards .flexmior-card-stock {
            margin-top: auto;
        }
        .flexmior-template-cards .flexmior-card-sku {
            margin-top: 8px;
            font-size: 12px;
            color: #646970;
        }
        
        /* Compact Template */
        .flexmior-template-compact .flexmior-price-variation-compact-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: 0;
        }
        .flexmior-template-compact .flexmior-variation-compact-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            background: #f8f9fa;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            transition: all 0.2s ease;
            width: 100%;
            box-sizing: border-box;
        }
        .flexmior-template-compact .flexmior-variation-compact-item.in-stock:hover {
            background: #f0f9f4;
            border-color: #46b450;
            transform: translateX(4px);
        }
        .flexmior-template-compact .flexmior-variation-compact-item.selected {
            background: #e3f2fd;
            border-color: #2271b1;
        }
        .flexmior-template-compact .flexmior-compact-info {
            flex: 1;
            font-size: 14px;
            color: #1d2327;
            min-width: 0;
        }
        .flexmior-template-compact .flexmior-compact-attributes {
            font-weight: 500;
            word-break: break-word;
        }
        .flexmior-template-compact .flexmior-compact-price {
            font-weight: 600;
            margin-right: 16px;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .flexmior-template-compact .flexmior-compact-stock {
            width: 12px;
            height: 12px;
            flex-shrink: 0;
        }
        .flexmior-template-compact .flexmior-stock-dot {
            display: block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }
        .flexmior-template-compact .flexmior-stock-dot.in-stock {
            background: #46b450;
        }
        .flexmior-template-compact .flexmior-stock-dot.out-of-stock {
            background: #dc2626;
        }
        
        /* Grid Template */
        .flexmior-template-grid .flexmior-price-variation-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 14px;
            margin-top: 0;
        }
        .flexmior-template-grid .flexmior-variation-grid-item {
            background: #fff;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px;
            transition: all 0.25s ease;
            display: flex;
            flex-direction: column;
            min-height: 140px;
        }
        .flexmior-template-grid .flexmior-variation-grid-item.in-stock:hover {
            border-color: #2271b1;
            box-shadow: 0 4px 12px rgba(34, 113, 177, 0.15);
            transform: translateY(-2px);
        }
        .flexmior-template-grid .flexmior-variation-grid-item.selected {
            border-color: #2271b1;
            background: #e3f2fd;
            box-shadow: 0 4px 12px rgba(34, 113, 177, 0.2);
        }
        .flexmior-template-grid .flexmior-grid-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
            gap: 10px;
        }
        .flexmior-template-grid .flexmior-grid-label {
            font-weight: 600;
            color: #1d2327;
            font-size: 14px;
            flex: 1;
            line-height: 1.4;
            word-break: break-word;
        }
        .flexmior-template-grid .flexmior-grid-badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .flexmior-template-grid .flexmior-grid-badge.in-stock {
            background: #d4edda;
            color: #155724;
        }
        .flexmior-template-grid .flexmior-grid-badge.out-of-stock {
            background: #f8d7da;
            color: #721c24;
        }
        .flexmior-template-grid .flexmior-grid-price {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
        }
        .flexmior-template-grid .flexmior-grid-price-wrapper {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .flexmior-template-grid .flexmior-grid-price .flexmior-price {
            font-size: 20px;
            font-weight: 700;
            line-height: 1.2;
        }
        .flexmior-template-grid .flexmior-sale-badge {
            display: inline-block;
            margin-left: 8px;
            padding: 2px 8px;
            background: #dc2626;
            color: #fff;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
        }
        
        /* Sale Badge Styles */
        .flexmior-sale-badge {
            display: inline-block;
            margin-left: 8px;
            padding: 2px 8px;
            background: #dc2626;
            color: #fff;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .flexmior-price-variation-wrapper {
                padding: 16px;
                margin: 20px 0;
            }
            .flexmior-price-variation-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            .flexmior-price-variation-title {
                font-size: 18px;
            }
            .flexmior-template-table .flexmior-price-variation-table {
                font-size: 12px;
            }
            .flexmior-template-table .flexmior-price-variation-table th,
            .flexmior-template-table .flexmior-price-variation-table td {
                padding: 10px 12px;
            }
            .flexmior-template-cards .flexmior-price-variation-cards {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            .flexmior-template-grid .flexmior-price-variation-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 12px;
            }
            .flexmior-template-compact .flexmior-variation-compact-item {
                flex-wrap: wrap;
                gap: 8px;
            }
            .flexmior-template-compact .flexmior-compact-price {
                margin-right: 0;
                width: 100%;
            }
        }
        ";
        
        // Добавяме CSS за Checkbox темплейта
        $checkbox_size = get_option( 'flexmior_price_variation_checkbox_size', 24 );
        $checkbox_bg = get_option( 'flexmior_price_variation_checkbox_bg', '#ffffff' );
        $checkbox_border = get_option( 'flexmior_price_variation_checkbox_border', '#2271b1' );
        $checkbox_selected_bg = get_option( 'flexmior_price_variation_checkbox_selected_bg', '#2271b1' );
        $checkbox_selected_check = get_option( 'flexmior_price_variation_checkbox_selected_check', '#ffffff' );
        
        $css .= "
        /* Checkbox Template Styles */
        .flexmior-template-checkbox .flexmior-price-variation-checkbox-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .flexmior-template-checkbox .flexmior-variation-checkbox-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 2px solid " . esc_attr( $checkbox_border ) . ";
            border-radius: 8px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.2s;
            background: " . esc_attr( $checkbox_bg ) . ";
        }
        .flexmior-template-checkbox .flexmior-variation-checkbox-item:hover {
            border-color: " . esc_attr( $checkbox_selected_bg ) . ";
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .flexmior-template-checkbox .flexmior-variation-checkbox-item.selected {
            border-color: " . esc_attr( $checkbox_selected_bg ) . ";
            background: " . esc_attr( $checkbox_bg ) . ";
            box-shadow: 0 2px 12px rgba(34, 113, 177, 0.2);
        }
        .flexmior-template-checkbox .flexmior-variation-checkbox-item.out-of-stock {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .flexmior-template-checkbox .flexmior-checkbox-wrapper {
            width: " . absint( $checkbox_size ) . "px;
            height: " . absint( $checkbox_size ) . "px;
            min-width: " . absint( $checkbox_size ) . "px;
            margin-right: 15px;
            border: 2px solid " . esc_attr( $checkbox_border ) . ";
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: " . esc_attr( $checkbox_bg ) . ";
            transition: all 0.2s;
        }
        .flexmior-template-checkbox .flexmior-variation-checkbox-item.selected .flexmior-checkbox-wrapper {
            background: " . esc_attr( $checkbox_selected_bg ) . ";
            border-color: " . esc_attr( $checkbox_selected_bg ) . ";
        }
        .flexmior-template-checkbox .flexmior-checkbox-check {
            color: " . esc_attr( $checkbox_selected_check ) . ";
            font-size: " . absint( $checkbox_size * 0.6 ) . "px;
            font-weight: bold;
        }
        .flexmior-template-checkbox .flexmior-variation-checkbox-item.selected .flexmior-checkbox-check {
            display: block !important;
        }
        ";
        
        wp_add_inline_style( 'woocommerce-general', $css );
        
        // Добавяме JavaScript за избор на вариация при кликване
        $js = "
        (function($) {
            $(document).ready(function() {
                // Обработваме кликване за всички темплейти
                function handleVariationClick(element) {
                    var variationId = $(element).data('variation-id');
                    
                    if (!variationId) return;
                    
                    // Премахваме предишния избор
                    $('.flexmior-variation-row, .flexmior-variation-card, .flexmior-variation-compact-item, .flexmior-variation-grid-item, .flexmior-variation-checkbox-item').removeClass('selected');
                    // Маркираме текущия елемент
                    $(element).addClass('selected');
                    
                    // Обновяваме скритото поле за variation_id
                    $('#flexmior-selected-variation-id').val(variationId);
                    
                    // Опитваме се да изберем вариацията в формата
                    if ($('.variations_form').length) {
                        // Парсваме JSON атрибутите ако е необходимо
                        if (typeof variationAttributes === 'string') {
                            try {
                                variationAttributes = JSON.parse(variationAttributes);
                            } catch(e) {
                                console.error('Error parsing variation attributes:', e);
                                return;
                            }
                        }
                        
                        // Използваме данните от data-variation-attributes
                        $.each(variationAttributes, function(attrName, attrValue) {
                            if (attrValue) {
                                // Търсим select за този атрибут - използваме по-безопасен начин
                                var selectElements = $('.variations_form select');
                                var foundSelect = null;
                                selectElements.each(function() {
                                    if ($(this).attr('name') === attrName) {
                                        foundSelect = $(this);
                                        return false;
                                    }
                                });
                                
                                if (foundSelect && foundSelect.length) {
                                    // Търсим опцията която съответства на стойността
                                    foundSelect.find('option').each(function() {
                                        var optionValue = $(this).val();
                                        if (optionValue === attrValue) {
                                            foundSelect.val(optionValue).trigger('change');
                                            return false;
                                        }
                                    });
                                }
                            }
                        });
                    }
                }
                
                // Функция за обновяване на визуалния вид на checkbox
                function updateCheckboxVisual(element) {
                    var checkboxBg = '" . esc_js( $checkbox_bg ) . "';
                    var checkboxSelectedBg = '" . esc_js( $checkbox_selected_bg ) . "';
                    
                    // Премахваме визуалния избор от всички checkbox-ове
                    $('.flexmior-variation-checkbox-item').each(function() {
                        $(this).find('.flexmior-checkbox-check').hide();
                        $(this).find('.flexmior-checkbox-wrapper').css('background', checkboxBg);
                    });
                    
                    // Показваме визуалния избор на избрания
                    if ($(element).hasClass('selected')) {
                        $(element).find('.flexmior-checkbox-check').show();
                        $(element).find('.flexmior-checkbox-wrapper').css('background', checkboxSelectedBg);
                    }
                }
                
                // Функция за обновяване на Add to Cart бутона
                function updateAddToCartButton() {
                    var selectedVariationId = $('.flexmior-variation-row.selected, .flexmior-variation-card.selected, .flexmior-variation-compact-item.selected, .flexmior-variation-grid-item.selected, .flexmior-variation-checkbox-item.selected').attr('data-variation-id');
                    if (selectedVariationId) {
                        $('#flexmior-selected-variation-id').val(selectedVariationId);
                        $('.flexmior-custom-add-to-cart button.single_add_to_cart_button').prop('disabled', false).removeClass('disabled');
                    } else {
                        $('#flexmior-selected-variation-id').val('');
                        $('.flexmior-custom-add-to-cart button.single_add_to_cart_button').prop('disabled', true).addClass('disabled');
                    }
                }
                
                // Table template
                $(document).on('click', '.flexmior-variation-row.in-stock', function() {
                    handleVariationClick(this);
                    updateAddToCartButton();
                });
                
                // Cards template
                $(document).on('click', '.flexmior-variation-card.in-stock', function() {
                    handleVariationClick(this);
                    updateAddToCartButton();
                });
                
                // Compact template
                $(document).on('click', '.flexmior-variation-compact-item.in-stock', function() {
                    handleVariationClick(this);
                    updateAddToCartButton();
                });
                
                // Grid template
                $(document).on('click', '.flexmior-variation-grid-item.in-stock', function() {
                    handleVariationClick(this);
                    updateAddToCartButton();
                });
                
                // Checkbox template
                $(document).on('click', '.flexmior-variation-checkbox-item.in-stock', function(e) {
                    e.preventDefault();
                    handleVariationClick(this);
                    updateAddToCartButton();
                    updateCheckboxVisual(this);
                });
                
                // Инициализираме бутона при зареждане
                updateAddToCartButton();
                
                // Обновяваме визуалния вид на checkbox-овете
                $('.flexmior-variation-checkbox-item.selected').each(function() {
                    updateCheckboxVisual(this);
                });
            });
        })(jQuery);
        ";
        
        wp_add_inline_script( 'jquery', $js );
    }
    
    /**
     * Size Chart Shortcode
     */
    public function size_chart_shortcode( $atts ) {
        $atts = shortcode_atts( array(
            'id' => 0,
        ), $atts, 'flexmior_size_chart' );
        
        $chart_id = absint( $atts['id'] );
        if ( $chart_id <= 0 ) {
            return '';
        }
        
        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'flexmior_size_charts' );
        $chart = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_name}` WHERE id = %d", $chart_id ) );
        
        if ( ! $chart ) {
            return '';
        }
        
        ob_start();
        ?>
        <div class="flexmior-size-chart-wrapper">
            <?php if ( $chart->title ) : ?>
                <h3 class="flexmior-size-chart-title"><?php echo esc_html( $chart->title ); ?></h3>
            <?php endif; ?>
            
            <?php if ( $chart->image_id ) : ?>
                <div class="flexmior-size-chart-image">
                    <?php echo wp_get_attachment_image( $chart->image_id, 'large' ); ?>
                </div>
            <?php endif; ?>
            
            <?php if ( $chart->content ) : ?>
                <div class="flexmior-size-chart-content">
                    <?php echo wp_kses_post( $chart->content ); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Добавя Size Chart таб в продуктовата страница
     */
    public function add_size_chart_tab( $tabs ) {
        global $product;
        
        if ( ! $product ) {
            return $tabs;
        }
        
        // Вземаме size chart с display_type = 'tab' който отговаря на продукта/категорията
        $chart = $this->get_size_chart_for_product( $product, 'tab' );
        
        if ( $chart ) {
            $tabs['flexmior_size_chart'] = array(
                'title'    => esc_html( $chart->title ?: __( 'Size Chart', 'flexible-minimum-order' ) ),
                'priority' => 25,
                'callback' => array( $this, 'size_chart_tab_content' ),
            );
        }
        
        return $tabs;
    }
    
    /**
     * Връща size chart за конкретен продукт
     */
    private function get_size_chart_for_product( $product, $display_type = 'tab' ) {
        if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
            return null;
        }
        
        global $wpdb;
        $table_name = esc_sql( $wpdb->prefix . 'flexmior_size_charts' );
        $product_id = $product->get_id();
        
        // Вземаме всички charts с правилния display_type
        $charts = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM `{$table_name}` WHERE display_type = %s ORDER BY id DESC",
            $display_type
        ) );
        
        if ( empty( $charts ) ) {
            return null;
        }
        
        // Проверяваме всеки chart дали отговаря на продукта
        foreach ( $charts as $chart ) {
            $matches = false;
            
            // Проверка за конкретни продукти (приоритет)
            if ( ! empty( $chart->product_ids ) ) {
                $product_ids = json_decode( $chart->product_ids, true );
                if ( is_array( $product_ids ) && in_array( $product_id, $product_ids, true ) ) {
                    $matches = true;
                }
            }
            
            // Проверка за категории (ако няма конкретни продукти или не са намерени)
            if ( ! $matches && ! empty( $chart->category_ids ) ) {
                $category_ids = json_decode( $chart->category_ids, true );
                if ( is_array( $category_ids ) && ! empty( $category_ids ) ) {
                    $product_categories = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
                    if ( ! empty( array_intersect( $category_ids, $product_categories ) ) ) {
                        $matches = true;
                    }
                }
            }
            
            // Ако няма нито категории, нито продукти - показва се на всички
            if ( empty( $chart->category_ids ) && empty( $chart->product_ids ) ) {
                $matches = true;
            }
            
            if ( $matches ) {
                return $chart;
            }
        }
        
        return null;
    }
    
    /**
     * Съдържание на Size Chart таб
     */
    public function size_chart_tab_content() {
        global $product;
        
        if ( ! $product ) {
            return;
        }
        
        $chart = $this->get_size_chart_for_product( $product, 'tab' );
        
        if ( ! $chart ) {
            return;
        }
        
        ?>
        <div class="flexmior-size-chart-wrapper">
            <?php if ( $chart->image_id ) : ?>
                <div class="flexmior-size-chart-image" style="margin-bottom: 20px;">
                    <?php echo wp_get_attachment_image( $chart->image_id, 'large' ); ?>
                </div>
            <?php endif; ?>
            
            <?php if ( $chart->content ) : ?>
                <div class="flexmior-size-chart-content">
                    <?php echo wp_kses_post( $chart->content ); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Добавя popup HTML за size charts
     */
    public function size_chart_popup_html() {
        if ( ! is_product() ) {
            return;
        }
        
        global $product;
        
        if ( ! $product ) {
            return;
        }
        
        $chart = $this->get_size_chart_for_product( $product, 'popup' );
        
        if ( ! $chart ) {
            return;
        }
        
        ?>
        <div id="flexmior-size-chart-popup" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 999999; align-items: center; justify-content: center;">
            <div style="background: #fff; max-width: 800px; max-height: 90vh; overflow-y: auto; padding: 30px; border-radius: 8px; position: relative; margin: 20px;">
                <button id="flexmior-size-chart-close" style="position: absolute; top: 10px; right: 10px; background: #f0f0f0; border: none; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; font-size: 20px; line-height: 1;">&times;</button>
                
                <?php if ( $chart->title ) : ?>
                    <h2 style="margin-top: 0;"><?php echo esc_html( $chart->title ); ?></h2>
                <?php endif; ?>
                
                <?php if ( $chart->image_id ) : ?>
                    <div class="flexmior-size-chart-image" style="margin-bottom: 20px;">
                        <?php echo wp_get_attachment_image( $chart->image_id, 'large' ); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ( $chart->content ) : ?>
                    <div class="flexmior-size-chart-content">
                        <?php echo wp_kses_post( $chart->content ); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <style>
        .flexmior-size-chart-popup-trigger {
            display: inline-block;
            padding: 10px 20px;
            background: #2271b1;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            margin: 20px 0;
        }
        .flexmior-size-chart-popup-trigger:hover {
            background: #135e96;
            color: #fff;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Добавяме бутон за отваряне на popup
            $('.product_meta, .woocommerce-product-details__short-description').after('<a href="#" class="flexmior-size-chart-popup-trigger"><?php echo esc_js( __( 'View Size Chart', 'flexible-minimum-order' ) ); ?></a>');
            
            // Отваряне на popup
            $('.flexmior-size-chart-popup-trigger').on('click', function(e) {
                e.preventDefault();
                $('#flexmior-size-chart-popup').fadeIn(300);
            });
            
            // Затваряне на popup
            $('#flexmior-size-chart-close, #flexmior-size-chart-popup').on('click', function(e) {
                if (e.target === this || $(e.target).attr('id') === 'flexmior-size-chart-close') {
                    $('#flexmior-size-chart-popup').fadeOut(300);
                }
            });
        });
        </script>
        <?php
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
            var needles = [
                'Not calculated',
                'Not yet calculated',
                'Не е калкулирано',
                'Не е изчислено'
            ];

            function normalize(str) {
                return String(str || '').replace(/\s+/g, ' ').trim().toLowerCase();
            }
            function shouldReplace(text) {
                var n = normalize(text);
                for (var i = 0; i < needles.length; i++) {
                    if (n === normalize(needles[i])) {
                        return true;
                    }
                }
                return false;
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

// Инициализираме плъгина
flexmior();

/**
 * Миграция на старите опции към новите
 */
function flexmior_upgrade_options() {
    $map = [
        'wc_custom_min_order_amount'             => 'flexmior_min_order_amount',
        'wc_custom_min_order_enabled'            => 'flexmior_min_order_enabled',
        'wc_custom_min_order_categories_enabled' => 'flexmior_min_order_categories_enabled',
        'wc_custom_min_order_categories_settings'=> 'flexmior_min_order_categories_settings',
        'wc_custom_min_order_message_text'       => 'flexmior_min_order_message_text',
    ];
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
    // Мигрираме старите опции
    flexmior_upgrade_options();
    
    // Задаваме стойности по подразбиране
    if ( ! get_option( 'flexmior_min_order_amount' ) ) {
        update_option( 'flexmior_min_order_amount', 25 );
    }
    
    // По подразбиране плъгинът е ИЗКЛЮЧЕН при първа активация
    if ( ! get_option( 'flexmior_min_order_enabled' ) ) {
        update_option( 'flexmior_min_order_enabled', 0 );
    }
    
    // Създаваме таблица за редиректи
    flexmior_create_redirects_table();
    
    // Създаваме таблица за checkout полета
    flexmior_create_checkout_fields_table();
    
    // Създаваме/обновяваме таблица за size charts
    flexmior_create_size_charts_table();
    flexmior_migrate_size_charts_table();
}

/**
 * Създава таблица за редиректи
 */
function flexmior_create_redirects_table() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'flexmior_redirects';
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
    
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
    
    // Проверяваме версията на таблицата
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
    
    $table_name = esc_sql( $wpdb->prefix . 'flexmior_size_charts' );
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
    
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
}

/**
 * Мигрира съществуващата таблица за size charts (добавя нови колони)
 */
function flexmior_migrate_size_charts_table() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'flexmior_size_charts';
    
    // Проверяваме дали таблицата съществува
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
        return;
    }
    
    // Проверяваме дали колоните съществуват
    $columns = $wpdb->get_col( "DESCRIBE `{$table_name}`" );
    
    if ( ! in_array( 'category_ids', $columns, true ) ) {
        $wpdb->query( "ALTER TABLE `{$table_name}` ADD COLUMN category_ids text DEFAULT NULL" );
    }
    
    if ( ! in_array( 'product_ids', $columns, true ) ) {
        $wpdb->query( "ALTER TABLE `{$table_name}` ADD COLUMN product_ids text DEFAULT NULL" );
    }
}

/**
 * Създава таблица за checkout полета
 */
function flexmior_create_checkout_fields_table() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'flexmior_checkout_fields';
    $charset_collate = $wpdb->get_charset_collate();
    
    // Създаваме таблица за size charts
    flexmior_create_size_charts_table();
    flexmior_migrate_size_charts_table();
    
    $table_name = $wpdb->prefix . 'flexmior_checkout_fields';
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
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
    
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
    
    // Проверяваме версията на таблицата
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
    // Можем да добавим логика за почистване ако е необходимо
}

