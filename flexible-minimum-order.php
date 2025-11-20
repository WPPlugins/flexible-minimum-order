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
 * Plugin Name: Flexible Minimum Order
 * Plugin URI: https://wpsupporting.com/plugins/flexible-minimum-order/
 * Description: Set a custom minimum order amount for WooCommerce with modern admin interface and full HPOS compatibility.
 * Version: 1.2.1
 * Author: wpsupporting
 * Author URI: https://wpsupporting.com
 * Text Domain: flexible-minimum-order
 * Domain Path: /languages
 * Requires at least: 6.1
 * Tested up to: 6.8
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

// Дефинираме константи
define( 'FLEXMIOR_VERSION', '1.2.1' );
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
     * Връща валидната cart total
     */
    public function get_cart_total() {
        if ( ! $this->is_cart_valid() ) {
            return 0;
        }
        
        $cart_total = floatval( WC()->cart->get_total( 'raw' ) );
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
        add_filter( 'woocommerce_store_api_cart_errors', array( $this, 'blocks_cart_validation' ), 10, 1 );
        // Показване на съобщение в кошницата - САМО когато е активирано
        add_action( 'woocommerce_before_cart_table', array( $this, 'display_cart_notice' ) );
        
        // Блокиране на checkout бутона ако не е достигната минималната сума
        add_filter( 'woocommerce_order_button_text', array( $this, 'modify_checkout_button' ) );
        
        // Стилове и скриптове
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_scripts' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'frontend_scripts' ) );
        
        // Добавяме линк за настройки в списъка с плъгини
        add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_settings_link' ) );
        
        // Регистрираме shortcode
        add_shortcode( 'flexmior_minimum_order_notice', array( $this, 'shortcode_minimum_order_notice' ) );
        
        // Обработка на директни checkout линкове
        add_action( 'template_redirect', array( $this, 'handle_direct_checkout_link' ) );
        
        // Добавяме action link в списъка с продукти за копиране на checkout линк
        if ( is_admin() ) {
            add_filter( 'post_row_actions', array( $this, 'add_product_copy_link_action' ), 10, 2 );
            add_filter( 'page_row_actions', array( $this, 'add_product_copy_link_action' ), 10, 2 );
            
            // AJAX за зареждане на вариации
            add_action( 'wp_ajax_flexmior_get_variations', array( $this, 'ajax_get_variations' ) );
            
            // Добавяме модално прозорец в admin footer
            add_action( 'admin_footer', array( $this, 'add_variation_modal' ) );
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
        return esc_html__( 'Attention: The minimum order amount is {minimum_amount}. You currently have {current_amount}. Add {remaining_amount} more to complete your order.', 'flexible-minimum-order' );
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
        $text = str_replace( '{minimum_amount}', wp_kses_post( wc_price( $minimum_amount ) ), $text );
        $text = str_replace( '{current_amount}', wp_kses_post( wc_price( $current_amount ) ), $text );
        $text = str_replace( '{remaining_amount}', wp_kses_post( wc_price( $remaining_amount ) ), $text );
        $text = str_replace( '{minimum_price}', wp_kses_post( wc_price( $minimum_amount ) ), $text );
        $text = str_replace( '{current_price}', wp_kses_post( wc_price( $current_amount ) ), $text );
        $text = str_replace( '{remaining_price}', wp_kses_post( wc_price( $remaining_amount ) ), $text );
        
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
        return '<div class="woocommerce-info flexible-minimum-order-shortcode-notice" style="' . esc_attr( $styles ) . '">' . wp_kses_post( $message ) . '</div>';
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
            
            wc_add_notice( sanitize_text_field( $message ), 'error' );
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
            
            $errors->add( 'min_order_amount', sanitize_text_field( $message ) );
            wc_add_notice( sanitize_text_field( $message ), 'error' );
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
            
            echo '<div class="woocommerce-error flexible-minimum-order-checkout-warning" style="' . esc_attr( $inline_styles ) . '">';
            echo wp_kses_post( $message );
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
            
            echo '<div class="woocommerce-info flexible-minimum-order-cart-notice"' . ( $inline_styles ? ' style="' . esc_attr( $inline_styles ) . '"' : '' ) . '>' . wp_kses_post( $message ) . '</div>';
        }
    }

    /**
     * Зареждане на frontend стилове и скриптове
     */
    public function frontend_scripts() {
        wp_enqueue_style( 
            'flexmior-frontend-styles', 
            FLEXMIOR_PLUGIN_URL . 'assets/admin.css', 
            array(), 
            FLEXMIOR_VERSION 
        );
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
        if ( 'flexible-minimum-order-about' === $page || 'flexmior-order-progress' === $page || 'flexmior-product-links' === $page ) {
            $match = true;
        }

        // Check if current screen ID contains our plugin slug
        if ( $screen && isset( $screen->id ) && false !== strpos( (string) $screen->id, 'flexible-minimum-order' ) ) {
            $match = true;
        }

        // Check for Product Links page
        if ( 'flexible-minimum-order_page_flexmior-product-links' === $hook ) {
            $match = true;
        }

        // Check for products list page (to show copy link action)
        if ( $screen && isset( $screen->id ) && 'edit-product' === $screen->id ) {
            $match = true;
        }

        if ( $match ) {
            wp_enqueue_style( 'fmo-admin-style', FLEXMIOR_PLUGIN_URL . 'assets/admin.css', array(), FLEXMIOR_VERSION );
            wp_enqueue_script( 'fmo-admin-script', FLEXMIOR_PLUGIN_URL . 'assets/admin.js', array( 'jquery' ), FLEXMIOR_VERSION, true );
            
            // Локализираме скрипта с AJAX данни
            wp_localize_script( 'fmo-admin-script', 'flexmiorAdmin', array(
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
                ),
            ) );
            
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
    
    if ( ! get_option( 'flexmior_min_order_enabled' ) ) {
        update_option( 'flexmior_min_order_enabled', 1 );
    }
}

/**
 * Функция за деактивиране на плъгина
 */
register_deactivation_hook( __FILE__, 'flexmior_deactivate' );
function flexmior_deactivate() {
    // Можем да добавим логика за почистване ако е необходимо
}

