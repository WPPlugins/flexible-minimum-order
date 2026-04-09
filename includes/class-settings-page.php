<?php
if ( ! defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly

// phpcs:disable WordPress.WP.I18n.TextDomainMismatch
// Text domain 'flexible-minimum-order' is correct. Linter expects 'trunk' (directory name) which is incorrect.

/**
 * Клас за страницата с настройки
 */

/**
 * Клас за управление на настройките
 */
class FLEXMIOR_Settings_Page {

    /**
     * Статична променлива за предотвратяване на дублиране
     */
    private static $instance = null;

    /**
     * Конструктор
     */
    public function __construct() {
        // Проверяваме дали вече е инстанциран
        if ( self::$instance !== null ) {
            return;
        }
        
        self::$instance = $this;
        
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
        add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_menu' ), 80 );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_notices', array( $this, 'admin_notices' ) );
        // Order Progress admin-post action премахнато
        
        // AJAX за сканиране на линковете
        add_action( 'wp_ajax_flexmior_scan_urls', array( $this, 'ajax_scan_urls' ) );
        add_action( 'wp_ajax_flexmior_run_scan_now', array( $this, 'ajax_run_scan_now' ) );
        
        // Scheduled event за автоматично сканиране
        add_action( 'flexmior_auto_scan_urls', array( $this, 'auto_scan_and_transliterate' ) );
        
        // Инициализираме scheduled event при зареждане
        add_action( 'init', array( $this, 'init_auto_scan_schedule' ) );
        
        // AJAX за управление на редиректи
        add_action( 'wp_ajax_flexmior_get_redirects', array( $this, 'ajax_get_redirects' ) );
        add_action( 'wp_ajax_flexmior_save_redirect', array( $this, 'ajax_save_redirect' ) );
        add_action( 'wp_ajax_flexmior_delete_redirect', array( $this, 'ajax_delete_redirect' ) );
        add_action( 'wp_ajax_flexmior_toggle_redirect', array( $this, 'ajax_toggle_redirect' ) );
        
        // AJAX за управление на checkout полета
        add_action( 'wp_ajax_flexmior_get_checkout_fields', array( $this, 'ajax_get_checkout_fields' ) );
        add_action( 'wp_ajax_flexmior_save_checkout_field', array( $this, 'ajax_save_checkout_field' ) );
        add_action( 'wp_ajax_flexmior_delete_checkout_field', array( $this, 'ajax_delete_checkout_field' ) );
        add_action( 'wp_ajax_flexmior_toggle_checkout_field', array( $this, 'ajax_toggle_checkout_field' ) );
        add_action( 'wp_ajax_flexmior_reorder_checkout_fields', array( $this, 'ajax_reorder_checkout_fields' ) );
        add_action( 'wp_ajax_flexmior_toggle_default_field', array( $this, 'ajax_toggle_default_field' ) );
        add_action( 'wp_ajax_flexmior_toggle_default_field_required', array( $this, 'ajax_toggle_default_field_required' ) );
        add_action( 'wp_ajax_flexmior_reorder_default_fields', array( $this, 'ajax_reorder_default_fields' ) );
        add_action( 'wp_ajax_flexmior_update_default_field', array( $this, 'ajax_update_default_field' ) );
        add_action( 'wp_ajax_flexmior_bulk_edit_get_products', array( $this, 'ajax_bulk_edit_get_products' ) );
        add_action( 'wp_ajax_flexmior_bulk_edit_save', array( $this, 'ajax_bulk_edit_save' ) );
        add_action( 'wp_ajax_flexmior_bulk_edit_save_single', array( $this, 'ajax_bulk_edit_save_single' ) );
    }

    /**
     * Добавяне на меню в админ панела
     */
    public function add_menu() {
        
        // Определяме пътя към иконата за dashboard менюто
        $icon_url = '';
        if ( defined( 'FLEXMIOR_PLUGIN_URL' ) ) {
            $assets_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/';
            // Първо проверяваме за Shopboostar.png (основна икона)
            if ( file_exists( $assets_path . 'Shopboostar.png' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Shopboostar.png';
            } elseif ( file_exists( $assets_path . 'shopboostar.png' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/shopboostar.png';
            } elseif ( file_exists( $assets_path . 'Icondash.png' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Icondash.png';
            } elseif ( file_exists( $assets_path . 'icondash.png' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/icondash.png';
            } elseif ( file_exists( $assets_path . 'Icondash.ico' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Icondash.ico';
            } elseif ( file_exists( $assets_path . 'icondash.ico' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/icondash.ico';
            }
        }
        
        add_menu_page(
            esc_html__( 'ShopBoost', 'flexible-minimum-order' ),
            esc_html__( 'ShopBoost', 'flexible-minimum-order' ),
            'manage_options',
            'flexible-minimum-order-settings',
            array( $this, 'general_functions_page_html' ),
            $icon_url ? $icon_url : 'dashicons-cart',
            56
        );

        // Добавяме подменю "General Functions" (първо подменю)
        add_submenu_page(
            'flexible-minimum-order-settings',
            esc_html__( 'General Functions', 'flexible-minimum-order' ),
            esc_html__( 'General Functions', 'flexible-minimum-order' ),
            'manage_options',
            'flexible-minimum-order-settings',
            array( $this, 'general_functions_page_html' )
        );

        // Добавяме подменю "Minimum Order" - само ако е активирано
        if ( $this->is_feature_enabled( 'minimum_order' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Minimum Order', 'flexible-minimum-order' ),
                esc_html__( 'Minimum Order', 'flexible-minimum-order' ),
                'manage_options',
                'flexmior-minimum-order-settings',
                array( $this, 'main_settings_page_html' )
            );
        }

        // Добавяме подменю "Product Links" - само ако е активирано
        if ( $this->is_feature_enabled( 'product_links' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                'Product Links',
                'Product Links',
                'manage_options',
                'flexmior-product-links',
                array( $this, 'product_links_page_html' )
            );
        }

        // Добавяме подменю "Auto Add Product" - само ако е активирано
        if ( $this->is_feature_enabled( 'auto_add_product' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Auto Add Product', 'flexible-minimum-order' ),
                esc_html__( 'Auto Add Product', 'flexible-minimum-order' ),
                'manage_options',
                'flexmior-auto-add-product',
                array( $this, 'auto_add_product_page_html' )
            );
        }

        // Добавяме подменю "URL Transliteration" - само ако е активирано
        if ( $this->is_feature_enabled( 'url_transliteration' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'URL Transliteration', 'flexible-minimum-order' ),
                esc_html__( 'URL Transliteration', 'flexible-minimum-order' ),
                'manage_options',
                'flexmior-url-transliteration',
                array( $this, 'url_transliteration_page_html' )
            );
        }

        // Добавяме подменю "Redirect" - само ако е активирано
        if ( $this->is_feature_enabled( 'redirect' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Redirect', 'flexible-minimum-order' ),
                esc_html__( 'Redirect', 'flexible-minimum-order' ),
                'manage_options',
                'flexmior-redirect',
                array( $this, 'redirect_page_html' )
            );
        }

        // Добавяме подменю "Checkout Field Editor" - само ако е активирано
        if ( $this->is_feature_enabled( 'checkout_field_editor' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Checkout Field Editor', 'flexible-minimum-order' ),
                esc_html__( 'Checkout Field Editor', 'flexible-minimum-order' ),
                'manage_options',
                'flexmior-checkout-field-editor',
                array( $this, 'checkout_field_editor_page_html' )
            );
        }

        // Добавяме подменю "Price Variation" - само ако е активирано
        if ( $this->is_feature_enabled( 'price_variation' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Price Variation', 'flexible-minimum-order' ),
                esc_html__( 'Price Variation', 'flexible-minimum-order' ),
                'manage_options',
                'flexmior-price-variation',
                array( $this, 'price_variation_page_html' )
            );
        }
        
        // Добавяме подменю "Size Chart" - само ако е активирано
        if ( $this->is_feature_enabled( 'size_chart' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Size Chart', 'flexible-minimum-order' ),
                esc_html__( 'Size Chart', 'flexible-minimum-order' ) . ' (Beta)',
                'manage_options',
                'flexible-minimum-order-size-chart',
                array( $this, 'size_chart_page_html' )
            );
        }
        
        // Добавяме подменю "Product Generator" - само ако е активирано
        if ( $this->is_feature_enabled( 'product_generator' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Product Generator', 'flexible-minimum-order' ),
                esc_html__( 'Product Generator', 'flexible-minimum-order' ),
                'manage_options',
                'flexible-minimum-order-product-generator',
                array( $this, 'product_generator_page_html' )
            );
        }
        
        if ( $this->is_feature_enabled( 'bulk_edit' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Bulk Edit Products', 'flexible-minimum-order' ),
                esc_html__( 'Bulk Edit Products', 'flexible-minimum-order' ),
                'manage_options',
                'flexible-minimum-order-bulk-edit',
                array( $this, 'bulk_edit_page_html' )
            );
        }

        if ( $this->is_feature_enabled( 'conditional_free_shipping' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Conditional Free Shipping', 'flexible-minimum-order' ),
                esc_html__( 'Conditional Free Shipping', 'flexible-minimum-order' ),
                'manage_options',
                'flexible-minimum-order-conditional-free-shipping',
                array( $this, 'conditional_free_shipping_page_html' )
            );
        }
        
        // Добавяме подменю "About" (винаги видимо)
        add_submenu_page(
            'flexible-minimum-order-settings',
            esc_html__( 'About', 'flexible-minimum-order' ),
            esc_html__( 'About', 'flexible-minimum-order' ),
            'manage_options',
            'flexible-minimum-order-about',
            array( $this, 'about_page_html' )
        );
        
    }

    /**
     * Добавя ShopBoost меню в админ бара за бърз достъп
     */
    public function add_admin_bar_menu( $wp_admin_bar ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $icon_url = '';
        if ( defined( 'FLEXMIOR_PLUGIN_URL' ) ) {
            $assets_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/';
            if ( file_exists( $assets_path . 'Shopboostar.png' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Shopboostar.png';
            } elseif ( file_exists( $assets_path . 'Icondash.ico' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Icondash.ico';
            }
        }
        $icon_html = $icon_url
            ? '<span class="ab-icon" style="background:url(' . esc_url( $icon_url ) . ') center/contain no-repeat;width:20px;height:20px;display:inline-block;"></span>'
            : '<span class="ab-icon dashicons dashicons-cart"></span>';
        $args = array(
            'id'    => 'shopboost-admin-bar',
            'title' => $icon_html . '<span class="ab-label">' . esc_html__( 'ShopBoost', 'flexible-minimum-order' ) . '</span>',
            'href'  => admin_url( 'admin.php?page=flexible-minimum-order-settings' ),
        );
        $wp_admin_bar->add_node( $args );
        $wp_admin_bar->add_node( array(
            'parent' => 'shopboost-admin-bar',
            'id'     => 'shopboost-settings',
            'title'  => esc_html__( 'Settings', 'flexible-minimum-order' ),
            'href'   => admin_url( 'admin.php?page=flexible-minimum-order-settings' ),
        ) );
        if ( $this->is_feature_enabled( 'bulk_edit' ) ) {
            $wp_admin_bar->add_node( array(
                'parent' => 'shopboost-admin-bar',
                'id'     => 'shopboost-bulk-edit',
                'title'  => esc_html__( 'Bulk Edit Products', 'flexible-minimum-order' ),
                'href'   => admin_url( 'admin.php?page=flexible-minimum-order-bulk-edit' ),
            ) );
        }
        if ( $this->is_feature_enabled( 'conditional_free_shipping' ) ) {
            $wp_admin_bar->add_node( array(
                'parent' => 'shopboost-admin-bar',
                'id'     => 'shopboost-conditional-free-shipping',
                'title'  => esc_html__( 'Conditional Free Shipping', 'flexible-minimum-order' ),
                'href'   => admin_url( 'admin.php?page=flexible-minimum-order-conditional-free-shipping' ),
            ) );
        }
        $wp_admin_bar->add_node( array(
            'parent' => 'shopboost-admin-bar',
            'id'     => 'shopboost-about',
            'title'  => esc_html__( 'About', 'flexible-minimum-order' ),
            'href'   => admin_url( 'admin.php?page=flexible-minimum-order-about' ),
        ) );
    }
    
    /**
     * Проверява дали дадена функция е активирана
     */
    private function is_feature_enabled( $feature ) {
        switch ( $feature ) {
            case 'minimum_order':
                return (bool) get_option( 'flexmior_feature_minimum_order_enabled', 1 ); // По подразбиране активирано
            case 'product_links':
                return (bool) get_option( 'flexmior_feature_product_links_enabled', 0 );
            case 'auto_add_product':
                return (bool) get_option( 'flexmior_feature_auto_add_product_enabled', 0 );
            case 'url_transliteration':
                return (bool) get_option( 'flexmior_feature_url_transliteration_enabled', 0 );
            case 'redirect':
                return (bool) get_option( 'flexmior_feature_redirect_enabled', 0 );
            case 'checkout_field_editor':
                return (bool) get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 );
            case 'price_variation':
                return (bool) get_option( 'flexmior_feature_price_variation_enabled', 0 );
            case 'size_chart':
                return (bool) get_option( 'flexmior_feature_size_chart_enabled', 0 );
            case 'product_generator':
                return (bool) get_option( 'flexmior_feature_product_generator_enabled', 0 );
            case 'bulk_edit':
                return (bool) get_option( 'flexmior_feature_bulk_edit_enabled', 0 );
            case 'conditional_free_shipping':
                return (bool) get_option( 'flexmior_feature_conditional_free_shipping_enabled', 0 );
            default:
                return false;
        }
    }

    /**
     * Регистриране на настройките
     */
    public function register_settings() {
        // Order Progress настройки премахнати - използваме само основните настройки
    }


    /**
     * Почистване на стойността за минималната сума
     */
    public function sanitize_minimum_amount( $value ) {
        // Почистваме и валидираме входната стойност
        $value = sanitize_text_field( $value );
        $value = floatval( $value );
        
        // Проверяваме дали стойността е в валиден диапазон
        if ( $value < 0 ) {
            $value = 0;
        } elseif ( $value > 999999 ) {
            $value = 999999; // Максимална стойност
        }
        
        return $value;
    }

    /**
     * Почистване на опцията за активиране
     */
    public function sanitize_enabled_option( $value ) {
        
        // Ако стойността е null или празна (checkbox не е избран), връщаме 0
        if ( $value === null || $value === '' || $value === false ) {
            return 0;
        }
        
        // Почистваме и валидираме входната стойност
        $value = sanitize_text_field( $value );
        
        // Проверяваме дали стойността е валидна
        if ( $value === '1' || $value === 1 || $value === true ) {
            return 1;
        }
        
        return 0;
    }


    /**
     * Почистване на текста на съобщението
     */
    public function sanitize_message_text( $value ) {
        // Позволяваме HTML тагове за форматиране, но почистваме опасните
        $allowed_tags = array(
            'strong' => array(),
            'em' => array(),
            'b' => array(),
            'i' => array(),
            'span' => array( 'class' => array() ),
            'div' => array( 'class' => array() ),
            'p' => array(),
            'br' => array()
        );
        
        return wp_kses( $value, $allowed_tags );
    }



    // Order Progress функция премахната - използваме само основните настройки

    /**
     * Показване на админ съобщения
     */
    public function admin_notices() {
        // Показваме съобщение ако WooCommerce не е активен
        if ( ! class_exists( 'WooCommerce' ) ) {
            echo '<div class="notice notice-error"><p>';
            esc_html_e( 'ShopBoost requires WooCommerce to be active!', 'flexible-minimum-order' );
            echo '</p></div>';
        }
    }

    /**
     * HTML за страницата Order Progress
     */
    // Order Progress HTML функция премахната - използваме само основните настройки

    /**
     * Нулира всички настройки на плъгина
     */
    private function reset_all_settings() {
        // Функции (General Functions)
        update_option( 'flexmior_feature_minimum_order_enabled', 1 ); // По подразбиране активирано
        update_option( 'flexmior_feature_product_links_enabled', 0 );
        update_option( 'flexmior_feature_auto_add_product_enabled', 0 );
        update_option( 'flexmior_feature_url_transliteration_enabled', 0 );
        update_option( 'flexmior_feature_redirect_enabled', 0 );
        update_option( 'flexmior_feature_checkout_field_editor_enabled', 0 );
        update_option( 'flexmior_feature_conditional_free_shipping_enabled', 0 );
        update_option( 'flexmior_auto_scan_enabled', 0 );
        update_option( 'flexmior_auto_scan_interval', '1hour' );
        update_option( 'flexmior_cfs_product_ids', array() );
        update_option( 'flexmior_cfs_method_ids', array() );
        update_option( 'flexmior_cfs_mode', 'any' );
        update_option( 'flexmior_cfs_not_calculated_text', '' );
        
        // Основни настройки
        update_option( 'flexmior_min_order_enabled', 0 );
        update_option( 'flexmior_min_order_amount', 0 );
        update_option( 'flexmior_display_locations', 'all' );
        update_option( 'flexmior_custom_message_enabled', 0 );
        update_option( 'flexmior_min_order_message_text', '' );
        update_option( 'flexmior_min_order_categories_enabled', 0 );
        update_option( 'flexmior_min_order_categories_settings', array() );
        update_option( 'flexmior_product_links_enabled', 1 );
        update_option( 'flexmior_auto_add_enabled', 0 );
        update_option( 'flexmior_auto_add_hide_product', 0 );
        update_option( 'flexmior_auto_add_remove_below', 0 );
        update_option( 'flexmior_auto_add_products', array() );
        
        // Визуални настройки
        update_option( 'flexmior_text_color', '#333333' );
        update_option( 'flexmior_background_color', '#f8f9fa' );
        update_option( 'flexmior_border_color', '#e5e7eb' );
        update_option( 'flexmior_minimum_amount_color', '' );
        update_option( 'flexmior_current_amount_color', '' );
        update_option( 'flexmior_remaining_amount_color', '' );
        update_option( 'flexmior_font_family', 'inherit' );
        update_option( 'flexmior_font_size', 14 );
        update_option( 'flexmior_font_weight', 'normal' );
    }

    /**
     * HTML за страницата "General Functions"
     */
    public function general_functions_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        // Обработваме запазването на настройките за функциите
        if ( isset( $_POST['flexmior_save_general_functions'] ) ) {
            if ( isset( $_POST['flexmior_general_functions_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_general_functions_nonce'] ) ), 'flexmior_save_general_functions' ) ) {
                $minimum_order_enabled = isset( $_POST['flexmior_feature_minimum_order_enabled'] ) && $_POST['flexmior_feature_minimum_order_enabled'] === '1' ? 1 : 0;
                $product_links_enabled = isset( $_POST['flexmior_feature_product_links_enabled'] ) && $_POST['flexmior_feature_product_links_enabled'] === '1' ? 1 : 0;
                $auto_add_product_enabled = isset( $_POST['flexmior_feature_auto_add_product_enabled'] ) && $_POST['flexmior_feature_auto_add_product_enabled'] === '1' ? 1 : 0;
                $url_transliteration_enabled = isset( $_POST['flexmior_feature_url_transliteration_enabled'] ) && $_POST['flexmior_feature_url_transliteration_enabled'] === '1' ? 1 : 0;
                $redirect_enabled = isset( $_POST['flexmior_feature_redirect_enabled'] ) && $_POST['flexmior_feature_redirect_enabled'] === '1' ? 1 : 0;
                $checkout_field_editor_enabled = isset( $_POST['flexmior_feature_checkout_field_editor_enabled'] ) && $_POST['flexmior_feature_checkout_field_editor_enabled'] === '1' ? 1 : 0;
                $price_variation_enabled = isset( $_POST['flexmior_feature_price_variation_enabled'] ) && $_POST['flexmior_feature_price_variation_enabled'] === '1' ? 1 : 0;
                $size_chart_enabled = isset( $_POST['flexmior_feature_size_chart_enabled'] ) && $_POST['flexmior_feature_size_chart_enabled'] === '1' ? 1 : 0;
                $product_generator_enabled = isset( $_POST['flexmior_feature_product_generator_enabled'] ) && $_POST['flexmior_feature_product_generator_enabled'] === '1' ? 1 : 0;
                $bulk_edit_enabled = isset( $_POST['flexmior_feature_bulk_edit_enabled'] ) && $_POST['flexmior_feature_bulk_edit_enabled'] === '1' ? 1 : 0;
                $conditional_free_shipping_enabled = isset( $_POST['flexmior_feature_conditional_free_shipping_enabled'] ) && $_POST['flexmior_feature_conditional_free_shipping_enabled'] === '1' ? 1 : 0;
                
                update_option( 'flexmior_feature_minimum_order_enabled', $minimum_order_enabled );
                update_option( 'flexmior_feature_product_links_enabled', $product_links_enabled );
                update_option( 'flexmior_feature_auto_add_product_enabled', $auto_add_product_enabled );
                update_option( 'flexmior_feature_url_transliteration_enabled', $url_transliteration_enabled );
                update_option( 'flexmior_feature_redirect_enabled', $redirect_enabled );
                update_option( 'flexmior_feature_checkout_field_editor_enabled', $checkout_field_editor_enabled );
                update_option( 'flexmior_feature_price_variation_enabled', $price_variation_enabled );
                update_option( 'flexmior_feature_size_chart_enabled', $size_chart_enabled );
                update_option( 'flexmior_feature_product_generator_enabled', $product_generator_enabled );
                update_option( 'flexmior_feature_bulk_edit_enabled', $bulk_edit_enabled );
                update_option( 'flexmior_feature_conditional_free_shipping_enabled', $conditional_free_shipping_enabled );
                
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully! Please refresh the page to see the updated menu.', 'flexible-minimum-order' ) . '</p></div>';
                
                // Презареждаме страницата за да се обновят менютата
                echo '<script>setTimeout(function(){ window.location.reload(); }, 1000);</script>';
            }
        }
        
        // Вземаме текущите настройки
        $minimum_order_enabled = get_option( 'flexmior_feature_minimum_order_enabled', 1 ); // По подразбиране активирано
        $product_links_enabled = get_option( 'flexmior_feature_product_links_enabled', 0 );
        $auto_add_product_enabled = get_option( 'flexmior_feature_auto_add_product_enabled', 0 );
        $url_transliteration_enabled = get_option( 'flexmior_feature_url_transliteration_enabled', 0 );
        $redirect_enabled = get_option( 'flexmior_feature_redirect_enabled', 0 );
        $checkout_field_editor_enabled = get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 );
        $price_variation_enabled = get_option( 'flexmior_feature_price_variation_enabled', 0 );
        $size_chart_enabled = get_option( 'flexmior_feature_size_chart_enabled', 0 );
        $product_generator_enabled = get_option( 'flexmior_feature_product_generator_enabled', 0 );
        $bulk_edit_enabled = get_option( 'flexmior_feature_bulk_edit_enabled', 0 );
        $conditional_free_shipping_enabled = get_option( 'flexmior_feature_conditional_free_shipping_enabled', 0 );
        ?>
        <style>
        .fmo-feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin: 20px 0;
            width: 100%;
            max-width: 100%;
            padding: 0 20px;
            box-sizing: border-box;
        }
        @media (min-width: 1200px) {
            .fmo-feature-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }
        @media (min-width: 900px) and (max-width: 1199px) {
            .fmo-feature-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        @media (min-width: 600px) and (max-width: 899px) {
            .fmo-feature-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 599px) {
            .fmo-feature-grid {
                grid-template-columns: 1fr;
            }
        }
        .fmo-feature-card-square {
            background: #fff;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 25px;
            transition: all 0.3s ease;
            position: relative;
            width: 100%;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            min-height: 180px;
        }
        .fmo-feature-card-square:hover {
            border-color: #2271b1;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .fmo-feature-card-square.active {
            border-color: #46b450;
            background: #f0f9f4;
        }
        .fmo-feature-header {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        .fmo-feature-content {
            flex: 1;
            margin-bottom: 15px;
        }
        .fmo-feature-title {
            font-size: 18px;
            font-weight: 600;
            margin: 0 0 10px 0;
            color: #1d2327;
        }
        .fmo-feature-description {
            font-size: 13px;
            color: #646970;
            margin: 0;
            line-height: 1.6;
        }
        .fmo-feature-status {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
            margin-top: auto;
        }
        .fmo-toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
            flex-shrink: 0;
        }
        .fmo-toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .fmo-toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        .fmo-toggle-slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        .fmo-toggle-switch input:checked + .fmo-toggle-slider {
            background-color: #46b450;
        }
        .fmo-toggle-switch input:checked + .fmo-toggle-slider:before {
            transform: translateX(26px);
        }
        .fmo-toggle-switch input:focus + .fmo-toggle-slider {
            box-shadow: 0 0 1px #46b450;
        }
        .fmo-status-badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .fmo-status-badge.enabled {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .fmo-status-badge.disabled {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .fmo-feature-card-square.coming-soon {
            opacity: 0.7;
            border-color: #d1d5db;
            background: #f9fafb;
            cursor: not-allowed;
        }
        .fmo-feature-card-square.coming-soon:hover {
            border-color: #d1d5db;
            box-shadow: none;
        }
        .fmo-status-badge.coming-soon {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffc107;
        }
        .fmo-status-badge.beta {
            background: #e3f2fd;
            color: #1565c0;
            border: 1px solid #90caf9;
            margin-left: 6px;
        }
        .fmo-coming-soon-icon {
            font-size: 24px;
            margin-bottom: 8px;
        }
        .fmo-field-card {
            transition: all 0.2s ease;
        }
        .fmo-field-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(34, 113, 177, 0.15) !important;
            border-color: #2271b1 !important;
        }
        .fmo-field-card:hover .dashicons-move {
            opacity: 1 !important;
            color: #2271b1 !important;
        }
        .fmo-field-card.ui-sortable-helper {
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            transform: rotate(2deg);
            z-index: 1000;
        }
        .fmo-field-card.ui-sortable-placeholder {
            background: #f0f9f4;
            border: 2px dashed #46b450;
            opacity: 0.5;
            visibility: visible !important;
        }
        .toggle-default-field:hover,
        .toggle-default-required:hover {
            opacity: 0.9;
            transform: translateY(-1px);
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        .toggle-default-field:active,
        .toggle-default-required:active {
            transform: translateY(0);
            opacity: 1;
        }
        @media (max-width: 768px) {
            #default-fields-sortable {
                grid-template-columns: 1fr !important;
            }
        }
        @media (min-width: 769px) and (max-width: 1200px) {
            #default-fields-sortable {
                grid-template-columns: repeat(2, 1fr) !important;
            }
        }
        @media (min-width: 1400px) {
            #default-fields-sortable {
                grid-template-columns: repeat(4, 1fr) !important;
            }
        }
        .fmo-admin {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 20px !important;
        }
        .fmo-settings-container {
            width: 100% !important;
            max-width: 100% !important;
            padding: 0 20px 0 0 !important;
            box-sizing: border-box;
        }
        .fmo-card {
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box;
            padding: 0 !important;
        }
        .fmo-card .fmo-card-title,
        .fmo-card .fmo-section-subtitle {
            padding: 0 20px;
        }
        .fmo-actions {
            margin-left: 20px;
            margin-right: 20px;
        }
        </style>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'General Functions', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Enable or disable features. Only enabled features will appear in the menu.', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <div class="fmo-settings-container">
                <form method="post" action="" class="fmo-form">
                    <?php wp_nonce_field( 'flexmior_save_general_functions', 'flexmior_general_functions_nonce' ); ?>
                    
                    <div class="fmo-card">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Available Functions', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-section-subtitle"><?php esc_html_e( 'Toggle features on or off. Disabled features will be hidden from the menu.', 'flexible-minimum-order' ); ?></p>
                        
                        <div class="fmo-feature-grid">
                            <!-- Available Functions (with toggle) -->
                            
                            <!-- Minimum Order Function -->
                            <div class="fmo-feature-card-square <?php echo $minimum_order_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Minimum Order', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Set custom minimum order amounts for your WooCommerce store. Increase average order value by preventing orders below a specified threshold.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_minimum_order_enabled" value="1" <?php checked( $minimum_order_enabled, 1 ); ?> />
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                        <span class="fmo-status-badge <?php echo $minimum_order_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $minimum_order_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Product Links Function -->
                            <div class="fmo-feature-card-square <?php echo $product_links_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Product Links', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Generate direct checkout links for products. Share links that automatically add products to cart and redirect to checkout.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_product_links_enabled" value="1" <?php checked( $product_links_enabled, 1 ); ?> />
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                        <span class="fmo-status-badge <?php echo $product_links_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $product_links_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Auto Add Product Function -->
                            <div class="fmo-feature-card-square <?php echo $auto_add_product_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Auto Add Product', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Automatically add products to cart when customers reach a certain amount. Configure discounts and thresholds for multiple products.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_auto_add_product_enabled" value="1" <?php checked( $auto_add_product_enabled, 1 ); ?> />
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                        <span class="fmo-status-badge <?php echo $auto_add_product_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $auto_add_product_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- URL Transliteration Function -->
                            <div class="fmo-feature-card-square <?php echo $url_transliteration_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'URL Transliteration', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Automatically convert Bulgarian Cyrillic characters in URLs to Latin characters. Scan and transliterate all links or selected links only. Customize character mapping.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_url_transliteration_enabled" value="1" <?php checked( $url_transliteration_enabled, 1 ); ?> />
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                        <span class="fmo-status-badge <?php echo $url_transliteration_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $url_transliteration_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Redirect Function -->
                            <div class="fmo-feature-card-square <?php echo $redirect_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Redirect', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Easily redirect pages and products to new URLs. Manage 301, 302, and 410 redirects, handle broken links, and improve SEO by maintaining link equity when moving content.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_redirect_enabled" value="1" <?php checked( $redirect_enabled, 1 ); ?> />
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                        <span class="fmo-status-badge <?php echo $redirect_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $redirect_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Checkout Field Editor Function -->
                            <div class="fmo-feature-card-square <?php echo $checkout_field_editor_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Checkout Field Editor', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Customize checkout fields easily. Add, remove, reorder, and modify checkout form fields without coding. Create custom fields for specific business needs.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_checkout_field_editor_enabled" value="1" <?php checked( $checkout_field_editor_enabled, 1 ); ?> />
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                        <span class="fmo-status-badge <?php echo $checkout_field_editor_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $checkout_field_editor_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Price Variation -->
                            <div class="fmo-feature-card-square <?php echo $price_variation_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Price Variation', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Display price variations for variable products in a clean, organized way. Show all available options with their prices in a single view to help customers choose.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <span class="fmo-status-badge <?php echo $price_variation_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $price_variation_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_price_variation_enabled" value="1" <?php checked( $price_variation_enabled, 1 ); ?>>
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Size Chart -->
                            <div class="fmo-feature-card-square <?php echo $size_chart_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Size Chart', 'flexible-minimum-order' ); ?> <span class="fmo-status-badge beta"><?php esc_html_e( 'Beta', 'flexible-minimum-order' ); ?></span></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Display size guide tables for products. Show size charts in product tabs, via shortcode, or as popup. Perfect for clothing, shoes, and accessories.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <span class="fmo-status-badge <?php echo $size_chart_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $size_chart_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_size_chart_enabled" value="1" <?php checked( $size_chart_enabled, 1 ); ?>>
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Product Generator -->
                            <div class="fmo-feature-card-square <?php echo $product_generator_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Product Generator', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Generate test products for your store. Create multiple products with categories, tags, prices, and descriptions. Perfect for testing and development.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <span class="fmo-status-badge <?php echo $product_generator_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $product_generator_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_product_generator_enabled" value="1" <?php checked( $product_generator_enabled, 1 ); ?>>
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Bulk Edit Products -->
                            <div class="fmo-feature-card-square <?php echo $bulk_edit_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Bulk Edit Products', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Easily change prices, stock, and apply bulk promotions to products. View all products in a table with search and category filter.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <span class="fmo-status-badge <?php echo $bulk_edit_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $bulk_edit_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_bulk_edit_enabled" value="1" <?php checked( $bulk_edit_enabled, 1 ); ?>>
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Conditional Free Shipping -->
                            <div class="fmo-feature-card-square <?php echo $conditional_free_shipping_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Conditional Free Shipping', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Set free shipping for selected products when customer chooses specific shipping methods (for example delivery to store).', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <span class="fmo-status-badge <?php echo $conditional_free_shipping_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $conditional_free_shipping_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_conditional_free_shipping_enabled" value="1" <?php checked( $conditional_free_shipping_enabled, 1 ); ?>>
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Coming Soon Functions -->
                            
                            <!-- Advent Calendar - Coming Soon -->
                            <div class="fmo-feature-card-square coming-soon">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Advent Calendar', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Display a beautiful calendar widget for date selection and scheduling. Perfect for booking systems and appointment-based stores.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <div class="fmo-coming-soon-icon">🚧</div>
                                        <span class="fmo-status-badge coming-soon">
                                            <?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Free Shipping Progress Bar - Coming Soon -->
                            <div class="fmo-feature-card-square coming-soon">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Free Shipping Progress Bar', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Show a progress bar that encourages customers to add more items to qualify for free shipping. Increase average order value with visual incentives.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <div class="fmo-coming-soon-icon">🚧</div>
                                        <span class="fmo-status-badge coming-soon">
                                            <?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Price Tracking - Coming Soon -->
                            <div class="fmo-feature-card-square coming-soon">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Price Tracking', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Track product price changes over time. Show price history graphs and notify customers about price drops. Help customers make informed purchasing decisions.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <div class="fmo-coming-soon-icon">🚧</div>
                                        <span class="fmo-status-badge coming-soon">
                                            <?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Abandoned Cart - Coming Soon -->
                            <div class="fmo-feature-card-square coming-soon">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Abandoned Cart', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Recover abandoned carts with automated email reminders. Track cart abandonment rates and send personalized recovery emails to increase conversions.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <div class="fmo-coming-soon-icon">🚧</div>
                                        <span class="fmo-status-badge coming-soon">
                                            <?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Order Cloud Sync - Coming Soon -->
                            <div class="fmo-feature-card-square coming-soon">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Order Cloud Sync', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Sync your WooCommerce orders to cloud storage services. Automatically backup and sync order data to ensure data safety and enable multi-store management.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <div class="fmo-coming-soon-icon">🚧</div>
                                        <span class="fmo-status-badge coming-soon">
                                            <?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="fmo-actions" style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                            <button type="submit" name="flexmior_save_general_functions" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Changes', 'flexible-minimum-order' ); ?></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <script>
        jQuery(document).ready(function($) {
            // Обновяване на визуалното състояние на картичките при промяна на toggle
            $('.fmo-toggle-switch input[type="checkbox"]').on('change', function() {
                var $card = $(this).closest('.fmo-feature-card-square');
                var $badge = $card.find('.fmo-status-badge');
                var isChecked = $(this).is(':checked');
                
                if (isChecked) {
                    $card.addClass('active');
                    $badge.removeClass('disabled').addClass('enabled').text('<?php echo esc_js( __( 'Enabled', 'flexible-minimum-order' ) ); ?>');
                } else {
                    $card.removeClass('active');
                    $badge.removeClass('enabled').addClass('disabled').text('<?php echo esc_js( __( 'Disabled', 'flexible-minimum-order' ) ); ?>');
                }
            });
        });
        </script>
        <?php
    }

    /**
     * HTML за главната страница с настройки
     */
    public function main_settings_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        // Обработваме reset на настройките
        if ( isset( $_POST['flexmior_reset_settings'] ) ) {
            if ( isset( $_POST['flexmior_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_settings_nonce'] ) ), 'flexmior_save_settings' ) ) {
                $this->reset_all_settings();
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'All settings have been reset to default values!', 'flexible-minimum-order' ) . '</p></div>';
            }
        }
        
        // Обработваме запазването на настройките
        if ( isset( $_POST['flexmior_save_settings'] ) ) {
            if ( isset( $_POST['flexmior_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_settings_nonce'] ) ), 'flexmior_save_settings' ) ) {
                // Проверяваме дали имаме основни настройки в POST данните
                // Използваме flexmior_display_locations като индикатор за Basic Settings форма
                // защото checkbox-ът може да не се изпраща ако не е избран
                if ( isset( $_POST['flexmior_display_locations'] ) ) {
                    // Това е Basic Settings форма
                    // Checkbox-ът може да не се изпраща ако не е избран, затова проверяваме дали е избран
                    $enabled = isset( $_POST['flexmior_min_order_enabled'] ) && $_POST['flexmior_min_order_enabled'] === '1' ? 1 : 0;
                    $amount = isset( $_POST['flexmior_min_order_amount'] ) && $_POST['flexmior_min_order_amount'] !== '' ? (float) sanitize_text_field( wp_unslash( $_POST['flexmior_min_order_amount'] ) ) : get_option( 'flexmior_min_order_amount', 0 );
                    $display_locations = isset( $_POST['flexmior_display_locations'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_display_locations'] ) ) : 'all';
                    $custom_message_enabled = isset( $_POST['flexmior_custom_message_enabled'] ) && $_POST['flexmior_custom_message_enabled'] === '1' ? 1 : 0;
                    $message = isset( $_POST['flexmior_min_order_message_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['flexmior_min_order_message_text'] ) ) : '';
                    $categories_enabled = isset( $_POST['flexmior_min_order_categories_enabled'] ) && $_POST['flexmior_min_order_categories_enabled'] === '1' ? 1 : 0;
                } else {
                    // Това е Visual Settings форма - запазваме само визуалните настройки
                    $enabled = get_option( 'flexmior_min_order_enabled', 0 );
                    $amount = get_option( 'flexmior_min_order_amount', 0 );
                    $display_locations = get_option( 'flexmior_display_locations', 'all' );
                    $custom_message_enabled = get_option( 'flexmior_custom_message_enabled', 0 );
                    $message = get_option( 'flexmior_min_order_message_text', '' );
                    $categories_enabled = get_option( 'flexmior_min_order_categories_enabled', 0 );
                }
                
                // Visual settings
                $text_color = isset( $_POST['flexmior_text_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_text_color'] ) ) : '#333333';
                $background_color = isset( $_POST['flexmior_background_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_background_color'] ) ) : '#f8f9fa';
                $border_color = isset( $_POST['flexmior_border_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_border_color'] ) ) : '#e5e7eb';
                $minimum_amount_color = '';
                if ( isset( $_POST['flexmior_minimum_amount_color'] ) && ! empty( $_POST['flexmior_minimum_amount_color'] ) ) {
                    $minimum_amount_color = sanitize_hex_color( wp_unslash( $_POST['flexmior_minimum_amount_color'] ) );
                }
                $current_amount_color = '';
                if ( isset( $_POST['flexmior_current_amount_color'] ) && ! empty( $_POST['flexmior_current_amount_color'] ) ) {
                    $current_amount_color = sanitize_hex_color( wp_unslash( $_POST['flexmior_current_amount_color'] ) );
                }
                $remaining_amount_color = '';
                if ( isset( $_POST['flexmior_remaining_amount_color'] ) && ! empty( $_POST['flexmior_remaining_amount_color'] ) ) {
                    $remaining_amount_color = sanitize_hex_color( wp_unslash( $_POST['flexmior_remaining_amount_color'] ) );
                }
                $font_family = isset( $_POST['flexmior_font_family'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_font_family'] ) ) : 'inherit';
                $font_size = isset( $_POST['flexmior_font_size'] ) ? intval( $_POST['flexmior_font_size'] ) : 14;
                $font_weight = isset( $_POST['flexmior_font_weight'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_font_weight'] ) ) : 'normal';
                
                // Обработваме категорийните настройки
                $categories_settings = array();
                $categories_enabled_checkboxes = isset( $_POST['flexmior_categories_enabled'] ) ? array_map( 'intval', wp_unslash( $_POST['flexmior_categories_enabled'] ) ) : array();
                $categories_amounts = isset( $_POST['flexmior_categories'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['flexmior_categories'] ) ) : array();
                
                foreach ( $categories_enabled_checkboxes as $category_id => $enabled ) {
                    $category_id = intval( $category_id );
                    $enabled = intval( $enabled );
                    $amount = isset( $categories_amounts[ $category_id ] ) ? floatval( sanitize_text_field( $categories_amounts[ $category_id ] ) ) : 0;
                    
                    if ( $enabled && $amount > 0 ) {
                        $categories_settings[ $category_id ] = array(
                            'enabled' => 1,
                            'amount' => $amount
                        );
                    }
                }
                
                // Ако категорийните правила не са активирани, изчистваме настройките
                if ( ! $categories_enabled ) {
                    $categories_settings = array();
                }
                
                // Запазваме само ако е Basic Settings форма
                // Използваме flexmior_display_locations като индикатор за Basic Settings форма
                if ( isset( $_POST['flexmior_display_locations'] ) ) {
                    update_option( 'flexmior_min_order_enabled', $enabled );
                    update_option( 'flexmior_min_order_amount', $amount );
                    update_option( 'flexmior_display_locations', $display_locations );
                    update_option( 'flexmior_custom_message_enabled', $custom_message_enabled );
                    update_option( 'flexmior_min_order_message_text', $message );
                    update_option( 'flexmior_min_order_categories_enabled', $categories_enabled );
                    update_option( 'flexmior_min_order_categories_settings', $categories_settings );
                }
                
                // Save visual settings
                update_option( 'flexmior_text_color', $text_color );
                update_option( 'flexmior_background_color', $background_color );
                update_option( 'flexmior_border_color', $border_color );
                update_option( 'flexmior_minimum_amount_color', $minimum_amount_color );
                update_option( 'flexmior_current_amount_color', $current_amount_color );
                update_option( 'flexmior_remaining_amount_color', $remaining_amount_color );
                update_option( 'flexmior_font_family', $font_family );
                update_option( 'flexmior_font_size', $font_size );
                update_option( 'flexmior_font_weight', $font_weight );
                
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
            }
        }
        
        // Вземаме текущите настройки
        $enabled = get_option( 'flexmior_min_order_enabled', 0 );
        $amount = get_option( 'flexmior_min_order_amount', 0 );
        $display_locations = get_option( 'flexmior_display_locations', 'all' );
        $custom_message_enabled = get_option( 'flexmior_custom_message_enabled', 0 );
        $message = get_option( 'flexmior_min_order_message_text', '' );
        $categories_enabled = get_option( 'flexmior_min_order_categories_enabled', 0 );
        
        // Visual settings
        $text_color = get_option( 'flexmior_text_color', '#333333' );
        $background_color = get_option( 'flexmior_background_color', '#f8f9fa' );
        $border_color = get_option( 'flexmior_border_color', '#e5e7eb' );
        $minimum_amount_color = get_option( 'flexmior_minimum_amount_color', '' );
        $current_amount_color = get_option( 'flexmior_current_amount_color', '' );
        $remaining_amount_color = get_option( 'flexmior_remaining_amount_color', '' );
        $font_family = get_option( 'flexmior_font_family', 'inherit' );
        $font_size = get_option( 'flexmior_font_size', 14 );
        $font_weight = get_option( 'flexmior_font_weight', 'normal' );
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'ShopBoost Settings', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Configure minimum order amounts and WooCommerce toolkit features', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <div class="fmo-settings-container">
                <div class="fmo-settings-row">
                    <div class="fmo-settings-column fmo-basic-settings">
            <div class="fmo-card">
                            <h2 class="fmo-card-title"><?php esc_html_e( 'Basic Settings', 'flexible-minimum-order' ); ?></h2>
                            <p class="fmo-section-subtitle"><?php esc_html_e( 'Configure the core functionality of the minimum order feature', 'flexible-minimum-order' ); ?></p>
                
                <form method="post" action="" class="fmo-form">
                    <?php wp_nonce_field( 'flexmior_save_settings', 'flexmior_settings_nonce' ); ?>
                            
                            <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_min_order_enabled"><?php esc_html_e( 'Enable Minimum Order', 'flexible-minimum-order' ); ?></label>
                                </div>
                        <div class="fmo-field-input">
                                    <label class="fmo-checkbox-label">
                                <input type="checkbox" id="flexmior_min_order_enabled" name="flexmior_min_order_enabled" value="1" <?php checked( $enabled, 1 ); ?> />
                                        <span class="fmo-checkbox-text"><?php esc_html_e( 'Enabled', 'flexible-minimum-order' ); ?></span>
                                    </label>
                            <p class="fmo-field-description"><?php esc_html_e( 'Enable or disable the minimum order functionality.', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </div>
                            
                            <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_min_order_amount"><?php esc_html_e( 'Minimum Order Amount', 'flexible-minimum-order' ); ?></label>
                                </div>
                        <div class="fmo-field-input">
                            <input type="number" id="flexmior_min_order_amount" name="flexmior_min_order_amount" value="<?php echo esc_attr( $amount ); ?>" min="0" step="0.01" class="fmo-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Set the minimum order amount (e.g., 25.00).', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </div>
                            
                            <div class="fmo-field">
                <div class="fmo-field-label">
                    <label for="flexmior_display_locations"><?php esc_html_e( 'Display Locations', 'flexible-minimum-order' ); ?></label>
                                </div>
                <div class="fmo-field-input">
                    <select id="flexmior_display_locations" name="flexmior_display_locations" class="fmo-select">
                        <option value="all" <?php selected( $display_locations, 'all' ); ?>><?php esc_html_e( 'All locations (Checkout + Cart + Shortcode)', 'flexible-minimum-order' ); ?></option>
                        <option value="checkout_cart" <?php selected( $display_locations, 'checkout_cart' ); ?>><?php esc_html_e( 'Checkout + Cart only', 'flexible-minimum-order' ); ?></option>
                        <option value="shortcode_only" <?php selected( $display_locations, 'shortcode_only' ); ?>><?php esc_html_e( 'Shortcode only', 'flexible-minimum-order' ); ?></option>
                        <option value="checkout_only" <?php selected( $display_locations, 'checkout_only' ); ?>><?php esc_html_e( 'Checkout only', 'flexible-minimum-order' ); ?></option>
                        <option value="cart_only" <?php selected( $display_locations, 'cart_only' ); ?>><?php esc_html_e( 'Cart only', 'flexible-minimum-order' ); ?></option>
                                    </select>
                    <p class="fmo-field-description"><?php esc_html_e( 'Choose where to display the minimum order message.', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </div>
                            
                            <div class="fmo-field">
                <div class="fmo-field-label">
                    <label for="flexmior_custom_message_enabled"><?php esc_html_e( 'Custom Message', 'flexible-minimum-order' ); ?></label>
                                </div>
                <div class="fmo-field-input">
                    <label class="fmo-checkbox-label">
                        <input type="checkbox" id="flexmior_custom_message_enabled" name="flexmior_custom_message_enabled" value="1" <?php checked( $custom_message_enabled, 1 ); ?> class="fmo-checkbox" />
                        <span class="fmo-checkbox-text"><?php esc_html_e( 'Enable custom message', 'flexible-minimum-order' ); ?></span>
                    </label>
                    <p class="fmo-field-description"><?php esc_html_e( 'Enable custom message instead of the default one.', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </div>
                            
                                <div class="fmo-field" id="fmo-custom-message-field" style="<?php echo $custom_message_enabled ? '' : 'display: none;'; ?>">
                                    <div class="fmo-field-label">
                                        <label for="flexmior_min_order_message_text"><?php esc_html_e( 'Message Text', 'flexible-minimum-order' ); ?></label>
                                    </div>
                                    <div class="fmo-field-input">
                                        <textarea id="flexmior_min_order_message_text" name="flexmior_min_order_message_text" rows="3" class="fmo-textarea"><?php echo esc_textarea( $message ); ?></textarea>
                                        <p class="fmo-field-description">
                                            <?php esc_html_e( 'Customize the message shown to customers. Use placeholders:', 'flexible-minimum-order' ); ?><br>
                                            <code>{minimum_amount}</code>, <code>{current_amount}</code>, <code>{remaining_amount}</code>
                                        </p>
                                    </div>
                                </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label><?php esc_html_e( 'Category-based Rules', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <div class="fmo-coming-soon">
                                <div class="fmo-coming-soon-icon">🚧</div>
                                <div class="fmo-coming-soon-text">
                                    <strong><?php esc_html_e( 'Coming Soon!', 'flexible-minimum-order' ); ?></strong><br>
                                    <?php esc_html_e( 'This feature is currently under development.', 'flexible-minimum-order' ); ?>
                                </div>
                            </div>
                            <p class="fmo-field-description"><?php esc_html_e( 'Allow different minimum amounts for different product categories.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>

                        </div>
                    </div>
                    
                    <div class="fmo-settings-column fmo-visual-settings">
                        <div class="fmo-card">
                            <h2 class="fmo-card-title"><?php esc_html_e( 'Visual Settings', 'flexible-minimum-order' ); ?></h2>
                            <p class="fmo-section-subtitle"><?php esc_html_e( 'Customize the appearance of minimum order messages', 'flexible-minimum-order' ); ?></p>
                    
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_text_color"><?php esc_html_e( 'Text Color', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="color" id="flexmior_text_color" name="flexmior_text_color" value="<?php echo esc_attr( $text_color ); ?>" class="fmo-color-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the text color for minimum order messages.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_background_color"><?php esc_html_e( 'Background Color', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="color" id="flexmior_background_color" name="flexmior_background_color" value="<?php echo esc_attr( $background_color ); ?>" class="fmo-color-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the background color for minimum order messages.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_border_color"><?php esc_html_e( 'Border Color', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="color" id="flexmior_border_color" name="flexmior_border_color" value="<?php echo esc_attr( $border_color ); ?>" class="fmo-color-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the border color for minimum order messages.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_minimum_amount_color"><?php esc_html_e( '{minimum_amount} Color', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="color" id="flexmior_minimum_amount_color" name="flexmior_minimum_amount_color" value="<?php echo esc_attr( $minimum_amount_color ); ?>" class="fmo-color-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the color for the {minimum_amount} placeholder in messages. Leave empty to use default text color.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_current_amount_color"><?php esc_html_e( '{current_amount} Color', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="color" id="flexmior_current_amount_color" name="flexmior_current_amount_color" value="<?php echo esc_attr( $current_amount_color ); ?>" class="fmo-color-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the color for the {current_amount} placeholder in messages. Leave empty to use default text color.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_remaining_amount_color"><?php esc_html_e( '{remaining_amount} Color', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="color" id="flexmior_remaining_amount_color" name="flexmior_remaining_amount_color" value="<?php echo esc_attr( $remaining_amount_color ); ?>" class="fmo-color-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the color for the {remaining_amount} placeholder in messages. Leave empty to use default text color.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_font_family"><?php esc_html_e( 'Font Family', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <select id="flexmior_font_family" name="flexmior_font_family" class="fmo-select">
                                <option value="inherit" <?php selected( $font_family, 'inherit' ); ?>><?php esc_html_e( 'Inherit from theme', 'flexible-minimum-order' ); ?></option>
                                <option value="Arial, sans-serif" <?php selected( $font_family, 'Arial, sans-serif' ); ?>>Arial</option>
                                <option value="Helvetica, sans-serif" <?php selected( $font_family, 'Helvetica, sans-serif' ); ?>>Helvetica</option>
                                <option value="Georgia, serif" <?php selected( $font_family, 'Georgia, serif' ); ?>>Georgia</option>
                                <option value="Times New Roman, serif" <?php selected( $font_family, 'Times New Roman, serif' ); ?>>Times New Roman</option>
                                <option value="Verdana, sans-serif" <?php selected( $font_family, 'Verdana, sans-serif' ); ?>>Verdana</option>
                                <option value="Tahoma, sans-serif" <?php selected( $font_family, 'Tahoma, sans-serif' ); ?>>Tahoma</option>
                                <option value="Trebuchet MS, sans-serif" <?php selected( $font_family, 'Trebuchet MS, sans-serif' ); ?>>Trebuchet MS</option>
                                <option value="Courier New, monospace" <?php selected( $font_family, 'Courier New, monospace' ); ?>>Courier New</option>
                            </select>
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the font family for minimum order messages.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_font_size"><?php esc_html_e( 'Font Size', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="number" id="flexmior_font_size" name="flexmior_font_size" value="<?php echo esc_attr( $font_size ); ?>" min="10" max="24" class="fmo-input" />
                            <span class="fmo-unit">px</span>
                            <p class="fmo-field-description"><?php esc_html_e( 'Set the font size for minimum order messages (10-24px).', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_font_weight"><?php esc_html_e( 'Font Weight', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <select id="flexmior_font_weight" name="flexmior_font_weight" class="fmo-select">
                                <option value="normal" <?php selected( $font_weight, 'normal' ); ?>><?php esc_html_e( 'Normal', 'flexible-minimum-order' ); ?></option>
                                <option value="bold" <?php selected( $font_weight, 'bold' ); ?>><?php esc_html_e( 'Bold', 'flexible-minimum-order' ); ?></option>
                                <option value="lighter" <?php selected( $font_weight, 'lighter' ); ?>><?php esc_html_e( 'Light', 'flexible-minimum-order' ); ?></option>
                                <option value="bolder" <?php selected( $font_weight, 'bolder' ); ?>><?php esc_html_e( 'Bolder', 'flexible-minimum-order' ); ?></option>
                            </select>
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the font weight for minimum order messages.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                </div>
                        </div>
                    </div>
                </div>
                            
                            <div class="fmo-actions" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                                <button type="submit" name="flexmior_save_settings" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save All Settings', 'flexible-minimum-order' ); ?></button>
                                <button type="submit" name="flexmior_reset_settings" class="fmo-btn fmo-btn-danger" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to reset all settings to default values? This action cannot be undone.', 'flexible-minimum-order' ) ); ?>')"><?php esc_html_e( 'Reset to Default', 'flexible-minimum-order' ); ?></button>
                            </div>
                        </form>
                
                <div class="fmo-shortcode-section">
                    <div class="fmo-card">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Shortcode Usage', 'flexible-minimum-order' ); ?></h2>
                        <p><?php esc_html_e( 'Use this shortcode to display the minimum order notice anywhere on your site:', 'flexible-minimum-order' ); ?></p>
                        <code>[flexmior_minimum_order_notice]</code>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * HTML за страницата "За нас"
     */
    public function about_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap fmo-admin-about">
            <div class="fmo-about-hero">
                <h1 class="fmo-about-title"><?php esc_html_e( '100% Free WordPress Plugin', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-about-subtitle">
                    <?php esc_html_e( 'ShopBoost – WooCommerce Toolkit is a completely free plugin that provides essential tools to boost your WooCommerce store performance. No hidden costs, no premium versions, no subscriptions - just a powerful, free toolkit for your business.', 'flexible-minimum-order' ); ?>
                </p>
            </div>

            <div class="fmo-about-features">
                <h2 class="fmo-section-title"><?php esc_html_e( 'Plugin Features', 'flexible-minimum-order' ); ?></h2>
                <p class="fmo-section-subtitle"><?php esc_html_e( 'Everything you need to manage minimum order amounts effectively', 'flexible-minimum-order' ); ?></p>
                
                <div class="fmo-features-grid">
                    <div class="fmo-feature-card">
                        <div class="fmo-feature-icon">🎯</div>
                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Minimum Order Amount', 'flexible-minimum-order' ); ?></h3>
                        <p class="fmo-feature-description"><?php esc_html_e( 'Set a minimum order amount to increase your average order value and reduce small orders.', 'flexible-minimum-order' ); ?></p>
                    </div>
                    
                    <div class="fmo-feature-card">
                        <div class="fmo-feature-icon">📦</div>
                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Category-based Minimum Amount', 'flexible-minimum-order' ); ?></h3>
                        <p class="fmo-feature-description"><?php esc_html_e( 'Set different minimum amounts for different product categories to maximize profits for specific product types.', 'flexible-minimum-order' ); ?></p>
                    </div>
                    
                    <div class="fmo-feature-card">
                        <div class="fmo-feature-icon">🌍</div>
                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Multi-language Support', 'flexible-minimum-order' ); ?></h3>
                        <p class="fmo-feature-description"><?php esc_html_e( 'Fully translated to English with Bulgarian translation included. Easy to translate to other languages.', 'flexible-minimum-order' ); ?></p>
                    </div>
                    
                    <div class="fmo-feature-card">
                        <div class="fmo-feature-icon">🔒</div>
                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Secure & Safe', 'flexible-minimum-order' ); ?></h3>
                        <p class="fmo-feature-description"><?php esc_html_e( 'Built with security in mind. All inputs are validated and outputs are escaped to protect your site.', 'flexible-minimum-order' ); ?></p>
                    </div>
                    
                    <div class="fmo-feature-card">
                        <div class="fmo-feature-icon">⚡</div>
                        <h3 class="fmo-feature-title"><?php esc_html_e( 'High Performance', 'flexible-minimum-order' ); ?></h3>
                        <p class="fmo-feature-description"><?php esc_html_e( 'Optimized for speed and performance. Compatible with WooCommerce HPOS and all caching plugins.', 'flexible-minimum-order' ); ?></p>
                    </div>
                    
                    <div class="fmo-feature-card">
                        <div class="fmo-feature-icon">🎨</div>
                        <h3 class="fmo-feature-title"><?php esc_html_e( 'User Friendly', 'flexible-minimum-order' ); ?></h3>
                        <p class="fmo-feature-description"><?php esc_html_e( 'Simple and intuitive admin interface. Enable/disable functionality with one click.', 'flexible-minimum-order' ); ?></p>
                    </div>
                </div>
            </div>

            <div class="fmo-about-developer">
                <h2 class="fmo-section-title"><?php esc_html_e( 'About the Developer', 'flexible-minimum-order' ); ?></h2>
                <p class="fmo-section-subtitle"><?php esc_html_e( 'wpsupporting', 'flexible-minimum-order' ); ?></p>
                <p class="fmo-developer-description">
                    <?php esc_html_e( 'I create high-quality, free WordPress plugins to help businesses grow. This plugin was created to solve a real problem that many WooCommerce store owners face.', 'flexible-minimum-order' ); ?>
                </p>
                <div class="fmo-developer-actions">
                    <a href="https://wpsupporting.com" target="_blank" class="fmo-btn fmo-btn-primary">
                        <?php esc_html_e( 'Visit Website', 'flexible-minimum-order' ); ?>
                    </a>
                    <a href="https://wpsupporting.com/contact-us/" target="_blank" class="fmo-btn fmo-btn-secondary">
                        <?php esc_html_e( 'Contact Me', 'flexible-minimum-order' ); ?>
                    </a>
                </div>
            </div>

        </div>

        <?php
    }

    /**
     * HTML за страницата "Product Links"
     */
    public function product_links_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Проверяваме дали WooCommerce е активен
        if ( ! class_exists( 'WooCommerce' ) ) {
            echo '<div class="notice notice-error"><p>';
            esc_html_e( 'WooCommerce must be active to use this feature!', 'flexible-minimum-order' );
            echo '</p></div>';
            return;
        }

        // Обработваме запазването на настройките
        if ( isset( $_POST['flexmior_save_product_links'] ) ) {
            if ( isset( $_POST['flexmior_product_links_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_product_links_nonce'] ) ), 'flexmior_save_product_links' ) ) {
                $product_links_enabled = isset( $_POST['flexmior_product_links_enabled'] ) && $_POST['flexmior_product_links_enabled'] === '1' ? 1 : 0;
                update_option( 'flexmior_product_links_enabled', $product_links_enabled );
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
            }
        }

        // Вземаме текущата настройка
        $product_links_enabled = get_option( 'flexmior_product_links_enabled', 1 );

        // Вземаме всички продукти
        $products = wc_get_products( array(
            'limit'  => -1,
            'status' => 'publish',
        ) );

        // Генерираме линк ако е избран продукт
        $generated_link = '';
        $selected_product_id = 0;
        $selected_variation_id = 0;
        $selected_product = null;
        $variations = array();
        
        // GET parameters are used for displaying data only, not for form processing
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only GET parameters, no form submission
        if ( isset( $_GET['product_id'] ) && ! empty( $_GET['product_id'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only GET parameters, no form submission
            $selected_product_id = intval( wp_unslash( $_GET['product_id'] ) );
            $selected_product = wc_get_product( $selected_product_id );
            
            if ( $selected_product ) {
                // Проверяваме дали е variable продукт
                if ( $selected_product->is_type( 'variable' ) ) {
                    // Вземаме всички вариации
                    $variation_ids = $selected_product->get_children();
                    foreach ( $variation_ids as $variation_id ) {
                        $variation = wc_get_product( $variation_id );
                        if ( $variation && $variation->is_purchasable() ) {
                            $variations[ $variation_id ] = $variation;
                        }
                    }
                    
                    // Ако е избрана вариация, генерираме линк
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only GET parameters, no form submission
                    if ( isset( $_GET['variation_id'] ) && ! empty( $_GET['variation_id'] ) ) {
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only GET parameters, no form submission
                        $selected_variation_id = intval( wp_unslash( $_GET['variation_id'] ) );
                        if ( function_exists( 'flexmior' ) ) {
                            $generated_link = flexmior()->generate_direct_checkout_link( $selected_product_id, $selected_variation_id );
                        }
                    }
                } else {
                    // Обикновен продукт
                    if ( function_exists( 'flexmior' ) ) {
                        $generated_link = flexmior()->generate_direct_checkout_link( $selected_product_id );
                    }
                }
            }
        }
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title">Product Links</h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Generate direct checkout links for your products', 'flexible-minimum-order' ); ?></p>
            </div>

            <div class="fmo-settings-container">
                <div class="fmo-card">
                    <h2 class="fmo-card-title"><?php esc_html_e( 'Settings', 'flexible-minimum-order' ); ?></h2>
                    <p class="fmo-section-subtitle"><?php esc_html_e( 'Enable or disable direct checkout links feature', 'flexible-minimum-order' ); ?></p>

                    <form method="post" action="" class="fmo-form">
                        <?php wp_nonce_field( 'flexmior_save_product_links', 'flexmior_product_links_nonce' ); ?>
                        
                        <div class="fmo-field">
                            <div class="fmo-field-label">
                                <label for="flexmior_product_links_enabled"><?php esc_html_e( 'Direct Checkout Links', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <label class="fmo-checkbox-label">
                                    <input type="checkbox" id="flexmior_product_links_enabled" name="flexmior_product_links_enabled" value="1" <?php checked( $product_links_enabled, 1 ); ?> />
                                    <span class="fmo-checkbox-text"><?php esc_html_e( 'Enable direct checkout links', 'flexible-minimum-order' ); ?></span>
                                </label>
                                <p class="fmo-field-description"><?php esc_html_e( 'Enable the ability to generate direct checkout links for products.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>

                        <div class="fmo-actions">
                            <button type="submit" name="flexmior_save_product_links" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
                        </div>
                    </form>
                </div>

                <div class="fmo-card">
                    <h2 class="fmo-card-title"><?php esc_html_e( 'Generate Direct Checkout Link', 'flexible-minimum-order' ); ?></h2>
                    <p class="fmo-section-subtitle"><?php esc_html_e( 'Select a product to generate a link that adds it to cart and redirects directly to checkout', 'flexible-minimum-order' ); ?></p>

                    <?php if ( ! $product_links_enabled ) : ?>
                        <div class="notice notice-warning inline" style="margin: 15px 0;">
                            <p><?php esc_html_e( 'Direct checkout links feature is disabled. Please enable it above to generate links.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    <?php endif; ?>

                    <form method="get" action="" class="fmo-form" <?php echo $product_links_enabled ? '' : 'style="opacity: 0.5; pointer-events: none;"'; ?>>
                        <input type="hidden" name="page" value="flexmior-product-links" />
                        
                        <div class="fmo-field">
                            <div class="fmo-field-label">
                                <label for="product_id"><?php esc_html_e( 'Select Product', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <select id="product_id" name="product_id" class="fmo-select">
                                    <option value=""><?php esc_html_e( '-- Select a product --', 'flexible-minimum-order' ); ?></option>
                                    <?php foreach ( $products as $product ) : ?>
                                        <?php
                                        $product_price = $product->get_price();
                                        $formatted_price = $product_price > 0 ? wc_price( $product_price, array( 'decimals' => 2 ) ) : esc_html__( 'Free', 'flexible-minimum-order' );
                                        // Премахваме HTML таговете от цената за dropdown
                                        $clean_price = wp_strip_all_tags( $formatted_price );
                                        ?>
                                        <option value="<?php echo esc_attr( $product->get_id() ); ?>" <?php selected( $selected_product_id, $product->get_id() ); ?>>
                                            <?php echo esc_html( $product->get_name() ); ?> - <?php echo esc_html( $clean_price ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="fmo-field-description"><?php esc_html_e( 'Choose a product to generate a direct checkout link.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>

                        <?php if ( $selected_product && $selected_product->is_type( 'variable' ) && ! empty( $variations ) ) : ?>
                            <div class="fmo-field" id="fmo-variation-field">
                                <div class="fmo-field-label">
                                    <label for="variation_id"><?php esc_html_e( 'Select Variation', 'flexible-minimum-order' ); ?></label>
                                </div>
                                <div class="fmo-field-input">
                                    <select id="variation_id" name="variation_id" class="fmo-select">
                                        <option value=""><?php esc_html_e( '-- Select a variation --', 'flexible-minimum-order' ); ?></option>
                                        <?php foreach ( $variations as $variation_id => $variation ) : ?>
                                            <?php
                                            $variation_name = $variation->get_name();
                                            $variation_price = $variation->get_price();
                                            $variation_attributes = wc_get_formatted_variation( $variation, true );
                                            $formatted_variation_price = $variation_price > 0 ? wc_price( $variation_price, array( 'decimals' => 2 ) ) : esc_html__( 'Free', 'flexible-minimum-order' );
                                            $clean_variation_price = wp_strip_all_tags( $formatted_variation_price );
                                            ?>
                                            <option value="<?php echo esc_attr( $variation_id ); ?>" <?php selected( $selected_variation_id, $variation_id ); ?>>
                                                <?php echo esc_html( $variation_name ); ?> - <?php echo esc_html( $clean_variation_price ); ?>
                                                <?php if ( $variation_attributes ) : ?>
                                                    (<?php echo esc_html( $variation_attributes ); ?>)
                                                <?php endif; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="fmo-field-description"><?php esc_html_e( 'Choose a variation for variable products.', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="fmo-actions">
                            <button type="submit" class="fmo-btn fmo-btn-primary" id="fmo-generate-btn"><?php esc_html_e( 'Generate Link', 'flexible-minimum-order' ); ?></button>
                        </div>
                    </form>

                    <?php if ( ! empty( $generated_link ) ) : ?>
                        <div class="fmo-field">
                            <div class="fmo-field-label">
                                <label for="generated_link"><?php esc_html_e( 'Generated Link', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <div class="fmo-link-input-group">
                                    <input type="text" id="generated_link" value="<?php echo esc_url( $generated_link ); ?>" readonly class="fmo-input fmo-link-input" />
                                    <button type="button" class="fmo-btn fmo-btn-secondary fmo-copy-btn" onclick="flexmiorCopyToClipboard()"><?php esc_html_e( 'Copy', 'flexible-minimum-order' ); ?></button>
                                </div>
                                <p class="fmo-field-description"><?php esc_html_e( 'This link will add the product to cart and redirect to checkout page.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="fmo-card">
                    <h2 class="fmo-card-title"><?php esc_html_e( 'How It Works', 'flexible-minimum-order' ); ?></h2>
                    <p class="fmo-section-subtitle"><?php esc_html_e( 'Learn how to use direct checkout links effectively', 'flexible-minimum-order' ); ?></p>
                    <ul class="fmo-instructions-list">
                        <li><?php esc_html_e( 'Select a product from the dropdown above', 'flexible-minimum-order' ); ?></li>
                        <li><?php esc_html_e( 'Click "Generate Link" to create a direct checkout link', 'flexible-minimum-order' ); ?></li>
                        <li><?php esc_html_e( 'Copy the generated link and use it anywhere (emails, social media, etc.)', 'flexible-minimum-order' ); ?></li>
                        <li><?php esc_html_e( 'When customers click the link, the product will be added to cart and they will be redirected to checkout', 'flexible-minimum-order' ); ?></li>
                        <li><?php esc_html_e( 'If the cart already has items, they will be preserved', 'flexible-minimum-order' ); ?></li>
                    </ul>
                </div>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            // Проверяваме дали има variable продукт избран
            var selectedProductId = $('#product_id').val();
            var variationField = $('#fmo-variation-field');
            var generateBtn = $('#fmo-generate-btn');
            
            // Функция за проверка дали продуктът е variable
            function checkIfVariableProduct() {
                var productId = $('#product_id').val();
                if (!productId) {
                    variationField.hide();
                    return;
                }
                
                // Проверяваме дали вече има вариации за този продукт
                var hasVariations = variationField.length > 0 && variationField.find('select option').length > 1;
                
                if (hasVariations) {
                    variationField.show();
                    // Изискваме избор на вариация
                    generateBtn.prop('disabled', !$('#variation_id').val());
                } else {
                    variationField.hide();
                    generateBtn.prop('disabled', false);
                }
            }
            
            // При промяна на продукта, презареждаме страницата за да заредим вариациите
            $('#product_id').on('change', function() {
                var productId = $(this).val();
                if (productId) {
                    // Презареждаме страницата с избрания продукт
                    var url = new URL(window.location.href);
                    url.searchParams.set('product_id', productId);
                    url.searchParams.delete('variation_id');
                    window.location.href = url.toString();
                } else {
                    // Премахваме параметрите
                    var url = new URL(window.location.href);
                    url.searchParams.delete('product_id');
                    url.searchParams.delete('variation_id');
                    window.location.href = url.toString();
                }
            });
            
            // При промяна на вариацията, активираме бутона
            $('#variation_id').on('change', function() {
                if ($(this).val()) {
                    generateBtn.prop('disabled', false);
                } else {
                    generateBtn.prop('disabled', true);
                }
            });
            
            // Инициализация
            checkIfVariableProduct();
            
            // Copy to clipboard функция
            window.flexmiorCopyToClipboard = function() {
                var copyText = document.getElementById('generated_link');
                if ( ! copyText ) {
                    return;
                }
                copyText.select();
                copyText.setSelectionRange(0, 99999);
                try {
                    document.execCommand('copy');
                    var btn = document.querySelector('.fmo-copy-btn');
                    if ( btn ) {
                        var originalText = btn.textContent;
                        btn.textContent = '<?php echo esc_js( __( 'Copied!', 'flexible-minimum-order' ) ); ?>';
                        setTimeout(function() {
                            btn.textContent = originalText;
                        }, 2000);
                    }
                } catch (err) {
                    alert('<?php echo esc_js( __( 'Failed to copy link. Please copy manually.', 'flexible-minimum-order' ) ); ?>');
                }
            };
        });
        </script>
        <?php
    }

    /**
     * HTML за страницата Auto Add Product
     */
    public function auto_add_product_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Проверяваме дали WooCommerce е активен
        if ( ! class_exists( 'WooCommerce' ) ) {
            echo '<div class="notice notice-error"><p>';
            esc_html_e( 'WooCommerce must be active to use this feature!', 'flexible-minimum-order' );
            echo '</p></div>';
            return;
        }

        // Обработваме запазването на настройките
        if ( isset( $_POST['flexmior_save_auto_add'] ) ) {
            if ( isset( $_POST['flexmior_auto_add_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_auto_add_nonce'] ) ), 'flexmior_save_auto_add' ) ) {
                $auto_add_enabled = isset( $_POST['flexmior_auto_add_enabled'] ) && $_POST['flexmior_auto_add_enabled'] === '1' ? 1 : 0;
                $auto_add_remove_below = isset( $_POST['flexmior_auto_add_remove_below'] ) && $_POST['flexmior_auto_add_remove_below'] === '1' ? 1 : 0;
                $auto_add_hide_product = isset( $_POST['flexmior_auto_add_hide_product'] ) && $_POST['flexmior_auto_add_hide_product'] === '1' ? 1 : 0;

                // Обработваме множество продукти
                $auto_add_products = array();
                if ( isset( $_POST['flexmior_auto_add_products'] ) && is_array( $_POST['flexmior_auto_add_products'] ) ) {
                    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- We sanitize each element in the loop
                    $unslashed_products = wp_unslash( $_POST['flexmior_auto_add_products'] );
                    foreach ( $unslashed_products as $product_data ) {
                        $product_id = isset( $product_data['product_id'] ) ? intval( $product_data['product_id'] ) : 0;
                        
                        // Ако product_id е 0 или -1, това е "Discount Only" (без продукт)
                        // Ако product_id > 0, това е нормален продукт
                        // Пропускаме само ако няма threshold или discount_value
                        $threshold = isset( $product_data['threshold'] ) && $product_data['threshold'] !== '' ? (float) sanitize_text_field( $product_data['threshold'] ) : 0;
                        $discount_type = isset( $product_data['discount_type'] ) ? sanitize_text_field( $product_data['discount_type'] ) : 'percent';
                        $discount_value = isset( $product_data['discount_value'] ) && $product_data['discount_value'] !== '' ? (float) sanitize_text_field( $product_data['discount_value'] ) : 0;

                        // За "Discount Only" (product_id = 0), трябва да има threshold и discount_value
                        if ( $product_id === 0 && ( $threshold <= 0 || $discount_value <= 0 ) ) {
                            continue;
                        }
                        
                        // За нормални продукти, трябва да има product_id и threshold
                        if ( $product_id > 0 && $threshold <= 0 ) {
                            continue;
                        }

                        // Валидираме discount_type
                        if ( ! in_array( $discount_type, array( 'percent', 'fixed', 'price' ), true ) ) {
                            $discount_type = 'percent';
                        }

                        $auto_add_products[] = array(
                            'product_id'    => $product_id, // 0 = Discount Only, >0 = Product ID
                            'threshold'     => $threshold,
                            'discount_type' => $discount_type,
                            'discount_value' => $discount_value,
                        );
                    }
                }

                update_option( 'flexmior_auto_add_enabled', $auto_add_enabled );
                update_option( 'flexmior_auto_add_remove_below', $auto_add_remove_below );
                update_option( 'flexmior_auto_add_hide_product', $auto_add_hide_product );
                update_option( 'flexmior_auto_add_products', $auto_add_products );

                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
            }
        }

        // Вземаме текущите настройки
        $auto_add_enabled = get_option( 'flexmior_auto_add_enabled', 0 );
        $auto_add_remove_below = get_option( 'flexmior_auto_add_remove_below', 0 );
        $auto_add_hide_product = get_option( 'flexmior_auto_add_hide_product', 0 );
        $auto_add_products = get_option( 'flexmior_auto_add_products', array() );
        
        // Миграция от стари настройки (за обратна съвместимост)
        if ( empty( $auto_add_products ) ) {
            $old_product_id = get_option( 'flexmior_auto_add_product_id', 0 );
            $old_threshold = get_option( 'flexmior_auto_add_threshold', 0 );
            $old_discount_type = get_option( 'flexmior_auto_add_discount_type', 'percent' );
            $old_discount_value = get_option( 'flexmior_auto_add_discount_value', 0 );
            
            if ( $old_product_id > 0 && $old_threshold > 0 ) {
                $auto_add_products = array(
                    array(
                        'product_id'    => $old_product_id,
                        'threshold'     => $old_threshold,
                        'discount_type' => $old_discount_type,
                        'discount_value' => $old_discount_value,
                    ),
                );
                update_option( 'flexmior_auto_add_products', $auto_add_products );
            }
        }

        // Вземаме всички продукти
        $products = wc_get_products( array(
            'limit'  => -1,
            'status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
        ) );
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'Auto Add Product to Cart', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Automatically add a product to cart when customers reach a certain amount', 'flexible-minimum-order' ); ?></p>
            </div>

            <div class="fmo-settings-container">
                <div class="fmo-card">
                    <h2 class="fmo-card-title"><?php esc_html_e( 'Settings', 'flexible-minimum-order' ); ?></h2>
                    <p class="fmo-section-subtitle"><?php esc_html_e( 'Configure automatic product addition to cart', 'flexible-minimum-order' ); ?></p>

                    <form method="post" action="" class="fmo-form">
                        <?php wp_nonce_field( 'flexmior_save_auto_add', 'flexmior_auto_add_nonce' ); ?>

                        <div class="fmo-field">
                            <div class="fmo-field-label">
                                <label for="flexmior_auto_add_enabled"><?php esc_html_e( 'Enable Auto Add Product', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <label class="fmo-checkbox-label">
                                    <input type="checkbox" id="flexmior_auto_add_enabled" name="flexmior_auto_add_enabled" value="1" <?php checked( $auto_add_enabled, 1 ); ?> class="fmo-checkbox" />
                                    <span class="fmo-checkbox-text"><?php esc_html_e( 'Enable automatic product addition', 'flexible-minimum-order' ); ?></span>
                                </label>
                                <p class="fmo-field-description"><?php esc_html_e( 'Automatically add a product to cart when a certain amount is reached.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>

                        <div class="fmo-field" id="fmo-auto-add-hide-field" style="<?php echo $auto_add_enabled ? '' : 'display: none;'; ?>">
                            <div class="fmo-field-label">
                                <label for="flexmior_auto_add_hide_product"><?php esc_html_e( 'Hide Products from Shop', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <label class="fmo-checkbox-label">
                                    <input type="checkbox" id="flexmior_auto_add_hide_product" name="flexmior_auto_add_hide_product" value="1" <?php checked( $auto_add_hide_product, 1 ); ?> />
                                    <span class="fmo-checkbox-text"><?php esc_html_e( 'Hide products from shop pages', 'flexible-minimum-order' ); ?></span>
                                </label>
                                <p class="fmo-field-description"><?php esc_html_e( 'Hide selected products from shop, category, and search pages. They will only be visible in cart when automatically added.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>

                        <div class="fmo-field" id="fmo-auto-add-remove-field" style="<?php echo $auto_add_enabled ? '' : 'display: none;'; ?>">
                            <div class="fmo-field-label">
                                <label for="flexmior_auto_add_remove_below"><?php esc_html_e( 'Remove Products When Below Threshold', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <label class="fmo-checkbox-label">
                                    <input type="checkbox" id="flexmior_auto_add_remove_below" name="flexmior_auto_add_remove_below" value="1" <?php checked( $auto_add_remove_below, 1 ); ?> />
                                    <span class="fmo-checkbox-text"><?php esc_html_e( 'Remove products from cart if amount falls below threshold', 'flexible-minimum-order' ); ?></span>
                                </label>
                                <p class="fmo-field-description"><?php esc_html_e( 'If enabled, products will be automatically removed from cart when the cart total falls below their threshold amount.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>

                        <div class="fmo-field" id="fmo-auto-add-products-field" style="<?php echo $auto_add_enabled ? '' : 'display: none;'; ?>">
                            <div class="fmo-field-label">
                                <label><?php esc_html_e( 'Products Configuration', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <table id="fmo-auto-add-products-table" class="wp-list-table widefat fixed striped">
                                    <thead>
                                        <tr>
                                            <th class="fmo-col-product"><?php esc_html_e( 'Product', 'flexible-minimum-order' ); ?></th>
                                            <th class="fmo-col-threshold"><?php esc_html_e( 'Add at Amount', 'flexible-minimum-order' ); ?></th>
                                            <th class="fmo-col-discount-type"><?php esc_html_e( 'Discount Type', 'flexible-minimum-order' ); ?></th>
                                            <th class="fmo-col-discount-value"><?php esc_html_e( 'Discount Value', 'flexible-minimum-order' ); ?></th>
                                            <th class="fmo-col-actions"><?php esc_html_e( 'Actions', 'flexible-minimum-order' ); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody id="fmo-auto-add-products-tbody">
                                        <?php if ( ! empty( $auto_add_products ) ) : ?>
                                            <?php foreach ( $auto_add_products as $index => $product_data ) : ?>
                                                <tr class="fmo-product-row" data-index="<?php echo esc_attr( $index ); ?>">
                                                    <td>
                                                        <select name="flexmior_auto_add_products[<?php echo esc_attr( $index ); ?>][product_id]" class="fmo-select fmo-product-select" required>
                                                            <option value="0" <?php selected( $product_data['product_id'], 0 ); ?>><?php esc_html_e( '-- Discount Only (No Product) --', 'flexible-minimum-order' ); ?></option>
                                                            <?php
                                                            foreach ( $products as $product ) {
                                                                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() already returns escaped HTML
                                                                $selected = selected( $product_data['product_id'], $product->get_id(), false );
                                                                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $selected already escaped by selected() function
                                                                echo '<option value="' . esc_attr( $product->get_id() ) . '" ' . $selected . '>' . esc_html( $product->get_name() ) . ' (ID: ' . esc_html( $product->get_id() ) . ')</option>';
                                                            }
                                                            ?>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="number" name="flexmior_auto_add_products[<?php echo esc_attr( $index ); ?>][threshold]" value="<?php echo esc_attr( $product_data['threshold'] ); ?>" min="0" step="0.01" class="fmo-input fmo-threshold-input" placeholder="50.00" required />
                                                    </td>
                                                    <td>
                                                        <select name="flexmior_auto_add_products[<?php echo esc_attr( $index ); ?>][discount_type]" class="fmo-select fmo-discount-type-select">
                                                            <option value="percent" <?php selected( $product_data['discount_type'], 'percent' ); ?>><?php esc_html_e( 'Percentage (%)', 'flexible-minimum-order' ); ?></option>
                                                            <option value="fixed" <?php selected( $product_data['discount_type'], 'fixed' ); ?>><?php esc_html_e( 'Fixed Amount', 'flexible-minimum-order' ); ?></option>
                                                            <option value="price" <?php selected( $product_data['discount_type'], 'price' ); ?>><?php esc_html_e( 'Set Price', 'flexible-minimum-order' ); ?></option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="number" name="flexmior_auto_add_products[<?php echo esc_attr( $index ); ?>][discount_value]" value="<?php echo esc_attr( $product_data['discount_value'] ); ?>" min="0" step="0.01" class="fmo-input fmo-discount-value-input" placeholder="0.00" />
                                                    </td>
                                                    <td>
                                                        <button type="button" class="button fmo-remove-product-row"><?php esc_html_e( 'Remove', 'flexible-minimum-order' ); ?></button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else : ?>
                                            <tr class="fmo-product-row" data-index="0">
                                                <td>
                                                    <select name="flexmior_auto_add_products[0][product_id]" class="fmo-select fmo-product-select" required>
                                                        <option value="0"><?php esc_html_e( '-- Discount Only (No Product) --', 'flexible-minimum-order' ); ?></option>
                                                        <?php
                                                        foreach ( $products as $product ) {
                                                            echo '<option value="' . esc_attr( $product->get_id() ) . '">' . esc_html( $product->get_name() ) . ' (ID: ' . esc_html( $product->get_id() ) . ')</option>';
                                                        }
                                                        ?>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="number" name="flexmior_auto_add_products[0][threshold]" value="" min="0" step="0.01" class="fmo-input fmo-threshold-input" placeholder="50.00" required />
                                                </td>
                                                <td>
                                                    <select name="flexmior_auto_add_products[0][discount_type]" class="fmo-select fmo-discount-type-select">
                                                        <option value="percent"><?php esc_html_e( 'Percentage (%)', 'flexible-minimum-order' ); ?></option>
                                                        <option value="fixed"><?php esc_html_e( 'Fixed Amount', 'flexible-minimum-order' ); ?></option>
                                                        <option value="price"><?php esc_html_e( 'Set Price', 'flexible-minimum-order' ); ?></option>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="number" name="flexmior_auto_add_products[0][discount_value]" value="" min="0" step="0.01" class="fmo-input fmo-discount-value-input" placeholder="0.00" />
                                                </td>
                                                <td>
                                                    <button type="button" class="button fmo-remove-product-row"><?php esc_html_e( 'Remove', 'flexible-minimum-order' ); ?></button>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                                <button type="button" id="fmo-add-product-row" class="button button-secondary" style="margin-top: 10px;"><?php esc_html_e( '+ Add Product', 'flexible-minimum-order' ); ?></button>
                                <p class="fmo-field-description" style="margin-top: 10px;">
                                    <?php esc_html_e( 'Configure multiple products to be automatically added at different cart amounts, or apply discounts only without adding products. Each row can have its own threshold and discount settings.', 'flexible-minimum-order' ); ?><br>
                                    <strong><?php esc_html_e( 'Product Options:', 'flexible-minimum-order' ); ?></strong><br>
                                    • <?php esc_html_e( 'Discount Only (No Product): Apply a discount to the entire cart when threshold is reached, without adding any product.', 'flexible-minimum-order' ); ?><br>
                                    • <?php esc_html_e( 'Select Product: Automatically add a specific product to cart when threshold is reached.', 'flexible-minimum-order' ); ?><br>
                                    <strong><?php esc_html_e( 'Discount Types:', 'flexible-minimum-order' ); ?></strong><br>
                                    • <?php esc_html_e( 'Percentage: Apply a percentage discount (e.g., 10 for 10%)', 'flexible-minimum-order' ); ?><br>
                                    • <?php esc_html_e( 'Fixed Amount: Apply a fixed discount amount (e.g., 5.00)', 'flexible-minimum-order' ); ?><br>
                                    • <?php esc_html_e( 'Set Price: Set a specific price for the product (e.g., 20.00) - Only for products, not for Discount Only', 'flexible-minimum-order' ); ?><br>
                                    <strong><?php esc_html_e( 'Note:', 'flexible-minimum-order' ); ?></strong> <?php esc_html_e( 'You can remove all rows if you want to disable automatic additions temporarily while keeping the feature enabled.', 'flexible-minimum-order' ); ?>
                                </p>
                            </div>
                        </div>

                        <div class="fmo-actions">
                            <button type="submit" name="flexmior_save_auto_add" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
                        </div>
                    </form>
                </div>

                <div class="fmo-card">
                    <h2 class="fmo-card-title"><?php esc_html_e( 'How It Works', 'flexible-minimum-order' ); ?></h2>
                    <div class="fmo-instructions-list">
                        <ol>
                            <li><?php esc_html_e( 'Enable the feature by checking the "Enable Auto Add Product" checkbox.', 'flexible-minimum-order' ); ?></li>
                            <li><?php esc_html_e( 'Add products to the table using the "+ Add Product" button.', 'flexible-minimum-order' ); ?></li>
                            <li><?php esc_html_e( 'For each product, set the cart amount threshold when it should be added (e.g., 50.00).', 'flexible-minimum-order' ); ?></li>
                            <li><?php esc_html_e( 'Configure discount type and value for each product (Percentage, Fixed Amount, or Set Price).', 'flexible-minimum-order' ); ?></li>
                            <li><?php esc_html_e( 'Optionally, hide products from shop pages so they only appear in cart when automatically added.', 'flexible-minimum-order' ); ?></li>
                            <li><?php esc_html_e( 'When a customer\'s cart total reaches or exceeds a product\'s threshold, that product will be automatically added with the configured discount.', 'flexible-minimum-order' ); ?></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * HTML за страницата "URL Transliteration"
     */
    public function url_transliteration_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Обработваме ръчната транслитерация
        if ( isset( $_POST['flexmior_apply_transliteration'] ) ) {
            if ( isset( $_POST['flexmior_transliteration_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_transliteration_nonce'] ) ), 'flexmior_apply_transliteration' ) ) {
                $selected_urls_to_transliterate = isset( $_POST['flexmior_urls_to_transliterate'] ) ? array_map( 'esc_url_raw', wp_unslash( $_POST['flexmior_urls_to_transliterate'] ) ) : array();
                
                if ( ! empty( $selected_urls_to_transliterate ) ) {
                    $transliterated_count = $this->apply_manual_transliteration( $selected_urls_to_transliterate );
                    echo '<div class="notice notice-success is-dismissible"><p>' . sprintf( esc_html__( 'Successfully transliterated %d URLs!', 'flexible-minimum-order' ), absint( $transliterated_count ) ) . '</p></div>';
                } else {
                    echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Please select at least one URL to transliterate.', 'flexible-minimum-order' ) . '</p></div>';
                }
            }
        }

        // Обработваме запазването на настройките
        if ( isset( $_POST['flexmior_save_url_transliteration'] ) ) {
            if ( isset( $_POST['flexmior_url_transliteration_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_url_transliteration_nonce'] ) ), 'flexmior_save_url_transliteration' ) ) {
                $url_transliteration_enabled = isset( $_POST['flexmior_url_transliteration_enabled'] ) && $_POST['flexmior_url_transliteration_enabled'] === '1' ? 1 : 0;
                
                // Запазваме персонализираните мапвания на буквите
                $custom_mappings = array();
                if ( isset( $_POST['flexmior_custom_mappings'] ) && is_array( $_POST['flexmior_custom_mappings'] ) ) {
                    foreach ( wp_unslash( $_POST['flexmior_custom_mappings'] ) as $bg_char => $lat_char ) {
                        $bg_char = sanitize_text_field( $bg_char );
                        $lat_char = sanitize_text_field( $lat_char );
                        if ( ! empty( $bg_char ) && ! empty( $lat_char ) ) {
                            $custom_mappings[ $bg_char ] = $lat_char;
                        }
                    }
                }
                
                $auto_scan_enabled = isset( $_POST['flexmior_auto_scan_enabled'] ) && $_POST['flexmior_auto_scan_enabled'] === '1' ? 1 : 0;
                $auto_scan_interval = isset( $_POST['flexmior_auto_scan_interval'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_auto_scan_interval'] ) ) : '1hour';
                
                update_option( 'flexmior_url_transliteration_enabled', $url_transliteration_enabled );
                update_option( 'flexmior_auto_scan_enabled', $auto_scan_enabled );
                update_option( 'flexmior_auto_scan_interval', $auto_scan_interval );
                update_option( 'flexmior_custom_mappings', $custom_mappings );
                
                // Управление на scheduled event
                $this->manage_auto_scan_schedule( $auto_scan_enabled, $auto_scan_interval );
                
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
            }
        }

        // Вземаме текущите настройки
        $url_transliteration_enabled = get_option( 'flexmior_url_transliteration_enabled', 0 );
        $auto_scan_enabled = get_option( 'flexmior_auto_scan_enabled', 0 );
        $auto_scan_interval = get_option( 'flexmior_auto_scan_interval', '1hour' );
        $custom_mappings = get_option( 'flexmior_custom_mappings', array() );
        
        // Стандартни мапвания на български букви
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
        
        // Обединяваме стандартните с персонализираните
        $all_mappings = array_merge( $default_mappings, $custom_mappings );
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'URL Transliteration', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Convert Bulgarian Cyrillic characters in URLs to Latin characters. Scan and transliterate all links or selected links only.', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <div class="fmo-settings-container">
                <form method="post" action="" class="fmo-form">
                    <?php wp_nonce_field( 'flexmior_save_url_transliteration', 'flexmior_url_transliteration_nonce' ); ?>
                    
                    <div class="fmo-card">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Basic Settings', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-section-subtitle"><?php esc_html_e( 'Configure URL transliteration functionality', 'flexible-minimum-order' ); ?></p>
                        
                        <div class="fmo-field">
                            <div class="fmo-field-label">
                                <label for="flexmior_url_transliteration_enabled"><?php esc_html_e( 'Enable URL Transliteration', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <label class="fmo-toggle-switch">
                                    <input type="checkbox" id="flexmior_url_transliteration_enabled" name="flexmior_url_transliteration_enabled" value="1" <?php checked( $url_transliteration_enabled, 1 ); ?> />
                                    <span class="fmo-toggle-slider"></span>
                                </label>
                                <p class="fmo-field-description"><?php esc_html_e( 'Enable or disable URL transliteration functionality.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fmo-field">
                            <div class="fmo-field-label">
                                <label for="flexmior_auto_scan_enabled"><?php esc_html_e( 'Automatic Scanning', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <label class="fmo-toggle-switch">
                                    <input type="checkbox" id="flexmior_auto_scan_enabled" name="flexmior_auto_scan_enabled" value="1" <?php checked( $auto_scan_enabled, 1 ); ?> />
                                    <span class="fmo-toggle-slider"></span>
                                </label>
                                <p class="fmo-field-description"><?php esc_html_e( 'If enabled, the site will automatically scan and transliterate URLs with Bulgarian characters at specified intervals.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fmo-field" id="auto-scan-settings" style="<?php echo $auto_scan_enabled ? '' : 'display: none;'; ?>">
                            <div class="fmo-field-label">
                                <label for="flexmior_auto_scan_interval"><?php esc_html_e( 'Scan Interval', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                                    <select id="flexmior_auto_scan_interval" name="flexmior_auto_scan_interval" class="fmo-select" style="width: 200px;">
                                        <option value="1hour" <?php selected( $auto_scan_interval, '1hour' ); ?>><?php esc_html_e( 'Every 1 Hour', 'flexible-minimum-order' ); ?></option>
                                        <option value="1day" <?php selected( $auto_scan_interval, '1day' ); ?>><?php esc_html_e( 'Every 1 Day', 'flexible-minimum-order' ); ?></option>
                                        <option value="7days" <?php selected( $auto_scan_interval, '7days' ); ?>><?php esc_html_e( 'Every 7 Days', 'flexible-minimum-order' ); ?></option>
                                        <option value="15days" <?php selected( $auto_scan_interval, '15days' ); ?>><?php esc_html_e( 'Every 15 Days', 'flexible-minimum-order' ); ?></option>
                                    </select>
                                    <button type="button" id="flexmior-run-scan-now" class="fmo-btn fmo-btn-secondary" style="margin: 0;"><?php esc_html_e( 'Run Scan Now', 'flexible-minimum-order' ); ?></button>
                                </div>
                                <p class="fmo-field-description" style="margin-top: 10px;"><?php esc_html_e( 'How often to automatically scan and transliterate URLs with Bulgarian characters.', 'flexible-minimum-order' ); ?></p>
                                <p class="fmo-field-description" style="margin-top: 5px;"><?php esc_html_e( 'Click "Run Scan Now" to manually trigger a scan and transliteration of all URLs with Bulgarian characters.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Manual Transliteration Section -->
                    <div class="fmo-card" style="margin-top: 30px;">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Manual Transliteration', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-section-subtitle"><?php esc_html_e( 'Scan your site for URLs with Bulgarian characters and manually select which ones to transliterate', 'flexible-minimum-order' ); ?></p>
                        
                        <div class="fmo-field" style="margin-bottom: 20px;">
                            <button type="button" id="flexmior-scan-urls" class="fmo-btn fmo-btn-secondary"><?php esc_html_e( 'Scan Site for URLs', 'flexible-minimum-order' ); ?></button>
                            <p class="fmo-field-description"><?php esc_html_e( 'Click to scan your site for all URLs containing Bulgarian Cyrillic characters.', 'flexible-minimum-order' ); ?></p>
                        </div>
                        
                        <div id="flexmior-urls-list" style="display: none;">
                            <form method="post" action="" id="flexmior-transliteration-form">
                                <?php wp_nonce_field( 'flexmior_apply_transliteration', 'flexmior_transliteration_nonce' ); ?>
                                
                                <div style="margin-bottom: 15px;">
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                        <input type="checkbox" id="flexmior-select-all-urls" />
                                        <strong><?php esc_html_e( 'Select All', 'flexible-minimum-order' ); ?></strong>
                                    </label>
                                </div>
                                
                                <div id="flexmior-urls-table-container" style="max-height: 500px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 10px;">
                                    <table class="wp-list-table widefat fixed striped" id="flexmior-urls-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 40px;">
                                                    <input type="checkbox" id="flexmior-select-all-checkbox" />
                                                </th>
                                                <th><?php esc_html_e( 'Original URL', 'flexible-minimum-order' ); ?></th>
                                                <th><?php esc_html_e( 'Transliterated URL', 'flexible-minimum-order' ); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody id="flexmior-urls-table-body">
                                            <!-- URLs will be loaded here via JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div class="fmo-actions" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                                    <button type="submit" name="flexmior_apply_transliteration" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Apply Transliteration to Selected URLs', 'flexible-minimum-order' ); ?></button>
                                </div>
                            </form>
                        </div>
                        
                        <div id="flexmior-scan-loading" style="display: none; text-align: center; padding: 20px;">
                            <span class="spinner is-active" style="float: none; margin: 0 auto;"></span>
                            <p><?php esc_html_e( 'Scanning site for URLs...', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-card" style="width: 100%; max-width: 100%; box-sizing: border-box; margin-top: 30px;">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Character Mapping', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-section-subtitle"><?php esc_html_e( 'Customize how Bulgarian Cyrillic characters are transliterated to Latin characters', 'flexible-minimum-order' ); ?></p>
                        
                        <div class="fmo-field" style="width: 100%; max-width: 100%; box-sizing: border-box;">
                            <div class="fmo-field-label">
                                <label><?php esc_html_e( 'Default Character Mappings', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input" style="width: 100%; max-width: 100%; box-sizing: border-box;">
                                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 20px; width: 100%; max-width: 100%; box-sizing: border-box;">
                                    <?php
                                    foreach ( $default_mappings as $bg_char => $lat_char ) {
                                        $custom_value = isset( $custom_mappings[ $bg_char ] ) ? $custom_mappings[ $bg_char ] : '';
                                        ?>
                                        <div style="display: flex; align-items: center; gap: 8px; padding: 8px; background: #f8f9fa; border-radius: 4px; width: 100%;">
                                            <span style="font-weight: bold; min-width: 25px; text-align: center; font-size: 14px; flex-shrink: 0;"><?php echo esc_html( $bg_char ); ?></span>
                                            <span style="color: #666; flex-shrink: 0;">→</span>
                                            <input type="text" 
                                                   name="flexmior_custom_mappings[<?php echo esc_attr( $bg_char ); ?>]" 
                                                   value="<?php echo esc_attr( $custom_value ? $custom_value : $lat_char ); ?>" 
                                                   maxlength="10" 
                                                   style="flex: 1; min-width: 0; padding: 4px; border: 1px solid #ddd; border-radius: 3px; font-size: 13px;"
                                                   placeholder="<?php echo esc_attr( $lat_char ); ?>" />
                                        </div>
                                        <?php
                                    }
                                    ?>
                                </div>
                                <p class="fmo-field-description"><?php esc_html_e( 'Modify the transliteration mapping for any Bulgarian character. Leave empty to use the default mapping. Changes will apply to all future transliterations.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="fmo-actions" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                        <button type="submit" name="flexmior_save_url_transliteration" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
                    </div>
                </form>
            </div>
        </div>
        <script>
        jQuery(document).ready(function($) {
            // Показване/скриване на настройките за автоматично сканиране
            $('#flexmior_auto_scan_enabled').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#auto-scan-settings').slideDown();
                } else {
                    $('#auto-scan-settings').slideUp();
                }
            });
            
            // Run Scan Now бутон
            $('#flexmior-run-scan-now').on('click', function() {
                var $button = $(this);
                var originalText = $button.text();
                
                if (!confirm('<?php echo esc_js( __( 'This will scan all URLs and automatically transliterate them. Continue?', 'flexible-minimum-order' ) ); ?>')) {
                    return;
                }
                
                $button.prop('disabled', true).text('<?php echo esc_js( __( 'Running...', 'flexible-minimum-order' ) ); ?>');
                
                $.ajax({
                    url: '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',
                    type: 'POST',
                    data: {
                        action: 'flexmior_run_scan_now',
                        nonce: '<?php echo esc_js( wp_create_nonce( 'flexmior_run_scan_now' ) ); ?>'
                    },
                    success: function(response) {
                        $button.prop('disabled', false).text(originalText);
                        if (response.success && response.data) {
                            var message = response.data.message || '<?php echo esc_js( __( 'Scan completed successfully!', 'flexible-minimum-order' ) ); ?>';
                            alert(message + '\n\n' + 
                                '<?php echo esc_js( __( 'Scanned:', 'flexible-minimum-order' ) ); ?> ' + (response.data.scanned || 0) + '\n' +
                                '<?php echo esc_js( __( 'Transliterated:', 'flexible-minimum-order' ) ); ?> ' + (response.data.transliterated || 0));
                        } else {
                            alert('<?php echo esc_js( __( 'Error running scan. Please try again.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        $button.prop('disabled', false).text(originalText);
                        alert('<?php echo esc_js( __( 'Error running scan. Please try again.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Сканиране на линковете
            $('#flexmior-scan-urls').on('click', function() {
                var $button = $(this);
                var $loading = $('#flexmior-scan-loading');
                var $urlsList = $('#flexmior-urls-list');
                var $tableBody = $('#flexmior-urls-table-body');
                
                $button.prop('disabled', true);
                $loading.show();
                $urlsList.hide();
                $tableBody.empty();
                
                $.ajax({
                    url: '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',
                    type: 'POST',
                    data: {
                        action: 'flexmior_scan_urls',
                        nonce: '<?php echo esc_js( wp_create_nonce( 'flexmior_scan_urls' ) ); ?>'
                    },
                    success: function(response) {
                        $loading.hide();
                        $button.prop('disabled', false);
                        
                        console.log('Scan response:', response); // Debug
                        
                        if (response.success) {
                            if (response.data && Array.isArray(response.data) && response.data.length > 0) {
                                var urls = response.data;
                                urls.forEach(function(urlData) {
                                    var statusBadge = '';
                                    if (urlData.status && urlData.status !== 'publish') {
                                        var statusLabel = urlData.status.charAt(0).toUpperCase() + urlData.status.slice(1);
                                        statusBadge = '<span style="background: #f0f0f1; color: #50575e; padding: 2px 8px; border-radius: 3px; font-size: 11px; margin-left: 8px;">' + statusLabel + '</span>';
                                    }
                                    var row = '<tr>' +
                                        '<td><input type="checkbox" name="flexmior_urls_to_transliterate[]" value="' + 
                                        $('<div>').text(urlData.original).html() + '" class="flexmior-url-checkbox" /></td>' +
                                        '<td><code style="word-break: break-all;">' + $('<div>').text(urlData.original).html() + '</code>' + statusBadge + '</td>' +
                                        '<td><code style="word-break: break-all; color: #2271b1;">' + $('<div>').text(urlData.transliterated).html() + '</code></td>' +
                                        '</tr>';
                                    $tableBody.append(row);
                                });
                                $urlsList.show();
                            } else {
                                alert('<?php echo esc_js( __( 'No URLs with Bulgarian characters found.', 'flexible-minimum-order' ) ); ?>');
                            }
                        } else {
                            var errorMsg = response.data && response.data.message ? response.data.message : '<?php echo esc_js( __( 'Error scanning URLs.', 'flexible-minimum-order' ) ); ?>';
                            alert(errorMsg);
                        }
                    },
                    error: function() {
                        $loading.hide();
                        $button.prop('disabled', false);
                        alert('<?php echo esc_js( __( 'Error scanning URLs. Please try again.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Select All функционалност
            $('#flexmior-select-all-urls, #flexmior-select-all-checkbox').on('change', function() {
                var isChecked = $(this).is(':checked');
                $('.flexmior-url-checkbox').prop('checked', isChecked);
                $('#flexmior-select-all-urls, #flexmior-select-all-checkbox').prop('checked', isChecked);
            });
            
            // Обновяване на Select All при промяна на отделни checkbox-ове
            $(document).on('change', '.flexmior-url-checkbox', function() {
                var total = $('.flexmior-url-checkbox').length;
                var checked = $('.flexmior-url-checkbox:checked').length;
                $('#flexmior-select-all-urls, #flexmior-select-all-checkbox').prop('checked', total === checked);
            });
        });
        </script>
        <?php
    }

    /**
     * AJAX функция за сканиране на линковете
     */
    public function ajax_scan_urls() {
        check_ajax_referer( 'flexmior_scan_urls', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }
        
        $urls = $this->scan_site_urls();
        
        wp_send_json_success( $urls );
    }

    /**
     * Сканира сайта за линкове с български букви
     */
    private function scan_site_urls() {
        $found_urls = array();
        
        // Сканираме всички постове, страници, продукти и други custom post types
        // Включваме всички статуси: publish, draft, pending, private, future, trash
        global $wpdb;
        
        // Използваме директна заявка защото няма user input
        // $wpdb->posts е безопасно защото е константа от WordPress core
        // Всички стойности в WHERE са статични стрингове, не user input
        $posts = $wpdb->get_results( "
            SELECT ID, post_name, post_title, post_type, post_status 
            FROM {$wpdb->posts} 
            WHERE (post_type IN ('post', 'page', 'product') 
            OR post_type NOT IN ('revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_block', 'attachment'))
            AND post_status != 'auto-draft'
            AND post_name != ''
        " );
        
        foreach ( $posts as $post ) {
            // За draft постове използваме preview link
            if ( in_array( $post->post_status, array( 'draft', 'pending', 'future' ), true ) ) {
                $permalink = get_preview_post_link( $post->ID );
            } else {
                $permalink = get_permalink( $post->ID );
            }
            
            if ( ! $permalink ) {
                continue;
            }
            
            // Проверяваме post_name (slug) директно - и в оригиналния, и в декодирания вариант
            $post_slug = $post->post_name;
            $decoded_slug = urldecode( $post_slug );
            
            // Проверяваме дали има български букви в slug-а (оригинален или декодиран)
            $has_bulgarian_in_slug = false;
            if ( $post_slug && preg_match( '/[А-Яа-я]/u', $post_slug ) ) {
                $has_bulgarian_in_slug = true;
            } elseif ( $decoded_slug && preg_match( '/[А-Яа-я]/u', $decoded_slug ) ) {
                $has_bulgarian_in_slug = true;
            }
            
            // Проверяваме и в заглавието дали има български букви (ако slug-ът е създаден от заглавие)
            $has_bulgarian_in_title = false;
            if ( isset( $post->post_title ) && $post->post_title && preg_match( '/[А-Яа-я]/u', $post->post_title ) ) {
                $has_bulgarian_in_title = true;
            }
            
            // Проверяваме и в URL-а дали има български букви
            // Първо декодираме URL-а
            $decoded_permalink = urldecode( $permalink );
            // Проверяваме и в path-а на URL-а
            $parsed_url = wp_parse_url( $permalink );
            $url_path = isset( $parsed_url['path'] ) ? $parsed_url['path'] : '';
            $decoded_path = urldecode( $url_path );
            
            $has_bulgarian_in_url = false;
            if ( preg_match( '/[А-Яа-я]/u', $permalink ) ) {
                $has_bulgarian_in_url = true;
            } elseif ( preg_match( '/[А-Яа-я]/u', $decoded_permalink ) ) {
                $has_bulgarian_in_url = true;
            } elseif ( preg_match( '/[А-Яа-я]/u', $url_path ) ) {
                $has_bulgarian_in_url = true;
            } elseif ( preg_match( '/[А-Яа-я]/u', $decoded_path ) ) {
                $has_bulgarian_in_url = true;
            }
            
            // Ако има български букви в slug-а, заглавието или в URL-а, добавяме го
            if ( $has_bulgarian_in_slug || $has_bulgarian_in_title || $has_bulgarian_in_url ) {
                $transliterated = $this->transliterate_url( $permalink );
                if ( $transliterated !== $permalink ) {
                    $found_urls[] = array(
                        'original'      => $permalink,
                        'transliterated' => $transliterated,
                        'status'        => $post->post_status,
                        'type'          => $post->post_type,
                    );
                }
            }
        }
        
        // Сканираме категории и таксономии
        $taxonomies = get_taxonomies( array( 'public' => true ), 'names' );
        foreach ( $taxonomies as $taxonomy ) {
            $terms = get_terms( array(
                'taxonomy'   => $taxonomy,
                'hide_empty' => false,
            ) );
            
            if ( is_wp_error( $terms ) ) {
                continue;
            }
            
            foreach ( $terms as $term ) {
                $term_link = get_term_link( $term );
                if ( is_wp_error( $term_link ) ) {
                    continue;
                }
                
                // Проверяваме slug-а директно - и в оригиналния, и в декодирания вариант
                $term_slug = $term->slug;
                $decoded_term_slug = urldecode( $term_slug );
                
                // Проверяваме дали има български букви в slug-а (оригинален или декодиран)
                $has_bulgarian_in_slug = false;
                if ( $term_slug && preg_match( '/[А-Яа-я]/u', $term_slug ) ) {
                    $has_bulgarian_in_slug = true;
                } elseif ( $decoded_term_slug && preg_match( '/[А-Яа-я]/u', $decoded_term_slug ) ) {
                    $has_bulgarian_in_slug = true;
                }
                
                // Проверяваме и в името на термина дали има български букви
                $has_bulgarian_in_name = false;
                if ( isset( $term->name ) && $term->name && preg_match( '/[А-Яа-я]/u', $term->name ) ) {
                    $has_bulgarian_in_name = true;
                }
                
                // Проверяваме и в URL-а дали има български букви
                // Първо декодираме URL-а
                $decoded_term_link = urldecode( $term_link );
                // Проверяваме и в path-а на URL-а
                $parsed_term_url = wp_parse_url( $term_link );
                $term_url_path = isset( $parsed_term_url['path'] ) ? $parsed_term_url['path'] : '';
                $decoded_term_path = urldecode( $term_url_path );
                
                $has_bulgarian_in_url = false;
                if ( preg_match( '/[А-Яа-я]/u', $term_link ) ) {
                    $has_bulgarian_in_url = true;
                } elseif ( preg_match( '/[А-Яа-я]/u', $decoded_term_link ) ) {
                    $has_bulgarian_in_url = true;
                } elseif ( preg_match( '/[А-Яа-я]/u', $term_url_path ) ) {
                    $has_bulgarian_in_url = true;
                } elseif ( preg_match( '/[А-Яа-я]/u', $decoded_term_path ) ) {
                    $has_bulgarian_in_url = true;
                }
                
                // Ако има български букви в slug-а, името или в URL-а, добавяме го
                if ( $has_bulgarian_in_slug || $has_bulgarian_in_name || $has_bulgarian_in_url ) {
                    $transliterated = $this->transliterate_url( $term_link );
                    if ( $transliterated !== $term_link ) {
                        $found_urls[] = array(
                            'original'      => $term_link,
                            'transliterated' => $transliterated,
                        );
                    }
                }
            }
        }
        
        // Премахваме дубликати
        $unique_urls = array();
        $seen = array();
        foreach ( $found_urls as $url_data ) {
            if ( ! in_array( $url_data['original'], $seen, true ) ) {
                $unique_urls[] = $url_data;
                $seen[] = $url_data['original'];
            }
        }
        
        return $unique_urls;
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
     * Транслитерира текст (използва се от transliterate_url)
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
     * Прилага ръчна транслитерация на избраните URL-и
     */
    private function apply_manual_transliteration( $urls ) {
        $count = 0;
        
        foreach ( $urls as $url ) {
            $parsed = wp_parse_url( $url );
            if ( ! $parsed || ! isset( $parsed['path'] ) ) {
                continue;
            }
            
            // Намираме поста/страницата по URL
            $post_id = url_to_postid( $url );
            
            if ( $post_id ) {
                // Обновяваме permalink-а на поста
                $transliterated = $this->transliterate_url( $url );
                $transliterated_path = wp_parse_url( $transliterated, PHP_URL_PATH );
                
                if ( $transliterated_path ) {
                    // Извличаме slug от пътя
                    $slug = trim( $transliterated_path, '/' );
                    $slug = basename( $slug );
                    
                    // Обновяваме поста с новия slug
                    wp_update_post( array(
                        'ID'        => $post_id,
                        'post_name' => $slug,
                    ) );
                    $count++;
                }
            } else {
                // Проверяваме дали е термин
                $term = get_term_by( 'slug', basename( $parsed['path'] ), '', ARRAY_A );
                if ( $term ) {
                    $transliterated = $this->transliterate_url( $url );
                    $transliterated_path = wp_parse_url( $transliterated, PHP_URL_PATH );
                    
                    if ( $transliterated_path ) {
                        $slug = trim( $transliterated_path, '/' );
                        $slug = basename( $slug );
                        
                        wp_update_term( $term['term_id'], $term['taxonomy'], array(
                            'slug' => $slug,
                        ) );
                        $count++;
                    }
                }
            }
        }
        
        return $count;
    }

    /**
     * Управлява scheduled event за автоматично сканиране
     */
    private function manage_auto_scan_schedule( $enabled, $interval ) {
        $hook = 'flexmior_auto_scan_urls';
        
        // Премахваме всички съществуващи schedule-и
        $timestamp = wp_next_scheduled( $hook );
        while ( $timestamp ) {
            wp_unschedule_event( $timestamp, $hook );
            $timestamp = wp_next_scheduled( $hook );
        }
        
        // Ако е активирано, създаваме нов schedule
        if ( $enabled ) {
            $interval_seconds = $this->get_interval_seconds( $interval );
            if ( $interval_seconds > 0 ) {
                wp_schedule_single_event( time() + $interval_seconds, $hook );
            }
        }
    }

    /**
     * Връща интервала в секунди
     */
    private function get_interval_seconds( $interval ) {
        switch ( $interval ) {
            case '1hour':
                return 3600; // 1 час
            case '1day':
                return 86400; // 1 ден
            case '7days':
                return 604800; // 7 дни
            case '15days':
                return 1296000; // 15 дни
            default:
                return 3600; // По подразбиране 1 час
        }
    }

    /**
     * Инициализира custom cron интервали
     */
    public function init_auto_scan_schedule() {
        // Проверяваме дали трябва да активираме schedule
        $auto_scan_enabled = get_option( 'flexmior_auto_scan_enabled', 0 );
        $auto_scan_interval = get_option( 'flexmior_auto_scan_interval', '1hour' );
        
        if ( $auto_scan_enabled ) {
            $hook = 'flexmior_auto_scan_urls';
            if ( ! wp_next_scheduled( $hook ) ) {
                $interval_seconds = $this->get_interval_seconds( $auto_scan_interval );
                if ( $interval_seconds > 0 ) {
                    wp_schedule_single_event( time() + $interval_seconds, $hook );
                }
            }
        }
    }


    /**
     * AJAX функция за ръчно стартиране на сканиране
     */
    public function ajax_run_scan_now() {
        check_ajax_referer( 'flexmior_run_scan_now', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }
        
        $result = $this->auto_scan_and_transliterate();
        
        wp_send_json_success( $result );
    }

    /**
     * Автоматично сканиране и транслитерация
     */
    public function auto_scan_and_transliterate() {
        // Проверяваме дали автоматичното сканиране е активирано
        if ( ! get_option( 'flexmior_auto_scan_enabled', 0 ) ) {
            return array(
                'scanned' => 0,
                'transliterated' => 0,
                'message' => __( 'Automatic scanning is disabled.', 'flexible-minimum-order' ),
            );
        }
        
        // Сканираме всички URL-и с български букви
        $urls = $this->scan_site_urls();
        
        if ( empty( $urls ) ) {
            // Планираме следващото сканиране
            $this->schedule_next_scan();
            return array(
                'scanned' => 0,
                'transliterated' => 0,
                'message' => __( 'No URLs with Bulgarian characters found.', 'flexible-minimum-order' ),
            );
        }
        
        // Транслитерираме всички намерени URL-и
        $urls_to_transliterate = array();
        foreach ( $urls as $url_data ) {
            $urls_to_transliterate[] = $url_data['original'];
        }
        
        $transliterated_count = $this->apply_manual_transliteration( $urls_to_transliterate );
        
        // Планираме следващото сканиране
        $this->schedule_next_scan();
        
        return array(
            'scanned' => count( $urls ),
            'transliterated' => $transliterated_count,
            'message' => sprintf( __( 'Scanned %d URLs and transliterated %d successfully.', 'flexible-minimum-order' ), count( $urls ), $transliterated_count ),
        );
    }

    /**
     * Планира следващото автоматично сканиране
     */
    private function schedule_next_scan() {
        $auto_scan_enabled = get_option( 'flexmior_auto_scan_enabled', 0 );
        $auto_scan_interval = get_option( 'flexmior_auto_scan_interval', '1hour' );
        
        if ( $auto_scan_enabled ) {
            $hook = 'flexmior_auto_scan_urls';
            // Премахваме съществуващия schedule
            $timestamp = wp_next_scheduled( $hook );
            if ( $timestamp ) {
                wp_unschedule_event( $timestamp, $hook );
            }
            // Планираме следващото сканиране
            $interval_seconds = $this->get_interval_seconds( $auto_scan_interval );
            if ( $interval_seconds > 0 ) {
                wp_schedule_single_event( time() + $interval_seconds, $hook );
            }
        }
    }

    /**
     * AJAX: Взема всички редиректи
     */
    public function ajax_get_redirects() {
        check_ajax_referer( 'flexmior_redirects_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_redirects';
        
        // Проверяваме дали таблицата съществува
        // Проверяваме дали таблицата съществува
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) !== $table_name ) {
            flexmior_create_redirects_table();
        }
        
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled (plugin prefix + static suffix), no user input.
        $redirects = $wpdb->get_results( "SELECT * FROM `{$table_name}` ORDER BY created_at DESC", ARRAY_A );
        
        wp_send_json_success( array( 'redirects' => $redirects ) );
    }

    /**
     * AJAX: Запазва редирект
     */
    public function ajax_save_redirect() {
        check_ajax_referer( 'flexmior_redirects_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
        $source_url = isset( $_POST['source_url'] ) ? sanitize_text_field( wp_unslash( $_POST['source_url'] ) ) : '';
        $target_url = isset( $_POST['target_url'] ) ? sanitize_text_field( wp_unslash( $_POST['target_url'] ) ) : '';
        $redirect_type = isset( $_POST['redirect_type'] ) ? sanitize_text_field( wp_unslash( $_POST['redirect_type'] ) ) : '301';
        $enabled = isset( $_POST['enabled'] ) ? absint( $_POST['enabled'] ) : 1;

        // Валидация
        if ( empty( $source_url ) || empty( $target_url ) ) {
            wp_send_json_error( array( 'message' => __( 'Source and target URLs are required.', 'flexible-minimum-order' ) ) );
        }

        if ( ! in_array( $redirect_type, array( '301', '302', '410' ), true ) ) {
            $redirect_type = '301';
        }

        // Нормализираме source URL
        $source_url = trim( $source_url, '/' );
        if ( ! empty( $source_url ) && $source_url[0] !== '/' ) {
            $source_url = '/' . $source_url;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_redirects';
        
        // Проверяваме дали таблицата съществува
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) !== $table_name ) {
            flexmior_create_redirects_table();
        }

        // Проверяваме за дублиране
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled (plugin prefix + static suffix), no user input.
        $existing = $wpdb->get_row( $wpdb->prepare(
            "SELECT id FROM `{$table_name}` WHERE source_url = %s AND id != %d",
            $source_url,
            $id
        ) );

        if ( $existing ) {
            wp_send_json_error( array( 'message' => __( 'A redirect with this source URL already exists.', 'flexible-minimum-order' ) ) );
        }

        $data = array(
            'source_url' => $source_url,
            'target_url' => $target_url,
            'redirect_type' => $redirect_type,
            'enabled' => $enabled,
        );

        if ( $id > 0 ) {
            // Обновяване
            $result = $wpdb->update(
                $table_name,
                $data,
                array( 'id' => $id ),
                array( '%s', '%s', '%s', '%d' ),
                array( '%d' )
            );
            
            if ( false === $result ) {
                wp_send_json_error( array( 'message' => __( 'Failed to update redirect.', 'flexible-minimum-order' ) ) );
            }
            
            wp_send_json_success( array( 'message' => __( 'Redirect updated successfully.', 'flexible-minimum-order' ) ) );
        } else {
            // Създаване
            $result = $wpdb->insert( $table_name, $data, array( '%s', '%s', '%s', '%d' ) );
            
            if ( false === $result ) {
                wp_send_json_error( array( 'message' => __( 'Failed to create redirect.', 'flexible-minimum-order' ) ) );
            }
            
            wp_send_json_success( array( 
                'message' => __( 'Redirect created successfully.', 'flexible-minimum-order' ),
                'id' => $wpdb->insert_id
            ) );
        }
    }

    /**
     * AJAX: Изтрива редирект
     */
    public function ajax_delete_redirect() {
        check_ajax_referer( 'flexmior_redirects_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

        if ( $id <= 0 ) {
            wp_send_json_error( array( 'message' => __( 'Invalid redirect ID.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_redirects';
        
        $result = $wpdb->delete( $table_name, array( 'id' => $id ), array( '%d' ) );

        if ( false === $result ) {
            wp_send_json_error( array( 'message' => __( 'Failed to delete redirect.', 'flexible-minimum-order' ) ) );
        }

        wp_send_json_success( array( 'message' => __( 'Redirect deleted successfully.', 'flexible-minimum-order' ) ) );
    }

    /**
     * AJAX: Превключва състоянието на редирект
     */
    public function ajax_toggle_redirect() {
        check_ajax_referer( 'flexmior_redirects_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

        if ( $id <= 0 ) {
            wp_send_json_error( array( 'message' => __( 'Invalid redirect ID.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_redirects';
        
        // Вземаме текущото състояние
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled (plugin prefix + static suffix), no user input.
        $redirect = $wpdb->get_row( $wpdb->prepare( "SELECT enabled FROM `{$table_name}` WHERE id = %d", $id ) );
        
        if ( ! $redirect ) {
            wp_send_json_error( array( 'message' => __( 'Redirect not found.', 'flexible-minimum-order' ) ) );
        }

        $new_enabled = $redirect->enabled ? 0 : 1;
        
        $result = $wpdb->update(
            $table_name,
            array( 'enabled' => $new_enabled ),
            array( 'id' => $id ),
            array( '%d' ),
            array( '%d' )
        );

        if ( false === $result ) {
            wp_send_json_error( array( 'message' => __( 'Failed to toggle redirect.', 'flexible-minimum-order' ) ) );
        }

        wp_send_json_success( array( 
            'message' => __( 'Redirect toggled successfully.', 'flexible-minimum-order' ),
            'enabled' => $new_enabled
        )         );
    }

    /**
     * AJAX: Взема всички checkout полета
     */
    public function ajax_get_checkout_fields() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_checkout_fields';
        
        // Използваме esc_sql за table name за безопасност
        // Проверяваме дали таблицата съществува
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) !== $table_name ) {
            flexmior_create_checkout_fields_table();
        }
        
        // Вземаме custom полета
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled (plugin prefix + static suffix), no user input.
        $custom_fields = $wpdb->get_results( "SELECT * FROM `{$table_name}` ORDER BY field_priority ASC, id ASC", ARRAY_A );
        
        // Вземаме стандартните WooCommerce полета
        $default_fields = $this->get_default_checkout_fields();
        
        // Вземаме настройките за скриване/показване на стандартните полета
        $hidden_default_fields = get_option( 'flexmior_hidden_checkout_fields', array() );
        if ( ! is_array( $hidden_default_fields ) ) {
            $hidden_default_fields = array();
        }
        
        // Вземаме настройките за required статуса на стандартните полета
        $default_fields_required = get_option( 'flexmior_default_fields_required', array() );
        if ( ! is_array( $default_fields_required ) ) {
            $default_fields_required = array();
        }
        
        // Вземаме настройките за priority на стандартните полета
        $default_fields_priority = get_option( 'flexmior_default_fields_priority', array() );
        if ( ! is_array( $default_fields_priority ) ) {
            $default_fields_priority = array();
        }
        
        // Вземаме настройките за custom label, placeholder, description на стандартните полета
        $default_fields_custom = get_option( 'flexmior_default_fields_custom', array() );
        if ( ! is_array( $default_fields_custom ) ) {
            $default_fields_custom = array();
        }
        
        wp_send_json_success( array( 
            'fields' => $custom_fields,
            'default_fields' => $default_fields,
            'hidden_default_fields' => array_values( $hidden_default_fields ), // Уверяваме се, че е индексиран масив
            'default_fields_required' => $default_fields_required,
            'default_fields_priority' => $default_fields_priority,
            'default_fields_custom' => $default_fields_custom
        ) );
    }

    /**
     * Взема стандартните WooCommerce checkout полета
     * ВАЖНО: Трябва да вземем оригиналните полета ПРЕДИ да са филтрирани от нашия hook
     */
    private function get_default_checkout_fields() {
        if ( ! function_exists( 'WC' ) || ! WC()->checkout() ) {
            return array();
        }

        // Временно премахваме нашия hook за да вземем оригиналните полета
        // Използваме глобална функция за достъп до инстанцията
        $plugin_instance = null;
        if ( function_exists( 'flexmior' ) ) {
            $plugin_instance = flexmior();
        } elseif ( class_exists( 'FLEXMIOR_Plugin' ) && method_exists( 'FLEXMIOR_Plugin', 'get_instance' ) ) {
            $plugin_instance = FLEXMIOR_Plugin::get_instance();
        }
        
        // Премахваме hook-а ако сме намерили инстанцията
        if ( $plugin_instance && is_object( $plugin_instance ) ) {
            remove_filter( 'woocommerce_checkout_fields', array( $plugin_instance, 'add_custom_checkout_fields' ), 999 );
        }
        
        $checkout = WC()->checkout();
        $fields = $checkout->get_checkout_fields();
        
        // Възстановяваме hook-а ако сме го премахнали
        if ( $plugin_instance && is_object( $plugin_instance ) ) {
            add_filter( 'woocommerce_checkout_fields', array( $plugin_instance, 'add_custom_checkout_fields' ), 999 );
        }
        
        $default_fields = array();
        
        foreach ( $fields as $position => $position_fields ) {
            foreach ( $position_fields as $key => $field ) {
                $default_fields[] = array(
                    'field_key' => $key,
                    'field_type' => isset( $field['type'] ) ? $field['type'] : 'text',
                    'field_label' => isset( $field['label'] ) ? $field['label'] : $key,
                    'field_position' => $position,
                    'field_priority' => isset( $field['priority'] ) ? $field['priority'] : 100,
                    'field_required' => isset( $field['required'] ) && $field['required'] ? 1 : 0,
                    'is_default' => true,
                );
            }
        }
        
        return $default_fields;
    }

    /**
     * AJAX: Превключва видимостта на стандартно поле
     */
    public function ajax_toggle_default_field() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $field_key = isset( $_POST['field_key'] ) ? sanitize_text_field( wp_unslash( $_POST['field_key'] ) ) : '';
        
        if ( empty( $field_key ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid field key.', 'flexible-minimum-order' ) ) );
        }

        $hidden_fields = get_option( 'flexmior_hidden_checkout_fields', array() );
        
        // Уверяваме се, че е масив
        if ( ! is_array( $hidden_fields ) ) {
            $hidden_fields = array();
        }
        
        // Проверяваме дали полето е в списъка
        $key_index = array_search( $field_key, $hidden_fields, true );
        
        if ( false !== $key_index ) {
            // Показваме полето - премахваме го от списъка
            unset( $hidden_fields[ $key_index ] );
            $hidden_fields = array_values( $hidden_fields ); // Преиндексираме
        } else {
            // Скриваме полето - добавяме го в списъка
            $hidden_fields[] = $field_key;
        }
        
        // Запазваме обновения списък
        $result = update_option( 'flexmior_hidden_checkout_fields', $hidden_fields );
        
        // Проверяваме текущия статус след запазване
        $current_hidden = get_option( 'flexmior_hidden_checkout_fields', array() );
        $is_hidden = in_array( $field_key, $current_hidden, true );
        
        wp_send_json_success( array( 
            'message' => $is_hidden ? __( 'Field hidden successfully.', 'flexible-minimum-order' ) : __( 'Field shown successfully.', 'flexible-minimum-order' ),
            'hidden' => $is_hidden,
            'field_key' => $field_key
        ) );
    }

    /**
     * AJAX: Превключва required статуса на стандартно поле
     */
    public function ajax_toggle_default_field_required() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $field_key = isset( $_POST['field_key'] ) ? sanitize_text_field( wp_unslash( $_POST['field_key'] ) ) : '';
        
        if ( empty( $field_key ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid field key.', 'flexible-minimum-order' ) ) );
        }

        $required_fields = get_option( 'flexmior_default_fields_required', array() );
        
        // Проверяваме текущия required статус
        $current_required = isset( $required_fields[ $field_key ] ) ? (bool) $required_fields[ $field_key ] : null;
        
        // Ако не е зададен, проверяваме оригиналния
        if ( $current_required === null ) {
            $checkout = WC()->checkout();
            $fields = $checkout->get_checkout_fields();
            foreach ( $fields as $position => $position_fields ) {
                if ( isset( $position_fields[ $field_key ] ) ) {
                    $current_required = isset( $position_fields[ $field_key ]['required'] ) && $position_fields[ $field_key ]['required'];
                    break;
                }
            }
        }
        
        // Превключваме
        $required_fields[ $field_key ] = $current_required ? 0 : 1;
        
        update_option( 'flexmior_default_fields_required', $required_fields );
        
        wp_send_json_success( array( 
            'message' => __( 'Field required status updated.', 'flexible-minimum-order' ),
            'required' => (bool) $required_fields[ $field_key ]
        ) );
    }

    /**
     * AJAX: Пренарежда стандартните полета
     */
    public function ajax_reorder_default_fields() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $fields = array();
        if ( isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ) {
            $fields = array_map( 'sanitize_text_field', wp_unslash( $_POST['fields'] ) );
        }

        if ( empty( $fields ) || ! is_array( $fields ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid fields data.', 'flexible-minimum-order' ) ) );
        }

        $priorities = array();
        foreach ( $fields as $index => $field_key ) {
            $field_key = sanitize_text_field( $field_key );
            $priorities[ $field_key ] = ( $index + 1 ) * 10; // 10, 20, 30, etc.
        }
        
        update_option( 'flexmior_default_fields_priority', $priorities );
        
        wp_send_json_success( array( 'message' => __( 'Fields reordered successfully.', 'flexible-minimum-order' ) ) );
    }

    /**
     * AJAX: Обновява default поле (label, placeholder, description)
     */
    public function ajax_update_default_field() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $field_key = isset( $_POST['field_key'] ) ? sanitize_text_field( wp_unslash( $_POST['field_key'] ) ) : '';
        
        if ( empty( $field_key ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid field key.', 'flexible-minimum-order' ) ) );
        }

        $field_label = isset( $_POST['field_label'] ) ? sanitize_text_field( wp_unslash( $_POST['field_label'] ) ) : '';
        $field_placeholder = isset( $_POST['field_placeholder'] ) ? sanitize_text_field( wp_unslash( $_POST['field_placeholder'] ) ) : '';
        $field_description = isset( $_POST['field_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['field_description'] ) ) : '';

        // Вземаме съществуващите настройки
        $default_fields_custom = get_option( 'flexmior_default_fields_custom', array() );
        
        if ( ! is_array( $default_fields_custom ) ) {
            $default_fields_custom = array();
        }

        // Обновяваме настройките за полето
        if ( ! isset( $default_fields_custom[ $field_key ] ) ) {
            $default_fields_custom[ $field_key ] = array();
        }

        if ( ! empty( $field_label ) ) {
            $default_fields_custom[ $field_key ]['label'] = $field_label;
        }
        
        if ( isset( $_POST['field_placeholder'] ) ) {
            $default_fields_custom[ $field_key ]['placeholder'] = $field_placeholder;
        }
        
        if ( isset( $_POST['field_description'] ) ) {
            $default_fields_custom[ $field_key ]['description'] = $field_description;
        }

        update_option( 'flexmior_default_fields_custom', $default_fields_custom );
        
        wp_send_json_success( array( 
            'message' => __( 'Field updated successfully.', 'flexible-minimum-order' ),
            'field_key' => $field_key
        ) );
    }

    /**
     * AJAX: Запазва checkout поле
     */
    public function ajax_save_checkout_field() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
        $field_key = isset( $_POST['field_key'] ) ? sanitize_key( $_POST['field_key'] ) : '';
        $field_type = isset( $_POST['field_type'] ) ? sanitize_text_field( wp_unslash( $_POST['field_type'] ) ) : 'text';
        $field_label = isset( $_POST['field_label'] ) ? sanitize_text_field( wp_unslash( $_POST['field_label'] ) ) : '';
        $field_placeholder = isset( $_POST['field_placeholder'] ) ? sanitize_text_field( wp_unslash( $_POST['field_placeholder'] ) ) : '';
        $field_default_value = isset( $_POST['field_default_value'] ) ? sanitize_text_field( wp_unslash( $_POST['field_default_value'] ) ) : '';
        $field_options = isset( $_POST['field_options'] ) ? sanitize_textarea_field( wp_unslash( $_POST['field_options'] ) ) : '';
        $field_required = isset( $_POST['field_required'] ) ? absint( $_POST['field_required'] ) : 0;
        $field_enabled = isset( $_POST['field_enabled'] ) ? absint( $_POST['field_enabled'] ) : 1;
        $field_position = isset( $_POST['field_position'] ) ? sanitize_text_field( wp_unslash( $_POST['field_position'] ) ) : 'billing';
        $field_priority = isset( $_POST['field_priority'] ) ? absint( $_POST['field_priority'] ) : 100;
        $field_validation = isset( $_POST['field_validation'] ) ? sanitize_text_field( wp_unslash( $_POST['field_validation'] ) ) : '';
        $field_conditional_logic = isset( $_POST['field_conditional_logic'] ) ? sanitize_textarea_field( wp_unslash( $_POST['field_conditional_logic'] ) ) : '';
        $field_show_in_email = isset( $_POST['field_show_in_email'] ) ? absint( $_POST['field_show_in_email'] ) : 1;
        $field_show_in_order = isset( $_POST['field_show_in_order'] ) ? absint( $_POST['field_show_in_order'] ) : 1;
        $field_css_class = isset( $_POST['field_css_class'] ) ? sanitize_text_field( wp_unslash( $_POST['field_css_class'] ) ) : '';
        $field_wrapper_class = isset( $_POST['field_wrapper_class'] ) ? sanitize_text_field( wp_unslash( $_POST['field_wrapper_class'] ) ) : '';
        $field_description = isset( $_POST['field_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['field_description'] ) ) : '';

        // Валидация
        if ( empty( $field_key ) || empty( $field_label ) ) {
            wp_send_json_error( array( 'message' => __( 'Field key and label are required.', 'flexible-minimum-order' ) ) );
        }

        // Генерираме field_key ако не е предоставен
        if ( empty( $field_key ) ) {
            $field_key = 'custom_' . sanitize_key( $field_label );
        }

        // Добавяме префикс ако не започва с custom_
        if ( strpos( $field_key, 'custom_' ) !== 0 && strpos( $field_key, 'billing_' ) !== 0 && strpos( $field_key, 'shipping_' ) !== 0 && strpos( $field_key, 'order_' ) !== 0 ) {
            $field_key = 'custom_' . $field_key;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_checkout_fields';
        
        // Използваме esc_sql за table name за безопасност
        // Проверяваме дали таблицата съществува
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) !== $table_name ) {
            flexmior_create_checkout_fields_table();
        }

        // Проверяваме за дублиране
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled (plugin prefix + static suffix), no user input.
        $existing = $wpdb->get_row( $wpdb->prepare(
            "SELECT id FROM `{$table_name}` WHERE field_key = %s AND id != %d",
            $field_key,
            $id
        ) );

        if ( $existing ) {
            wp_send_json_error( array( 'message' => __( 'A field with this key already exists.', 'flexible-minimum-order' ) ) );
        }

        // Валидираме conditional logic JSON
        if ( ! empty( $field_conditional_logic ) ) {
            $decoded = json_decode( $field_conditional_logic, true );
            if ( json_last_error() !== JSON_ERROR_NONE ) {
                wp_send_json_error( array( 'message' => __( 'Invalid conditional logic JSON.', 'flexible-minimum-order' ) ) );
            }
            $field_conditional_logic = wp_json_encode( $decoded );
        }

        $data = array(
            'field_key' => $field_key,
            'field_type' => $field_type,
            'field_label' => $field_label,
            'field_placeholder' => $field_placeholder,
            'field_default_value' => $field_default_value,
            'field_options' => $field_options,
            'field_required' => $field_required,
            'field_enabled' => $field_enabled,
            'field_position' => $field_position,
            'field_priority' => $field_priority,
            'field_validation' => $field_validation,
            'field_conditional_logic' => $field_conditional_logic,
            'field_show_in_email' => $field_show_in_email,
            'field_show_in_order' => $field_show_in_order,
            'field_css_class' => $field_css_class,
            'field_wrapper_class' => $field_wrapper_class,
            'field_description' => $field_description,
        );

        if ( $id > 0 ) {
            // Обновяване
            $result = $wpdb->update(
                $table_name,
                $data,
                array( 'id' => $id ),
                array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%d', '%s', '%s', '%d', '%d', '%s', '%s', '%s' ),
                array( '%d' )
            );
            
            if ( false === $result ) {
                wp_send_json_error( array( 'message' => __( 'Failed to update field.', 'flexible-minimum-order' ) ) );
            }
            
            wp_send_json_success( array( 'message' => __( 'Field updated successfully.', 'flexible-minimum-order' ) ) );
        } else {
            // Създаване
            $result = $wpdb->insert( $table_name, $data, array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%d', '%s', '%s', '%d', '%d', '%s', '%s', '%s' ) );
            
            if ( false === $result ) {
                wp_send_json_error( array( 'message' => __( 'Failed to create field.', 'flexible-minimum-order' ) ) );
            }
            
            wp_send_json_success( array( 
                'message' => __( 'Field created successfully.', 'flexible-minimum-order' ),
                'id' => $wpdb->insert_id
            ) );
        }
    }

    /**
     * AJAX: Изтрива checkout поле
     */
    public function ajax_delete_checkout_field() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

        if ( $id <= 0 ) {
            wp_send_json_error( array( 'message' => __( 'Invalid field ID.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_checkout_fields';
        
        $result = $wpdb->delete( $table_name, array( 'id' => $id ), array( '%d' ) );

        if ( false === $result ) {
            wp_send_json_error( array( 'message' => __( 'Failed to delete field.', 'flexible-minimum-order' ) ) );
        }

        wp_send_json_success( array( 'message' => __( 'Field deleted successfully.', 'flexible-minimum-order' ) ) );
    }

    /**
     * AJAX: Превключва състоянието на checkout поле
     */
    public function ajax_toggle_checkout_field() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

        if ( $id <= 0 ) {
            wp_send_json_error( array( 'message' => __( 'Invalid field ID.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_checkout_fields';
        
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled (plugin prefix + static suffix), no user input.
        $field = $wpdb->get_row( $wpdb->prepare( "SELECT field_enabled FROM `{$table_name}` WHERE id = %d", $id ) );
        
        if ( ! $field ) {
            wp_send_json_error( array( 'message' => __( 'Field not found.', 'flexible-minimum-order' ) ) );
        }

        $new_enabled = $field->field_enabled ? 0 : 1;
        
        $result = $wpdb->update(
            $table_name,
            array( 'field_enabled' => $new_enabled ),
            array( 'id' => $id ),
            array( '%d' ),
            array( '%d' )
        );

        if ( false === $result ) {
            wp_send_json_error( array( 'message' => __( 'Failed to toggle field.', 'flexible-minimum-order' ) ) );
        }

        wp_send_json_success( array( 
            'message' => __( 'Field toggled successfully.', 'flexible-minimum-order' ),
            'enabled' => $new_enabled
        ) );
    }

    /**
     * AJAX: Пренарежда checkout полета
     */
    public function ajax_reorder_checkout_fields() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $fields = array();
        if ( isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ) {
            $fields = array_map( 'absint', wp_unslash( $_POST['fields'] ) );
        }

        if ( empty( $fields ) || ! is_array( $fields ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid fields data.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_checkout_fields';
        
        foreach ( $fields as $index => $field_id ) {
            $field_id = absint( $field_id );
            $priority = ( $index + 1 ) * 10; // 10, 20, 30, etc.
            
            $wpdb->update(
                $table_name,
                array( 'field_priority' => $priority ),
                array( 'id' => $field_id ),
                array( '%d' ),
                array( '%d' )
            );
        }

        wp_send_json_success( array( 'message' => __( 'Fields reordered successfully.', 'flexible-minimum-order' ) ) );
    }

    /**
     * HTML за страницата с редиректи
     */
    public function redirect_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'Redirect', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Manage redirects for pages and products. Redirect old URLs to new ones and maintain SEO value.', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <div class="fmo-settings-container">
                <!-- Redirect Management Interface -->
                <div class="fmo-card" style="margin-bottom: 30px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                        <h2 class="fmo-card-title" style="margin: 0;"><?php esc_html_e( 'Manage Redirects', 'flexible-minimum-order' ); ?></h2>
                        <button type="button" id="flexmior-add-redirect" class="fmo-btn fmo-btn-primary"><?php esc_html_e( '+ Add Redirect', 'flexible-minimum-order' ); ?></button>
                    </div>
                    
                    <div id="flexmior-redirects-list" style="margin-top: 20px;">
                        <div style="text-align: center; padding: 40px; color: #999;">
                            <p><?php esc_html_e( 'Loading redirects...', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Redirect Form Modal -->
                <div id="flexmior-redirect-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center; overflow-y: auto; padding: 20px;">
                    <div style="background: #fff; padding: 30px; border-radius: 8px; max-width: 600px; width: 100%; max-height: 90vh; margin: 0 auto; box-shadow: 0 4px 20px rgba(0,0,0,0.15); position: relative; overflow-y: auto;">
                        <button type="button" id="flexmior-close-redirect-modal" style="position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 28px; color: #666; cursor: pointer; padding: 0; width: 30px; height: 30px; line-height: 28px; text-align: center; border-radius: 50%; transition: all 0.2s;">&times;</button>
                        <h2 id="redirect-modal-title" style="margin: 0 0 25px 0; font-size: 22px; color: #333; font-weight: 600;"><?php esc_html_e( 'Add New Redirect', 'flexible-minimum-order' ); ?></h2>
                        
                        <form id="flexmior-redirect-form" style="margin: 0;">
                            <input type="hidden" id="redirect-id" name="id" value="0">
                            
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 6px; margin-bottom: 20px;">
                                <div style="margin-bottom: 15px;">
                                    <label for="redirect-source-url" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                        <?php esc_html_e( 'Source URL (Old URL)', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
                                    </label>
                                    <input type="text" id="redirect-source-url" name="source_url" placeholder="<?php esc_attr_e( 'e.g., /old-product/ or /old-page/', 'flexible-minimum-order' ); ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'The URL that visitors will access', 'flexible-minimum-order' ); ?></p>
                                </div>
                                
                                <div style="margin-bottom: 15px;">
                                    <label for="redirect-target-url" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                        <?php esc_html_e( 'Target URL (New URL)', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
                                    </label>
                                    <input type="text" id="redirect-target-url" name="target_url" placeholder="<?php esc_attr_e( 'e.g., /new-product/ or https://example.com/page', 'flexible-minimum-order' ); ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'Where visitors should be redirected (relative or absolute URL)', 'flexible-minimum-order' ); ?></p>
                                </div>
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                    <div>
                                        <label for="redirect-type" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                            <?php esc_html_e( 'Redirect Type', 'flexible-minimum-order' ); ?>
                                        </label>
                                        <select id="redirect-type" name="redirect_type" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #fff;">
                                            <option value="301"><?php esc_html_e( '301 - Permanent', 'flexible-minimum-order' ); ?></option>
                                            <option value="302"><?php esc_html_e( '302 - Temporary', 'flexible-minimum-order' ); ?></option>
                                            <option value="410"><?php esc_html_e( '410 - Gone', 'flexible-minimum-order' ); ?></option>
                                        </select>
                                    </div>
                                    
                                    <div style="display: flex; align-items: flex-end;">
                                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd; width: 100%; height: 42px;">
                                            <input type="checkbox" id="redirect-enabled" name="enabled" value="1" checked style="margin: 0;">
                                            <span style="font-weight: 500;"><?php esc_html_e( 'Enabled', 'flexible-minimum-order' ); ?></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: 10px; justify-content: flex-end; padding-top: 15px; border-top: 1px solid #e0e0e0;">
                                <button type="button" id="flexmior-cancel-redirect" style="padding: 10px 20px; background: #f0f0f0; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; font-weight: 500; color: #555;"><?php esc_html_e( 'Cancel', 'flexible-minimum-order' ); ?></button>
                                <button type="submit" style="padding: 10px 25px; background: #2271b1; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; font-size: 14px;"><?php esc_html_e( 'Save Redirect', 'flexible-minimum-order' ); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <style>
                #flexmior-close-redirect-modal:hover {
                    background: #f0f0f0 !important;
                    color: #333 !important;
                }
                #flexmior-redirect-modal input[type="text"],
                #flexmior-redirect-modal select {
                    transition: border-color 0.2s;
                }
                #flexmior-redirect-modal input[type="text"]:focus,
                #flexmior-redirect-modal select:focus {
                    outline: none;
                    border-color: #2271b1;
                    box-shadow: 0 0 0 2px rgba(34, 113, 177, 0.1);
                }
                #flexmior-redirect-modal button[type="submit"]:hover {
                    background: #135e96 !important;
                }
                #flexmior-redirect-modal button[type="button"]:hover {
                    background: #e0e0e0 !important;
                }
                </style>

                <!-- Information Section - Compact -->
                <div class="fmo-card" style="margin-top: 20px;">
                    <div style="background: #fff; padding: 25px; border-radius: 8px;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 25px;">
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 3px solid #0073aa;">
                                <h4 style="font-size: 15px; color: #0073aa; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '🔍 SEO Benefits', 'flexible-minimum-order' ); ?></h4>
                                <p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Preserve rankings and link equity when moving content.', 'flexible-minimum-order' ); ?></p>
                            </div>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 3px solid #28a745;">
                                <h4 style="font-size: 15px; color: #28a745; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '🔗 Fix Broken Links', 'flexible-minimum-order' ); ?></h4>
                                <p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Prevent 404 errors and improve user experience.', 'flexible-minimum-order' ); ?></p>
                            </div>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 3px solid #ffc107;">
                                <h4 style="font-size: 15px; color: #d39e00; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '📦 Product Management', 'flexible-minimum-order' ); ?></h4>
                                <p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Redirect old product URLs when updating slugs.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px;">
                            <div style="background: #fff3cd; padding: 15px; border-radius: 6px; border: 1px solid #ffc107;">
                                <h4 style="font-size: 15px; color: #856404; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '301 - Permanent', 'flexible-minimum-order' ); ?></h4>
                                <p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Content permanently moved. SEO value transferred.', 'flexible-minimum-order' ); ?></p>
                            </div>
                            <div style="background: #d1ecf1; padding: 15px; border-radius: 6px; border: 1px solid #17a2b8;">
                                <h4 style="font-size: 15px; color: #0c5460; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '302 - Temporary', 'flexible-minimum-order' ); ?></h4>
                                <p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Temporary move. Original URL stays indexed.', 'flexible-minimum-order' ); ?></p>
                            </div>
                            <div style="background: #f8d7da; padding: 15px; border-radius: 6px; border: 1px solid #dc3545;">
                                <h4 style="font-size: 15px; color: #721c24; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '410 - Gone', 'flexible-minimum-order' ); ?></h4>
                                <p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Content permanently deleted. Remove from index.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            var redirectNonce = '<?php echo esc_js( wp_create_nonce( 'flexmior_redirects_nonce' ) ); ?>';
            
            // Зареждане на редиректи
            function loadRedirects() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_get_redirects',
                        nonce: redirectNonce
                    },
                    success: function(response) {
                        if (response.success && response.data.redirects) {
                            displayRedirects(response.data.redirects);
                        } else {
                            $('#flexmior-redirects-list').html('<div style="text-align: center; padding: 40px; color: #999;"><p><?php echo esc_js( __( 'No redirects found.', 'flexible-minimum-order' ) ); ?></p></div>');
                        }
                    },
                    error: function() {
                        $('#flexmior-redirects-list').html('<div style="text-align: center; padding: 40px; color: #dc3545;"><p><?php echo esc_js( __( 'Error loading redirects.', 'flexible-minimum-order' ) ); ?></p></div>');
                    }
                });
            }
            
            // Показване на редиректи
            function displayRedirects(redirects) {
                if (redirects.length === 0) {
                    $('#flexmior-redirects-list').html('<div style="text-align: center; padding: 40px; color: #999;"><p><?php echo esc_js( __( 'No redirects found. Click "Add Redirect" to create one.', 'flexible-minimum-order' ) ); ?></p></div>');
                    return;
                }
                
                var html = '<table class="wp-list-table widefat fixed striped" style="margin-top: 0;"><thead><tr>';
                html += '<th style="width: 25%;"><?php echo esc_js( __( 'Source URL', 'flexible-minimum-order' ) ); ?></th>';
                html += '<th style="width: 25%;"><?php echo esc_js( __( 'Target URL', 'flexible-minimum-order' ) ); ?></th>';
                html += '<th style="width: 8%;"><?php echo esc_js( __( 'Type', 'flexible-minimum-order' ) ); ?></th>';
                html += '<th style="width: 8%;"><?php echo esc_js( __( 'Hits', 'flexible-minimum-order' ) ); ?></th>';
                html += '<th style="width: 8%;"><?php echo esc_js( __( 'Status', 'flexible-minimum-order' ) ); ?></th>';
                html += '<th style="width: 26%;"><?php echo esc_js( __( 'Actions', 'flexible-minimum-order' ) ); ?></th>';
                html += '</tr></thead><tbody>';
                
                redirects.forEach(function(redirect) {
                    var statusClass = redirect.enabled == 1 ? 'enabled' : 'disabled';
                    var statusText = redirect.enabled == 1 ? '<?php echo esc_js( __( 'Enabled', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Disabled', 'flexible-minimum-order' ) ); ?>';
                    var typeLabel = redirect.redirect_type == '301' ? '301' : (redirect.redirect_type == '302' ? '302' : '410');
                    
                    html += '<tr>';
                    html += '<td><code style="font-size: 12px; word-break: break-all;">' + escapeHtml(redirect.source_url) + '</code></td>';
                    html += '<td><code style="font-size: 12px; word-break: break-all;">' + escapeHtml(redirect.target_url) + '</code></td>';
                    var typeColor = redirect.redirect_type == '301' ? '#ffc107' : (redirect.redirect_type == '302' ? '#17a2b8' : '#dc3545');
                    html += '<td><span class="fmo-status-badge" style="background: ' + typeColor + '; color: #fff; padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">' + typeLabel + '</span></td>';
                    html += '<td style="text-align: center;"><strong>' + redirect.hit_count + '</strong></td>';
                    html += '<td><span class="fmo-status-badge ' + statusClass + '">' + statusText + '</span></td>';
                    html += '<td style="white-space: nowrap;">';
                    html += '<button type="button" class="button button-small edit-redirect" data-id="' + redirect.id + '" style="margin-right: 5px; margin-bottom: 5px;"><?php echo esc_js( __( 'Edit', 'flexible-minimum-order' ) ); ?></button>';
                    html += '<button type="button" class="button button-small toggle-redirect" data-id="' + redirect.id + '" data-enabled="' + redirect.enabled + '" style="margin-right: 5px; margin-bottom: 5px;">' + (redirect.enabled == 1 ? '<?php echo esc_js( __( 'Disable', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Enable', 'flexible-minimum-order' ) ); ?>') + '</button>';
                    html += '<button type="button" class="button button-small delete-redirect" data-id="' + redirect.id + '" style="color: #dc3545; margin-bottom: 5px;"><?php echo esc_js( __( 'Delete', 'flexible-minimum-order' ) ); ?></button>';
                    html += '</td>';
                    html += '</tr>';
                });
                
                html += '</tbody></table>';
                $('#flexmior-redirects-list').html(html);
            }
            
            // Escape HTML
            function escapeHtml(text) {
                var map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return text.replace(/[&<>"']/g, function(m) { return map[m]; });
            }
            
            // Отваряне на модал за добавяне
            $('#flexmior-add-redirect').on('click', function() {
                $('#redirect-id').val('0');
                $('#redirect-source-url').val('');
                $('#redirect-target-url').val('');
                $('#redirect-type').val('301');
                $('#redirect-enabled').prop('checked', true);
                $('#redirect-modal-title').text('<?php echo esc_js( __( 'Add New Redirect', 'flexible-minimum-order' ) ); ?>');
                $('#flexmior-redirect-modal').css('display', 'flex');
            });
            
            // Затваряне на модал
            $('#flexmior-cancel-redirect, #flexmior-close-redirect-modal, #flexmior-redirect-modal').on('click', function(e) {
                if (e.target === this || $(e.target).is('#flexmior-close-redirect-modal, #flexmior-cancel-redirect')) {
                    $('#flexmior-redirect-modal').css('display', 'none');
                }
            });
            
            // Запазване на редирект
            $('#flexmior-redirect-form').on('submit', function(e) {
                e.preventDefault();
                
                var data = {
                    action: 'flexmior_save_redirect',
                    nonce: redirectNonce,
                    id: $('#redirect-id').val(),
                    source_url: $('#redirect-source-url').val(),
                    target_url: $('#redirect-target-url').val(),
                    redirect_type: $('#redirect-type').val(),
                    enabled: $('#redirect-enabled').is(':checked') ? 1 : 0
                };
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: data,
                    success: function(response) {
                        if (response.success) {
                            $('#flexmior-redirect-modal').css('display', 'none');
                            loadRedirects();
                            alert(response.data.message || '<?php echo esc_js( __( 'Redirect saved successfully.', 'flexible-minimum-order' ) ); ?>');
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error saving redirect.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error saving redirect.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Редактиране на редирект
            $(document).on('click', '.edit-redirect', function() {
                var id = $(this).data('id');
                var row = $(this).closest('tr');
                var sourceUrl = row.find('td:eq(0) code').text();
                var targetUrl = row.find('td:eq(1) code').text();
                var type = row.find('td:eq(2) .fmo-status-badge').text().trim();
                
                $('#redirect-modal-title').text('<?php echo esc_js( __( 'Edit Redirect', 'flexible-minimum-order' ) ); ?>');
                $('#redirect-id').val(id);
                $('#redirect-source-url').val(sourceUrl);
                $('#redirect-target-url').val(targetUrl);
                $('#redirect-type').val(type);
                $('#redirect-enabled').prop('checked', row.find('.toggle-redirect').data('enabled') == 1);
                $('#flexmior-redirect-modal').css('display', 'flex');
            });
            
            // Превключване на редирект
            $(document).on('click', '.toggle-redirect', function() {
                var id = $(this).data('id');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_toggle_redirect',
                        nonce: redirectNonce,
                        id: id
                    },
                    success: function(response) {
                        if (response.success) {
                            loadRedirects();
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error toggling redirect.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error toggling redirect.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Изтриване на редирект
            $(document).on('click', '.delete-redirect', function() {
                if (!confirm('<?php echo esc_js( __( 'Are you sure you want to delete this redirect?', 'flexible-minimum-order' ) ); ?>')) {
                    return;
                }
                
                var id = $(this).data('id');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_delete_redirect',
                        nonce: redirectNonce,
                        id: id
                    },
                    success: function(response) {
                        if (response.success) {
                            loadRedirects();
                            alert(response.data.message || '<?php echo esc_js( __( 'Redirect deleted successfully.', 'flexible-minimum-order' ) ); ?>');
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error deleting redirect.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error deleting redirect.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Зареждане на редиректи при зареждане на страницата
            loadRedirects();
        });
        </script>
        <?php
    }

    /**
     * HTML за страницата с Checkout Field Editor
     */
    public function checkout_field_editor_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'Checkout Field Editor', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Customize checkout fields. Add, remove, reorder, and modify checkout form fields without coding.', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <div class="fmo-settings-container">
                <!-- Field Management Interface -->
                <div class="fmo-card" style="margin-bottom: 30px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                        <h2 class="fmo-card-title" style="margin: 0;"><?php esc_html_e( 'Manage Checkout Fields', 'flexible-minimum-order' ); ?></h2>
                        <button type="button" id="flexmior-add-checkout-field" class="fmo-btn fmo-btn-primary"><?php esc_html_e( '+ Add Field', 'flexible-minimum-order' ); ?></button>
                    </div>
                    
                    <div id="flexmior-fields-list" style="margin-top: 20px;">
                        <div style="text-align: center; padding: 40px; color: #999;">
                            <p><?php esc_html_e( 'Loading fields...', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Field Form Modal -->
                <div id="flexmior-field-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center; overflow-y: auto; padding: 20px;">
                    <div style="background: #fff; padding: 30px; border-radius: 8px; max-width: 700px; width: 100%; max-height: 90vh; margin: 0 auto; box-shadow: 0 4px 20px rgba(0,0,0,0.15); position: relative; overflow-y: auto;">
                        <button type="button" id="flexmior-close-field-modal" style="position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 28px; color: #666; cursor: pointer; padding: 0; width: 30px; height: 30px; line-height: 28px; text-align: center; border-radius: 50%; transition: all 0.2s;">&times;</button>
                        <h2 style="margin: 0 0 25px 0; font-size: 22px; color: #333; font-weight: 600;"><?php esc_html_e( 'Add New Field', 'flexible-minimum-order' ); ?></h2>
                        
                        <form id="flexmior-field-form" style="margin: 0;">
                            <input type="hidden" id="field-id" name="id" value="0">
                            
                            <!-- Основни настройки -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 6px; margin-bottom: 20px;">
                                <h3 style="margin: 0 0 15px 0; font-size: 16px; color: #333; font-weight: 600;"><?php esc_html_e( 'Basic Settings', 'flexible-minimum-order' ); ?></h3>
                                
                                <div style="margin-bottom: 15px;">
                                    <label for="field-label" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                        <?php esc_html_e( 'Field Label', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
                                    </label>
                                    <input type="text" id="field-label" name="field_label" placeholder="<?php esc_attr_e( 'e.g., Company Name', 'flexible-minimum-order' ); ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                </div>
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                    <div>
                                        <label for="field-type" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                            <?php esc_html_e( 'Field Type', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
                                        </label>
                                        <select id="field-type" name="field_type" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #fff;">
                                            <option value="text"><?php esc_html_e( 'Text', 'flexible-minimum-order' ); ?></option>
                                            <option value="textarea"><?php esc_html_e( 'Textarea', 'flexible-minimum-order' ); ?></option>
                                            <option value="email"><?php esc_html_e( 'Email', 'flexible-minimum-order' ); ?></option>
                                            <option value="tel"><?php esc_html_e( 'Phone', 'flexible-minimum-order' ); ?></option>
                                            <option value="number"><?php esc_html_e( 'Number', 'flexible-minimum-order' ); ?></option>
                                            <option value="select"><?php esc_html_e( 'Select Dropdown', 'flexible-minimum-order' ); ?></option>
                                            <option value="radio"><?php esc_html_e( 'Radio Buttons', 'flexible-minimum-order' ); ?></option>
                                            <option value="checkbox"><?php esc_html_e( 'Checkbox', 'flexible-minimum-order' ); ?></option>
                                            <option value="date"><?php esc_html_e( 'Date', 'flexible-minimum-order' ); ?></option>
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label for="field-position" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                            <?php esc_html_e( 'Position', 'flexible-minimum-order' ); ?>
                                        </label>
                                        <select id="field-position" name="field_position" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #fff;">
                                            <option value="billing"><?php esc_html_e( 'Billing', 'flexible-minimum-order' ); ?></option>
                                            <option value="shipping"><?php esc_html_e( 'Shipping', 'flexible-minimum-order' ); ?></option>
                                            <option value="order"><?php esc_html_e( 'Order Notes', 'flexible-minimum-order' ); ?></option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div id="field-options-container" style="margin-bottom: 15px; display: none;">
                                    <label for="field-options" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                        <?php esc_html_e( 'Options', 'flexible-minimum-order' ); ?>
                                    </label>
                                    <textarea id="field-options" name="field_options" rows="4" placeholder="<?php esc_attr_e( 'One option per line&#10;Example:&#10;Option 1&#10;Option 2', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
                                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'One option per line. For key:value format, use: key:Value', 'flexible-minimum-order' ); ?></p>
                                </div>
                                
                                <div>
                                    <label for="field-placeholder" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                        <?php esc_html_e( 'Placeholder Text', 'flexible-minimum-order' ); ?>
                                    </label>
                                    <input type="text" id="field-placeholder" name="field_placeholder" placeholder="<?php esc_attr_e( 'e.g., Enter your company name', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                </div>
                            </div>
                            
                            <!-- Опции -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 6px; margin-bottom: 20px;">
                                <h3 style="margin: 0 0 15px 0; font-size: 16px; color: #333; font-weight: 600;"><?php esc_html_e( 'Options', 'flexible-minimum-order' ); ?></h3>
                                
                                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd;">
                                        <input type="checkbox" id="field-required" name="field_required" value="1" style="margin: 0;">
                                        <span style="font-weight: 500;"><?php esc_html_e( 'Required Field', 'flexible-minimum-order' ); ?></span>
                                    </label>
                                    
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd;">
                                        <input type="checkbox" id="field-enabled" name="field_enabled" value="1" checked style="margin: 0;">
                                        <span style="font-weight: 500;"><?php esc_html_e( 'Enabled', 'flexible-minimum-order' ); ?></span>
                                    </label>
                                    
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd;">
                                        <input type="checkbox" id="field-show-in-email" name="field_show_in_email" value="1" checked style="margin: 0;">
                                        <span style="font-weight: 500;"><?php esc_html_e( 'Show in Email', 'flexible-minimum-order' ); ?></span>
                                    </label>
                                    
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd;">
                                        <input type="checkbox" id="field-show-in-order" name="field_show_in_order" value="1" checked style="margin: 0;">
                                        <span style="font-weight: 500;"><?php esc_html_e( 'Show in Order', 'flexible-minimum-order' ); ?></span>
                                    </label>
                                </div>
                            </div>
                            
                            <!-- Разширени настройки (скрити по подразбиране) -->
                            <div style="margin-bottom: 20px;">
                                <button type="button" id="toggle-advanced-settings" style="width: 100%; padding: 12px; background: #f0f0f0; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; font-weight: 500; color: #555; text-align: left; display: flex; justify-content: space-between; align-items: center;">
                                    <span><?php esc_html_e( 'Advanced Settings', 'flexible-minimum-order' ); ?></span>
                                    <span id="advanced-toggle-icon" style="font-size: 18px;">▼</span>
                                </button>
                                
                                <div id="advanced-settings" style="display: none; background: #f8f9fa; padding: 20px; border-radius: 6px; margin-top: 10px; border: 1px solid #e0e0e0;">
                                    <div style="margin-bottom: 15px;">
                                        <label for="field-key" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                            <?php esc_html_e( 'Field Key', 'flexible-minimum-order' ); ?>
                                        </label>
                                        <input type="text" id="field-key" name="field_key" placeholder="<?php esc_attr_e( 'Auto-generated if empty', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'Unique identifier. Leave empty to auto-generate from label.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    
                                    <div style="margin-bottom: 15px;">
                                        <label for="field-description" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                            <?php esc_html_e( 'Help Text', 'flexible-minimum-order' ); ?>
                                        </label>
                                        <textarea id="field-description" name="field_description" rows="2" placeholder="<?php esc_attr_e( 'Help text shown below the field', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
                                    </div>
                                    
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                        <div>
                                            <label for="field-default-value" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                                <?php esc_html_e( 'Default Value', 'flexible-minimum-order' ); ?>
                                            </label>
                                            <input type="text" id="field-default-value" name="field_default_value" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        </div>
                                        
                                        <div>
                                            <label for="field-priority" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                                <?php esc_html_e( 'Priority', 'flexible-minimum-order' ); ?>
                                            </label>
                                            <input type="number" id="field-priority" name="field_priority" value="100" min="1" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                            <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'Use drag & drop to reorder', 'flexible-minimum-order' ); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div style="margin-top: 15px;">
                                        <label for="field-validation" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                            <?php esc_html_e( 'Validation', 'flexible-minimum-order' ); ?>
                                        </label>
                                        <select id="field-validation" name="field_validation" multiple style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; min-height: 80px;">
                                            <option value="email"><?php esc_html_e( 'Email', 'flexible-minimum-order' ); ?></option>
                                            <option value="phone"><?php esc_html_e( 'Phone', 'flexible-minimum-order' ); ?></option>
                                            <option value="numeric"><?php esc_html_e( 'Numeric', 'flexible-minimum-order' ); ?></option>
                                        </select>
                                        <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'Hold Ctrl/Cmd to select multiple', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
                                        <div>
                                            <label for="field-css-class" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                                <?php esc_html_e( 'CSS Class', 'flexible-minimum-order' ); ?>
                                            </label>
                                            <input type="text" id="field-css-class" name="field_css_class" placeholder="form-row-wide" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        </div>
                                        
                                        <div>
                                            <label for="field-wrapper-class" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                                <?php esc_html_e( 'Wrapper CSS Class', 'flexible-minimum-order' ); ?>
                                            </label>
                                            <input type="text" id="field-wrapper-class" name="field_wrapper_class" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Бутони -->
                            <div style="display: flex; gap: 10px; justify-content: flex-end; padding-top: 15px; border-top: 1px solid #e0e0e0;">
                                <button type="button" id="flexmior-cancel-field" style="padding: 10px 20px; background: #f0f0f0; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; font-weight: 500; color: #555;"><?php esc_html_e( 'Cancel', 'flexible-minimum-order' ); ?></button>
                                <button type="submit" style="padding: 10px 25px; background: #2271b1; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; font-size: 14px;"><?php esc_html_e( 'Save Field', 'flexible-minimum-order' ); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <style>
                #flexmior-close-field-modal:hover {
                    background: #f0f0f0 !important;
                    color: #333 !important;
                }
                #flexmior-field-modal input[type="text"],
                #flexmior-field-modal input[type="number"],
                #flexmior-field-modal textarea,
                #flexmior-field-modal select {
                    transition: border-color 0.2s;
                }
                #flexmior-field-modal input[type="text"]:focus,
                #flexmior-field-modal input[type="number"]:focus,
                #flexmior-field-modal textarea:focus,
                #flexmior-field-modal select:focus {
                    outline: none;
                    border-color: #2271b1;
                    box-shadow: 0 0 0 2px rgba(34, 113, 177, 0.1);
                }
                #flexmior-field-modal button[type="submit"]:hover {
                    background: #135e96 !important;
                }
                #flexmior-field-modal button[type="button"]:hover {
                    background: #e0e0e0 !important;
                }
                </style>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            var fieldsNonce = '<?php echo esc_js( wp_create_nonce( 'flexmior_checkout_fields_nonce' ) ); ?>';
            
            // Показване/скриване на опциите според типа на полето
            $('#field-type').on('change', function() {
                var type = $(this).val();
                if (['select', 'radio', 'checkbox'].indexOf(type) !== -1) {
                    $('#field-options-container').slideDown();
                } else {
                    $('#field-options-container').slideUp();
                }
            });
            
            // Toggle за разширени настройки
            $('#toggle-advanced-settings').on('click', function() {
                var $advanced = $('#advanced-settings');
                var $icon = $('#advanced-toggle-icon');
                if ($advanced.is(':visible')) {
                    $advanced.slideUp();
                    $icon.text('▼');
                } else {
                    $advanced.slideDown();
                    $icon.text('▲');
                }
            });
            
            // Автоматично генериране на field key от label
            $('#field-label').on('blur', function() {
                var $keyField = $('#field-key');
                if (!$keyField.val() || $keyField.data('auto-generated')) {
                    var label = $(this).val();
                    if (label) {
                        var key = label.toLowerCase()
                            .replace(/[^a-z0-9]+/g, '_')
                            .replace(/^_+|_+$/g, '');
                        if (key) {
                            $keyField.val('custom_' + key);
                            $keyField.data('auto-generated', true);
                        }
                    }
                }
            });
            
            // Премахваме auto-generated флага когато потребителят редактира key ръчно
            $('#field-key').on('input', function() {
                $(this).data('auto-generated', false);
            });
            
            // Зареждане на полета
            function loadFields() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_get_checkout_fields',
                        nonce: fieldsNonce
                    },
                    success: function(response) {
                        if (response.success) {
                            displayFields(
                                response.data.fields || [],
                                response.data.default_fields || [],
                                response.data.hidden_default_fields || [],
                                response.data.default_fields_required || {},
                                response.data.default_fields_priority || {},
                                response.data.default_fields_custom || {}
                            );
                        } else {
                            $('#flexmior-fields-list').html('<div style="text-align: center; padding: 40px; color: #999;"><p><?php echo esc_js( __( 'No fields found.', 'flexible-minimum-order' ) ); ?></p></div>');
                        }
                    },
                    error: function() {
                        $('#flexmior-fields-list').html('<div style="text-align: center; padding: 40px; color: #dc3545;"><p><?php echo esc_js( __( 'Error loading fields.', 'flexible-minimum-order' ) ); ?></p></div>');
                    }
                });
            }
            
            // Показване на полета
            function displayFields(customFields, defaultFields, hiddenDefaultFields, defaultFieldsRequired, defaultFieldsPriority, defaultFieldsCustom) {
                var html = '';
                defaultFieldsCustom = defaultFieldsCustom || {};
                
                // Показваме стандартните полета
                if (defaultFields && defaultFields.length > 0) {
                    // Сортираме полетата според priority настройките
                    defaultFields.sort(function(a, b) {
                        var priorityA = defaultFieldsPriority[a.field_key] !== undefined ? defaultFieldsPriority[a.field_key] : a.field_priority;
                        var priorityB = defaultFieldsPriority[b.field_key] !== undefined ? defaultFieldsPriority[b.field_key] : b.field_priority;
                        return priorityA - priorityB;
                    });
                    
                    // Групираме полетата по позиция
                    var fieldsByPosition = {
                        'billing': [],
                        'shipping': [],
                        'order': []
                    };
                    
                    defaultFields.forEach(function(field) {
                        if (fieldsByPosition[field.field_position]) {
                            fieldsByPosition[field.field_position].push(field);
                        }
                    });
                    
                    html += '<div class="fmo-card" style="margin-bottom: 20px; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
                    html += '<div style="background: #2271b1; padding: 14px 20px; border-bottom: 1px solid #e5e7eb;">';
                    html += '<div style="display: flex; align-items: center; justify-content: space-between;">';
                    html += '<h3 style="margin: 0; font-size: 15px; font-weight: 600; color: #fff; display: flex; align-items: center; gap: 10px;">';
                    html += '<span class="dashicons dashicons-admin-settings" style="font-size: 18px; width: 18px; height: 18px;"></span>';
                    html += '<?php echo esc_js( __( 'Default WooCommerce Fields', 'flexible-minimum-order' ) ); ?>';
                    html += '</h3>';
                    html += '<span style="font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.9); background: rgba(255,255,255,0.15); padding: 4px 10px; border-radius: 12px;">' + defaultFields.length + ' <?php echo esc_js( __( 'fields', 'flexible-minimum-order' ) ); ?></span>';
                    html += '</div>';
                    html += '</div>';
                    
                    // Показваме всяка позиция отделно
                    var positionLabels = {
                        'billing': { label: '<?php echo esc_js( __( 'Billing Fields', 'flexible-minimum-order' ) ); ?>', icon: 'dashicons-admin-users', color: '#1976d2', bg: '#e3f2fd' },
                        'shipping': { label: '<?php echo esc_js( __( 'Shipping Fields', 'flexible-minimum-order' ) ); ?>', icon: 'dashicons-cart', color: '#388e3c', bg: '#e8f5e9' },
                        'order': { label: '<?php echo esc_js( __( 'Order Fields', 'flexible-minimum-order' ) ); ?>', icon: 'dashicons-clipboard', color: '#f57c00', bg: '#fff3e0' }
                    };
                    
                    Object.keys(fieldsByPosition).forEach(function(position) {
                        var positionFields = fieldsByPosition[position];
                        if (positionFields.length === 0) return;
                        
                        var posInfo = positionLabels[position] || { label: position, icon: 'dashicons-admin-generic', color: '#757575', bg: '#f5f5f5' };
                        
                        html += '<div style="margin-bottom: 30px; padding: 0 20px 20px 20px;">';
                        html += '<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 2px solid ' + posInfo.color + ';">';
                        html += '<span class="dashicons ' + posInfo.icon + '" style="font-size: 20px; width: 20px; height: 20px; color: ' + posInfo.color + ';"></span>';
                        html += '<h4 style="margin: 0; font-size: 14px; font-weight: 600; color: #1d2327;">' + posInfo.label + '</h4>';
                        html += '<span style="margin-left: auto; font-size: 12px; color: #646970; background: ' + posInfo.bg + '; padding: 2px 8px; border-radius: 10px;">' + positionFields.length + '</span>';
                        html += '</div>';
                        html += '<div class="fmo-fields-group fmo-fields-group-' + position + '" data-position="' + position + '" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px;">';
                        
                        positionFields.forEach(function(field, index) {
                        var isHidden = hiddenDefaultFields.indexOf(field.field_key) !== -1;
                        var statusClass = isHidden ? 'disabled' : 'enabled';
                        var statusText = isHidden ? '<?php echo esc_js( __( 'Hidden', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Visible', 'flexible-minimum-order' ) ); ?>';
                        
                        // Проверяваме required статуса (ако е променен, използваме новата стойност)
                        var isRequired = defaultFieldsRequired[field.field_key] !== undefined ? defaultFieldsRequired[field.field_key] == 1 : field.field_required == 1;
                        
                        // Икони за различните типове
                        var typeIcons = {
                            'text': 'dashicons-editor-textcolor',
                            'email': 'dashicons-email',
                            'tel': 'dashicons-phone',
                            'textarea': 'dashicons-editor-paragraph',
                            'select': 'dashicons-arrow-down-alt2',
                            'radio': 'dashicons-marker',
                            'checkbox': 'dashicons-yes-alt',
                            'country': 'dashicons-admin-site',
                            'state': 'dashicons-location',
                            'date': 'dashicons-calendar-alt'
                        };
                        var typeIcon = typeIcons[field.field_type] || 'dashicons-admin-generic';
                        
                        // Цветове за позициите
                        var positionColors = {
                            'billing': { bg: '#e3f2fd', color: '#1976d2', icon: 'dashicons-admin-users' },
                            'shipping': { bg: '#e8f5e9', color: '#388e3c', icon: 'dashicons-cart' },
                            'order': { bg: '#fff3e0', color: '#f57c00', icon: 'dashicons-clipboard' }
                        };
                        var posColor = positionColors[field.field_position] || { bg: '#f5f5f5', color: '#757575', icon: 'dashicons-admin-generic' };
                        
                        var cardOpacity = isHidden ? '0.7' : '1';
                        var cardBorder = isHidden ? '1px dashed #e5e7eb' : '1px solid #e5e7eb';
                        var cardBg = isHidden ? '#fafafa' : '#fff';
                        
                        html += '<div data-field-key="' + escapeHtml(field.field_key) + '" class="fmo-field-card" style="background: ' + cardBg + '; border: ' + cardBorder + '; border-radius: 8px; padding: 16px; transition: all 0.2s ease; cursor: move; position: relative; opacity: ' + cardOpacity + '; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
                        
                        // Hidden badge
                        if (isHidden) {
                            html += '<div style="position: absolute; top: -8px; right: 12px; background: #646970; color: #fff; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo esc_js( __( 'Hidden', 'flexible-minimum-order' ) ); ?></div>';
                        }
                        
                        // Drag handle
                        html += '<div style="position: absolute; top: 12px; right: 12px; cursor: move; color: #646970; opacity: 0.5; transition: opacity 0.2s;">';
                        html += '<span class="dashicons dashicons-move" style="font-size: 18px; width: 18px; height: 18px;"></span>';
                        html += '</div>';
                        
                        // Header с label и required badge
                        var displayLabel = (defaultFieldsCustom[field.field_key] && defaultFieldsCustom[field.field_key].label) ? defaultFieldsCustom[field.field_key].label : field.field_label;
                        html += '<div style="display: flex; align-items: flex-start; gap: 10px; margin-bottom: 12px; padding-right: 30px;">';
                        html += '<div style="flex: 1;">';
                        html += '<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">';
                        html += '<span class="dashicons ' + typeIcon + '" style="font-size: 20px; width: 20px; height: 20px; color: #2271b1;"></span>';
                        html += '<h4 style="margin: 0; font-size: 14px; font-weight: 600; color: #1d2327; line-height: 1.4;">' + escapeHtml(displayLabel) + '</h4>';
                        if (isRequired) {
                            html += '<span style="display: inline-flex; align-items: center; justify-content: center; width: 18px; height: 18px; background: #f8d7da; color: #721c24; border-radius: 50%; font-size: 11px; font-weight: 700; flex-shrink: 0;">*</span>';
                        }
                        html += '</div>';
                        html += '<code style="display: block; background: #f8f9fa; padding: 4px 8px; border-radius: 4px; font-size: 11px; color: #646970; font-family: \'Monaco\', \'Menlo\', monospace; border: 1px solid #e5e7eb; margin-top: 6px; word-break: break-all;">' + escapeHtml(field.field_key) + '</code>';
                        html += '</div>';
                        html += '</div>';
                        
                        // Meta информация в grid
                        html += '<div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 14px;">';
                        
                        // Type
                        html += '<div style="display: flex; align-items: center; gap: 6px; padding: 6px 10px; background: #f8f9fa; border-radius: 4px; border: 1px solid #e5e7eb;">';
                        html += '<span style="font-size: 11px; color: #646970; font-weight: 500; text-transform: uppercase; letter-spacing: 0.3px;"><?php echo esc_js( __( 'Type', 'flexible-minimum-order' ) ); ?>:</span>';
                        html += '<span style="font-size: 12px; color: #1d2327; font-weight: 600; margin-left: auto; text-transform: capitalize;">' + escapeHtml(field.field_type) + '</span>';
                        html += '</div>';
                        
                        // Position
                        html += '<div style="display: flex; align-items: center; gap: 6px; padding: 6px 10px; background: ' + posColor.bg + '; border-radius: 4px; border: 1px solid ' + posColor.color + ';">';
                        html += '<span class="dashicons ' + posColor.icon + '" style="font-size: 14px; width: 14px; height: 14px; color: ' + posColor.color + ';"></span>';
                        html += '<span style="font-size: 12px; color: ' + posColor.color + '; font-weight: 600; text-transform: capitalize;">' + escapeHtml(field.field_position) + '</span>';
                        html += '</div>';
                        
                        html += '</div>';
                        
                        // Status и Required в един ред
                        html += '<div style="display: flex; gap: 8px; margin-bottom: 14px;">';
                        html += '<div style="flex: 1; display: flex; align-items: center; gap: 6px; padding: 6px 10px; background: #f8f9fa; border-radius: 4px; border: 1px solid #e5e7eb;">';
                        html += '<span style="width: 8px; height: 8px; border-radius: 50%; background: ' + (isRequired ? '#46b450' : '#e5e7eb') + ';"></span>';
                        html += '<span style="font-size: 11px; color: #646970; font-weight: 500;"><?php echo esc_js( __( 'Required', 'flexible-minimum-order' ) ); ?>:</span>';
                        html += '<span style="font-size: 12px; color: #1d2327; font-weight: 600; margin-left: auto;">' + (isRequired ? '<?php echo esc_js( __( 'Yes', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'No', 'flexible-minimum-order' ) ); ?>') + '</span>';
                        html += '</div>';
                        html += '<div style="flex: 1;">';
                        html += '<span class="fmo-status-badge ' + statusClass + '" style="display: inline-block; width: 100%; text-align: center;">' + statusText + '</span>';
                        html += '</div>';
                        html += '</div>';
                        
                        // Action buttons
                        var customLabel = (defaultFieldsCustom[field.field_key] && defaultFieldsCustom[field.field_key].label) ? defaultFieldsCustom[field.field_key].label : field.field_label;
                        html += '<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px;">';
                        html += '<button type="button" class="button button-small edit-default-field" data-field-key="' + escapeHtml(field.field_key) + '" data-field-label="' + escapeHtml(customLabel) + '" data-field-placeholder="' + escapeHtml((defaultFieldsCustom[field.field_key] && defaultFieldsCustom[field.field_key].placeholder) || field.field_placeholder || '') + '" data-field-description="' + escapeHtml((defaultFieldsCustom[field.field_key] && defaultFieldsCustom[field.field_key].description) || field.field_description || '') + '" style="padding: 6px 10px; height: auto; line-height: 1.3; font-size: 11px; border-radius: 4px; border: 1px solid #646970; background: #fff; color: #646970; transition: all 0.2s; font-weight: 500; cursor: pointer;">';
                        html += '<span class="dashicons dashicons-edit" style="font-size: 13px; width: 13px; height: 13px; vertical-align: middle; margin-right: 3px;"></span>';
                        html += '<?php echo esc_js( __( 'Edit', 'flexible-minimum-order' ) ); ?>';
                        html += '</button>';
                        html += '<button type="button" class="button button-small toggle-default-field" data-field-key="' + escapeHtml(field.field_key) + '" data-hidden="' + (isHidden ? '1' : '0') + '" style="padding: 6px 10px; height: auto; line-height: 1.3; font-size: 11px; border-radius: 4px; border: 1px solid ' + (isHidden ? '#46b450' : '#2271b1') + '; background: ' + (isHidden ? '#46b450' : '#fff') + '; color: ' + (isHidden ? '#fff' : '#2271b1') + '; transition: all 0.2s; font-weight: 500; cursor: pointer;">';
                        html += '<span class="dashicons ' + (isHidden ? 'dashicons-visibility' : 'dashicons-hidden') + '" style="font-size: 13px; width: 13px; height: 13px; vertical-align: middle; margin-right: 3px;"></span>';
                        html += (isHidden ? '<?php echo esc_js( __( 'Show', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Hide', 'flexible-minimum-order' ) ); ?>');
                        html += '</button>';
                        html += '<button type="button" class="button button-small toggle-default-required" data-field-key="' + escapeHtml(field.field_key) + '" data-required="' + (isRequired ? '1' : '0') + '" style="padding: 6px 10px; height: auto; line-height: 1.3; font-size: 11px; border-radius: 4px; border: 1px solid ' + (isRequired ? '#2271b1' : '#46b450') + '; background: ' + (isRequired ? '#fff' : '#46b450') + '; color: ' + (isRequired ? '#2271b1' : '#fff') + '; transition: all 0.2s; font-weight: 500; cursor: pointer;">';
                        html += '<span class="dashicons ' + (isRequired ? 'dashicons-dismiss' : 'dashicons-yes-alt') + '" style="font-size: 13px; width: 13px; height: 13px; vertical-align: middle; margin-right: 3px;"></span>';
                        html += (isRequired ? '<?php echo esc_js( __( 'Not Req', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Required', 'flexible-minimum-order' ) ); ?>');
                        html += '</button>';
                        html += '</div>';
                        
                        html += '</div>';
                        });
                        
                        html += '</div>';
                        html += '</div>';
                    });
                    
                    html += '</div>';
                }
                
                // Показваме custom полетата
                html += '<div>';
                html += '<h3 style="font-size: 18px; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e5e7eb;"><?php echo esc_js( __( 'Custom Fields', 'flexible-minimum-order' ) ); ?></h3>';
                
                if (customFields.length === 0) {
                    html += '<div style="text-align: center; padding: 40px; color: #999;"><p><?php echo esc_js( __( 'No custom fields found. Click "Add Field" to create one.', 'flexible-minimum-order' ) ); ?></p></div>';
                } else {
                    html += '<table class="wp-list-table widefat fixed striped" id="fields-sortable" style="margin-top: 0;"><thead><tr>';
                    html += '<th style="width: 30px;"><?php echo esc_js( __( 'Order', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 20%;"><?php echo esc_js( __( 'Label', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 15%;"><?php echo esc_js( __( 'Key', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 10%;"><?php echo esc_js( __( 'Type', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 10%;"><?php echo esc_js( __( 'Position', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 10%;"><?php echo esc_js( __( 'Priority', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 10%;"><?php echo esc_js( __( 'Status', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 15%;"><?php echo esc_js( __( 'Actions', 'flexible-minimum-order' ) ); ?></th>';
                    html += '</tr></thead><tbody>';
                    
                    customFields.forEach(function(field) {
                        var statusClass = field.field_enabled == 1 ? 'enabled' : 'disabled';
                        var statusText = field.field_enabled == 1 ? '<?php echo esc_js( __( 'Enabled', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Disabled', 'flexible-minimum-order' ) ); ?>';
                        var requiredBadge = field.field_required == 1 ? '<span style="color: #dc3545; margin-left: 5px;">*</span>' : '';
                        
                        html += '<tr data-id="' + field.id + '">';
                        html += '<td style="cursor: move; user-select: none;"><span class="dashicons dashicons-move"></span></td>';
                        html += '<td><strong>' + escapeHtml(field.field_label) + requiredBadge + '</strong></td>';
                        html += '<td><code>' + escapeHtml(field.field_key) + '</code></td>';
                        html += '<td>' + escapeHtml(field.field_type) + '</td>';
                        html += '<td>' + escapeHtml(field.field_position) + '</td>';
                        html += '<td>' + field.field_priority + '</td>';
                        html += '<td><span class="fmo-status-badge ' + statusClass + '">' + statusText + '</span></td>';
                        html += '<td>';
                        html += '<button type="button" class="button button-small edit-field" data-id="' + field.id + '" style="margin-right: 5px;"><?php echo esc_js( __( 'Edit', 'flexible-minimum-order' ) ); ?></button>';
                        html += '<button type="button" class="button button-small toggle-field" data-id="' + field.id + '" data-enabled="' + field.field_enabled + '" style="margin-right: 5px;">' + (field.field_enabled == 1 ? '<?php echo esc_js( __( 'Disable', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Enable', 'flexible-minimum-order' ) ); ?>') + '</button>';
                        html += '<button type="button" class="button button-small delete-field" data-id="' + field.id + '" style="color: #dc3545;"><?php echo esc_js( __( 'Delete', 'flexible-minimum-order' ) ); ?></button>';
                        html += '</td>';
                        html += '</tr>';
                    });
                    
                    html += '</tbody></table>';
                }
                
                html += '</div>';
                $('#flexmior-fields-list').html(html);
                
                // Изчакваме малко за да се рендерира DOM-ът
                setTimeout(function() {
                    // Проверяваме дали jQuery UI sortable е зареден
                    if (typeof $.fn.sortable === 'undefined') {
                        console.error('jQuery UI sortable не е зареден!');
                        // Опитваме се да го заредим ръчно
                        if (typeof $.ui === 'undefined') {
                            console.error('jQuery UI не е зареден!');
                            return;
                        }
                    }
                    
                    // Инициализиране на sortable за стандартните полета (групи)
                    $('.fmo-fields-group').each(function() {
                        var $group = $(this);
                        var position = $group.data('position');
                        
                        // Премахваме старата инициализация ако съществува
                        if ($group.hasClass('ui-sortable')) {
                            $group.sortable('destroy');
                        }
                        
                        $group.sortable({
                            items: '.fmo-field-card',
                            handle: '.fmo-field-card',
                            cursor: 'move',
                            opacity: 0.7,
                            tolerance: 'pointer',
                            helper: 'clone',
                            placeholder: 'fmo-field-card ui-sortable-placeholder',
                            forcePlaceholderSize: true,
                            connectWith: '.fmo-fields-group',
                            update: function(event, ui) {
                                // Събираме всички field keys от всички групи
                                var allFieldKeys = [];
                                $('.fmo-fields-group').each(function() {
                                    $(this).find('.fmo-field-card').each(function() {
                                        var fieldKey = $(this).data('field-key');
                                        if (fieldKey) {
                                            allFieldKeys.push(fieldKey);
                                        }
                                    });
                                });
                                
                                if (allFieldKeys.length > 0) {
                                    $.ajax({
                                        url: ajaxurl,
                                        type: 'POST',
                                        data: {
                                            action: 'flexmior_reorder_default_fields',
                                            nonce: fieldsNonce,
                                            fields: allFieldKeys
                                        },
                                        success: function(response) {
                                            if (response.success) {
                                                loadFields();
                                            }
                                        },
                                        error: function() {
                                            alert('<?php echo esc_js( __( 'Error reordering fields.', 'flexible-minimum-order' ) ); ?>');
                                            loadFields(); // Презареждаме при грешка
                                        }
                                    });
                                }
                            }
                        });
                    });
                    
                    console.log('Sortable инициализиран за стандартни полета (групи)');
                    
                    // Инициализиране на sortable за custom полета
                    var $customTable = $('#fields-sortable');
                    if ($customTable.length && $.fn.sortable) {
                        var $customTbody = $customTable.find('tbody');
                        
                        // Премахваме старата инициализация ако съществува
                        if ($customTbody.hasClass('ui-sortable')) {
                            $customTbody.sortable('destroy');
                        }
                        
                        $customTbody.sortable({
                            handle: 'td:first-child',
                            axis: 'y',
                            cursor: 'move',
                            opacity: 0.6,
                            tolerance: 'pointer',
                            helper: 'clone',
                            update: function(event, ui) {
                                var fieldIds = [];
                                $customTbody.find('tr').each(function() {
                                    var id = $(this).data('id');
                                    if (id) {
                                        fieldIds.push(id);
                                    }
                                });
                                
                                if (fieldIds.length > 0) {
                                    $.ajax({
                                        url: ajaxurl,
                                        type: 'POST',
                                        data: {
                                            action: 'flexmior_reorder_checkout_fields',
                                            nonce: fieldsNonce,
                                            fields: fieldIds
                                        },
                                        success: function(response) {
                                            if (response.success) {
                                                loadFields();
                                            }
                                        },
                                        error: function() {
                                            alert('<?php echo esc_js( __( 'Error reordering fields.', 'flexible-minimum-order' ) ); ?>');
                                            loadFields(); // Презареждаме при грешка
                                        }
                                    });
                                }
                            }
                        });
                        
                        console.log('Sortable инициализиран за custom полета');
                    } else {
                        console.log('Не може да се инициализира sortable за custom полета:', {
                            tableExists: $customTable.length > 0,
                            sortableAvailable: typeof $.fn.sortable !== 'undefined'
                        });
                    }
                }, 100);
                
                // Превключване на стандартни полета (Show/Hide)
                $(document).off('click', '.toggle-default-field').on('click', '.toggle-default-field', function(e) {
                    e.preventDefault();
                    var fieldKey = $(this).data('field-key');
                    var button = $(this);
                    
                    if (!fieldKey) {
                        alert('<?php echo esc_js( __( 'Invalid field key.', 'flexible-minimum-order' ) ); ?>');
                        return;
                    }
                    
                    // Показваме loading индикатор
                    button.prop('disabled', true).text('<?php echo esc_js( __( 'Loading...', 'flexible-minimum-order' ) ); ?>');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'flexmior_toggle_default_field',
                            nonce: fieldsNonce,
                            field_key: fieldKey
                        },
                        success: function(response) {
                            if (response.success) {
                                // Презареждаме полетата
                                loadFields();
                            } else {
                                button.prop('disabled', false);
                                alert(response.data.message || '<?php echo esc_js( __( 'Error toggling field.', 'flexible-minimum-order' ) ); ?>');
                            }
                        },
                        error: function(xhr, status, error) {
                            button.prop('disabled', false);
                            console.error('AJAX Error:', error);
                            alert('<?php echo esc_js( __( 'Error toggling field. Please try again.', 'flexible-minimum-order' ) ); ?>');
                        }
                    });
                });
                
                // Превключване на required статуса на стандартни полета
                $(document).off('click', '.toggle-default-required').on('click', '.toggle-default-required', function() {
                    var fieldKey = $(this).data('field-key');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'flexmior_toggle_default_field_required',
                            nonce: fieldsNonce,
                            field_key: fieldKey
                        },
                        success: function(response) {
                            if (response.success) {
                                loadFields();
                            } else {
                                alert(response.data.message || '<?php echo esc_js( __( 'Error toggling required status.', 'flexible-minimum-order' ) ); ?>');
                            }
                        },
                        error: function() {
                            alert('<?php echo esc_js( __( 'Error toggling required status.', 'flexible-minimum-order' ) ); ?>');
                        }
                    });
                });
            }
            
            function escapeHtml(text) {
                var map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return text.replace(/[&<>"']/g, function(m) { return map[m]; });
            }
            
            // Отваряне на модал за добавяне
            $('#flexmior-add-checkout-field').on('click', function() {
                resetFieldForm();
                $('#flexmior-field-modal').css('display', 'flex');
            });
            
            // Затваряне на модал
            $('#flexmior-cancel-field, #flexmior-close-field-modal, #flexmior-field-modal').on('click', function(e) {
                if (e.target === this || $(e.target).is('#flexmior-close-field-modal, #flexmior-cancel-field')) {
                    $('#flexmior-field-modal').css('display', 'none');
                }
            });
            
            // Ресет на формата
            function resetFieldForm() {
                $('#field-id').val('0');
                $('#field-key').val('');
                $('#field-type').val('text');
                $('#field-label').val('');
                $('#field-placeholder').val('');
                $('#field-default-value').val('');
                $('#field-options').val('');
                $('#field-position').val('billing');
                $('#field-priority').val('100');
                $('#field-validation').val([]);
                $('#field-description').val('');
                $('#field-css-class').val('');
                $('#field-wrapper-class').val('');
                $('#field-required').prop('checked', false);
                $('#field-enabled').prop('checked', true);
                $('#field-show-in-email').prop('checked', true);
                $('#field-show-in-order').prop('checked', true);
                $('#field-options-container').hide();
            }
            
            // Запазване на поле
            $('#flexmior-field-form').on('submit', function(e) {
                e.preventDefault();
                
                var validation = [];
                $('#field-validation option:selected').each(function() {
                    validation.push($(this).val());
                });
                
                var data = {
                    action: 'flexmior_save_checkout_field',
                    nonce: fieldsNonce,
                    id: $('#field-id').val(),
                    field_key: $('#field-key').val(),
                    field_type: $('#field-type').val(),
                    field_label: $('#field-label').val(),
                    field_placeholder: $('#field-placeholder').val(),
                    field_default_value: $('#field-default-value').val(),
                    field_options: $('#field-options').val(),
                    field_required: $('#field-required').is(':checked') ? 1 : 0,
                    field_enabled: $('#field-enabled').is(':checked') ? 1 : 0,
                    field_position: $('#field-position').val(),
                    field_priority: $('#field-priority').val(),
                    field_validation: validation.join(','),
                    field_conditional_logic: '',
                    field_show_in_email: $('#field-show-in-email').is(':checked') ? 1 : 0,
                    field_show_in_order: $('#field-show-in-order').is(':checked') ? 1 : 0,
                    field_css_class: $('#field-css-class').val(),
                    field_wrapper_class: $('#field-wrapper-class').val(),
                    field_description: $('#field-description').val()
                };
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: data,
                    success: function(response) {
                        if (response.success) {
                            $('#flexmior-field-modal').css('display', 'none');
                            loadFields();
                            alert(response.data.message || '<?php echo esc_js( __( 'Field saved successfully.', 'flexible-minimum-order' ) ); ?>');
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error saving field.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error saving field.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Редактиране на поле
            $(document).on('click', '.edit-field', function() {
                var id = $(this).data('id');
                var row = $(this).closest('tr');
                
                // Вземаме данните от AJAX
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_get_checkout_fields',
                        nonce: fieldsNonce
                    },
                    success: function(response) {
                        if (response.success && response.data.fields) {
                            var field = response.data.fields.find(function(f) {
                                return f.id == id;
                            });
                            
                            if (field) {
                                $('#field-id').val(field.id);
                                $('#field-key').val(field.field_key);
                                $('#field-type').val(field.field_type);
                                $('#field-label').val(field.field_label);
                                $('#field-placeholder').val(field.field_placeholder || '');
                                $('#field-default-value').val(field.field_default_value || '');
                                $('#field-options').val(field.field_options || '');
                                $('#field-position').val(field.field_position);
                                $('#field-priority').val(field.field_priority);
                                $('#field-description').val(field.field_description || '');
                                $('#field-css-class').val(field.field_css_class || '');
                                $('#field-wrapper-class').val(field.field_wrapper_class || '');
                                
                                // Валидация
                                if (field.field_validation) {
                                    var validations = field.field_validation.split(',');
                                    $('#field-validation').val(validations);
                                } else {
                                    $('#field-validation').val([]);
                                }
                                
                                // Checkboxes
                                $('#field-required').prop('checked', field.field_required == 1);
                                $('#field-enabled').prop('checked', field.field_enabled == 1);
                                $('#field-show-in-email').prop('checked', field.field_show_in_email == 1);
                                $('#field-show-in-order').prop('checked', field.field_show_in_order == 1);
                                
                                // Показване на опциите ако е необходимо
                                if (['select', 'radio', 'checkbox'].indexOf(field.field_type) !== -1) {
                                    $('#field-options-container').show();
                                } else {
                                    $('#field-options-container').hide();
                                }
                                
                                $('#flexmior-field-modal').css('display', 'flex');
                            }
                        }
                    }
                });
            });
            
            // Превключване на поле
            $(document).on('click', '.toggle-field', function() {
                var id = $(this).data('id');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_toggle_checkout_field',
                        nonce: fieldsNonce,
                        id: id
                    },
                    success: function(response) {
                        if (response.success) {
                            loadFields();
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error toggling field.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error toggling field.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Изтриване на поле
            $(document).on('click', '.delete-field', function() {
                if (!confirm('<?php echo esc_js( __( 'Are you sure you want to delete this field?', 'flexible-minimum-order' ) ); ?>')) {
                    return;
                }
                
                var id = $(this).data('id');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_delete_checkout_field',
                        nonce: fieldsNonce,
                        id: id
                    },
                    success: function(response) {
                        if (response.success) {
                            loadFields();
                            alert(response.data.message || '<?php echo esc_js( __( 'Field deleted successfully.', 'flexible-minimum-order' ) ); ?>');
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error deleting field.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error deleting field.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Редактиране на default поле
            $(document).off('click', '.edit-default-field').on('click', '.edit-default-field', function(e) {
                e.preventDefault();
                var fieldKey = $(this).data('field-key');
                var fieldLabel = $(this).data('field-label') || '';
                var fieldPlaceholder = $(this).data('field-placeholder') || '';
                var fieldDescription = $(this).data('field-description') || '';
                
                $('#default-field-modal-title').text('<?php echo esc_js( __( 'Edit Field', 'flexible-minimum-order' ) ); ?>');
                $('#default-field-key').val(fieldKey);
                $('#default-field-label').val(fieldLabel);
                $('#default-field-placeholder').val(fieldPlaceholder);
                $('#default-field-description').val(fieldDescription);
                $('#flexmior-default-field-modal').css('display', 'flex');
            });
            
            // Затваряне на модала за default поле
            $(document).on('click', '#flexmior-close-default-field-modal, #flexmior-default-field-modal', function(e) {
                if (e.target === this) {
                    $('#flexmior-default-field-modal').css('display', 'none');
                }
            });
            
            // Запазване на default поле
            $(document).on('submit', '#flexmior-default-field-form', function(e) {
                e.preventDefault();
                
                var fieldKey = $('#default-field-key').val();
                var fieldLabel = $('#default-field-label').val();
                var fieldPlaceholder = $('#default-field-placeholder').val();
                var fieldDescription = $('#default-field-description').val();
                
                if (!fieldKey || !fieldLabel) {
                    alert('<?php echo esc_js( __( 'Field key and label are required.', 'flexible-minimum-order' ) ); ?>');
                    return;
                }
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_update_default_field',
                        nonce: fieldsNonce,
                        field_key: fieldKey,
                        field_label: fieldLabel,
                        field_placeholder: fieldPlaceholder,
                        field_description: fieldDescription
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#flexmior-default-field-modal').css('display', 'none');
                            loadFields();
                            alert(response.data.message || '<?php echo esc_js( __( 'Field updated successfully.', 'flexible-minimum-order' ) ); ?>');
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error updating field.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error updating field.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Зареждане на полета при зареждане на страницата
            loadFields();
        });
        </script>
        
        <!-- Modal за редактиране на default поле -->
        <div id="flexmior-default-field-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center; overflow-y: auto; padding: 20px;">
            <div style="background: #fff; padding: 30px; border-radius: 8px; max-width: 600px; width: 100%; max-height: 90vh; margin: 0 auto; box-shadow: 0 4px 20px rgba(0,0,0,0.15); position: relative; overflow-y: auto;">
                <button type="button" id="flexmior-close-default-field-modal" style="position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 28px; color: #666; cursor: pointer; padding: 0; width: 30px; height: 30px; line-height: 28px; text-align: center; border-radius: 50%; transition: all 0.2s;">&times;</button>
                <h2 id="default-field-modal-title" style="margin: 0 0 25px 0; font-size: 22px; color: #333; font-weight: 600;"><?php esc_html_e( 'Edit Field', 'flexible-minimum-order' ); ?></h2>
                
                <form id="flexmior-default-field-form" style="margin: 0;">
                    <input type="hidden" id="default-field-key" name="field_key" value="">
                    
                    <div style="margin-bottom: 20px;">
                        <label for="default-field-label" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                            <?php esc_html_e( 'Field Label', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
                        </label>
                        <input type="text" id="default-field-label" name="field_label" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label for="default-field-placeholder" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                            <?php esc_html_e( 'Placeholder Text', 'flexible-minimum-order' ); ?>
                        </label>
                        <input type="text" id="default-field-placeholder" name="field_placeholder" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label for="default-field-description" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                            <?php esc_html_e( 'Help Text / Description', 'flexible-minimum-order' ); ?>
                        </label>
                        <textarea id="default-field-description" name="field_description" rows="3" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
                    </div>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 25px;">
                        <button type="button" id="flexmior-close-default-field-modal" class="button" style="padding: 10px 20px;"><?php esc_html_e( 'Cancel', 'flexible-minimum-order' ); ?></button>
                        <button type="submit" class="button button-primary" style="padding: 10px 20px;"><?php esc_html_e( 'Save Changes', 'flexible-minimum-order' ); ?></button>
                    </div>
                </form>
            </div>
        </div>
        
        <?php
    }

    /**
     * HTML за страницата Price Variation Settings
     */
    public function price_variation_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Обработваме запазването на настройките
        if ( isset( $_POST['flexmior_save_price_variation'] ) ) {
            if ( isset( $_POST['flexmior_price_variation_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_price_variation_nonce'] ) ), 'flexmior_save_price_variation' ) ) {
                $template = isset( $_POST['flexmior_price_variation_template'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_price_variation_template'] ) ) : 'table';
                $show_stock = isset( $_POST['flexmior_price_variation_show_stock'] ) && $_POST['flexmior_price_variation_show_stock'] === '1' ? 1 : 0;
                $show_sale_badge = isset( $_POST['flexmior_price_variation_show_sale_badge'] ) && $_POST['flexmior_price_variation_show_sale_badge'] === '1' ? 1 : 0;
                $show_sku = isset( $_POST['flexmior_price_variation_show_sku'] ) && $_POST['flexmior_price_variation_show_sku'] === '1' ? 1 : 0;
                $highlight_selected = isset( $_POST['flexmior_price_variation_highlight_selected'] ) && $_POST['flexmior_price_variation_highlight_selected'] === '1' ? 1 : 0;
                $position = isset( $_POST['flexmior_price_variation_position'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_price_variation_position'] ) ) : 'after';
                $hide_out_of_stock = isset( $_POST['flexmior_price_variation_hide_out_of_stock'] ) && $_POST['flexmior_price_variation_hide_out_of_stock'] === '1' ? 1 : 0;
                $hide_original_variations = isset( $_POST['flexmior_price_variation_hide_original_variations'] ) && $_POST['flexmior_price_variation_hide_original_variations'] === '1' ? 1 : 0;
                
                // Color settings - Table
                $table_border_color = isset( $_POST['flexmior_price_variation_table_border_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_table_border_color'] ) ) : '#d1d5db';
                $table_header_bg = isset( $_POST['flexmior_price_variation_table_header_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_table_header_bg'] ) ) : '#f9fafb';
                $table_header_text = isset( $_POST['flexmior_price_variation_table_header_text'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_table_header_text'] ) ) : '#1d2327';
                $table_row_border = isset( $_POST['flexmior_price_variation_table_row_border'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_table_row_border'] ) ) : '#e5e7eb';
                $table_hover_bg = isset( $_POST['flexmior_price_variation_table_hover_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_table_hover_bg'] ) ) : '#f0f9f4';
                $table_selected_bg = isset( $_POST['flexmior_price_variation_table_selected_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_table_selected_bg'] ) ) : '#e3f2fd';
                
                // Color settings - Badges and Elements
                $stock_badge_bg = isset( $_POST['flexmior_price_variation_stock_badge_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_stock_badge_bg'] ) ) : '#d4edda';
                $stock_badge_text = isset( $_POST['flexmior_price_variation_stock_badge_text'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_stock_badge_text'] ) ) : '#155724';
                $out_of_stock_badge_bg = isset( $_POST['flexmior_price_variation_out_of_stock_badge_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_out_of_stock_badge_bg'] ) ) : '#f8d7da';
                $out_of_stock_badge_text = isset( $_POST['flexmior_price_variation_out_of_stock_badge_text'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_out_of_stock_badge_text'] ) ) : '#721c24';
                $sale_badge_bg = isset( $_POST['flexmior_price_variation_sale_badge_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_sale_badge_bg'] ) ) : '#dc2626';
                $sale_badge_text = isset( $_POST['flexmior_price_variation_sale_badge_text'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_sale_badge_text'] ) ) : '#ffffff';
                $price_color = isset( $_POST['flexmior_price_variation_price_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_price_color'] ) ) : '#2271b1';
                $sale_price_color = isset( $_POST['flexmior_price_variation_sale_price_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_sale_price_color'] ) ) : '#dc2626';
                $regular_price_color = isset( $_POST['flexmior_price_variation_regular_price_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_regular_price_color'] ) ) : '#8c8f94';
                $wrapper_bg = isset( $_POST['flexmior_price_variation_wrapper_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_wrapper_bg'] ) ) : '#ffffff';
                $wrapper_border = isset( $_POST['flexmior_price_variation_wrapper_border'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_wrapper_border'] ) ) : '#e5e7eb';
                $text_color = isset( $_POST['flexmior_price_variation_text_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_text_color'] ) ) : '#374151';
                
                // Size settings
                $table_font_size = isset( $_POST['flexmior_price_variation_table_font_size'] ) ? absint( $_POST['flexmior_price_variation_table_font_size'] ) : 14;
                $table_padding = isset( $_POST['flexmior_price_variation_table_padding'] ) ? absint( $_POST['flexmior_price_variation_table_padding'] ) : 12;
                $table_header_font_size = isset( $_POST['flexmior_price_variation_table_header_font_size'] ) ? absint( $_POST['flexmior_price_variation_table_header_font_size'] ) : 13;
                
                // Checkbox template settings
                $checkbox_size = isset( $_POST['flexmior_price_variation_checkbox_size'] ) ? absint( $_POST['flexmior_price_variation_checkbox_size'] ) : 24;
                $checkbox_bg = isset( $_POST['flexmior_price_variation_checkbox_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_checkbox_bg'] ) ) : '#ffffff';
                $checkbox_border = isset( $_POST['flexmior_price_variation_checkbox_border'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_checkbox_border'] ) ) : '#2271b1';
                $checkbox_selected_bg = isset( $_POST['flexmior_price_variation_checkbox_selected_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_checkbox_selected_bg'] ) ) : '#2271b1';
                $checkbox_selected_check = isset( $_POST['flexmior_price_variation_checkbox_selected_check'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_checkbox_selected_check'] ) ) : '#ffffff';
                
                update_option( 'flexmior_price_variation_template', $template );
                update_option( 'flexmior_price_variation_show_stock', $show_stock );
                update_option( 'flexmior_price_variation_show_sale_badge', $show_sale_badge );
                update_option( 'flexmior_price_variation_show_sku', $show_sku );
                update_option( 'flexmior_price_variation_highlight_selected', $highlight_selected );
                update_option( 'flexmior_price_variation_position', $position );
                update_option( 'flexmior_price_variation_hide_out_of_stock', $hide_out_of_stock );
                update_option( 'flexmior_price_variation_hide_original_variations', $hide_original_variations );
                
                // Color options
                update_option( 'flexmior_price_variation_table_border_color', $table_border_color );
                update_option( 'flexmior_price_variation_table_header_bg', $table_header_bg );
                update_option( 'flexmior_price_variation_table_header_text', $table_header_text );
                update_option( 'flexmior_price_variation_table_row_border', $table_row_border );
                update_option( 'flexmior_price_variation_table_hover_bg', $table_hover_bg );
                update_option( 'flexmior_price_variation_table_selected_bg', $table_selected_bg );
                
                // Size options
                update_option( 'flexmior_price_variation_table_font_size', $table_font_size );
                update_option( 'flexmior_price_variation_table_padding', $table_padding );
                update_option( 'flexmior_price_variation_table_header_font_size', $table_header_font_size );
                
                // Checkbox template options
                update_option( 'flexmior_price_variation_checkbox_size', $checkbox_size );
                update_option( 'flexmior_price_variation_checkbox_bg', $checkbox_bg );
                update_option( 'flexmior_price_variation_checkbox_border', $checkbox_border );
                update_option( 'flexmior_price_variation_checkbox_selected_bg', $checkbox_selected_bg );
                update_option( 'flexmior_price_variation_checkbox_selected_check', $checkbox_selected_check );
                
                // Badge and Element Colors
                update_option( 'flexmior_price_variation_stock_badge_bg', $stock_badge_bg );
                update_option( 'flexmior_price_variation_stock_badge_text', $stock_badge_text );
                update_option( 'flexmior_price_variation_out_of_stock_badge_bg', $out_of_stock_badge_bg );
                update_option( 'flexmior_price_variation_out_of_stock_badge_text', $out_of_stock_badge_text );
                update_option( 'flexmior_price_variation_sale_badge_bg', $sale_badge_bg );
                update_option( 'flexmior_price_variation_sale_badge_text', $sale_badge_text );
                update_option( 'flexmior_price_variation_price_color', $price_color );
                update_option( 'flexmior_price_variation_sale_price_color', $sale_price_color );
                update_option( 'flexmior_price_variation_regular_price_color', $regular_price_color );
                update_option( 'flexmior_price_variation_wrapper_bg', $wrapper_bg );
                update_option( 'flexmior_price_variation_wrapper_border', $wrapper_border );
                update_option( 'flexmior_price_variation_text_color', $text_color );
                
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
            }
        }

        // Вземаме текущите настройки
        $template = get_option( 'flexmior_price_variation_template', 'table' );
        $show_stock = get_option( 'flexmior_price_variation_show_stock', 1 );
        $show_sale_badge = get_option( 'flexmior_price_variation_show_sale_badge', 1 );
        $show_sku = get_option( 'flexmior_price_variation_show_sku', 0 );
        $highlight_selected = get_option( 'flexmior_price_variation_highlight_selected', 1 );
        $position = get_option( 'flexmior_price_variation_position', 'after' );
        $hide_out_of_stock = get_option( 'flexmior_price_variation_hide_out_of_stock', 0 );
        $hide_original_variations = get_option( 'flexmior_price_variation_hide_original_variations', 0 );
        
        // Color settings
        $table_border_color = get_option( 'flexmior_price_variation_table_border_color', '#d1d5db' );
        $table_header_bg = get_option( 'flexmior_price_variation_table_header_bg', '#f9fafb' );
        $table_header_text = get_option( 'flexmior_price_variation_table_header_text', '#1d2327' );
        $table_row_border = get_option( 'flexmior_price_variation_table_row_border', '#e5e7eb' );
        $table_hover_bg = get_option( 'flexmior_price_variation_table_hover_bg', '#f0f9f4' );
        $table_selected_bg = get_option( 'flexmior_price_variation_table_selected_bg', '#e3f2fd' );
        
        // Size settings
        $table_font_size = get_option( 'flexmior_price_variation_table_font_size', 14 );
        $table_padding = get_option( 'flexmior_price_variation_table_padding', 12 );
        $table_header_font_size = get_option( 'flexmior_price_variation_table_header_font_size', 13 );
        
        // Checkbox template settings
        $checkbox_size = get_option( 'flexmior_price_variation_checkbox_size', 24 );
        $checkbox_bg = get_option( 'flexmior_price_variation_checkbox_bg', '#ffffff' );
        $checkbox_border = get_option( 'flexmior_price_variation_checkbox_border', '#2271b1' );
        $checkbox_selected_bg = get_option( 'flexmior_price_variation_checkbox_selected_bg', '#2271b1' );
        $checkbox_selected_check = get_option( 'flexmior_price_variation_checkbox_selected_check', '#ffffff' );
        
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
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'Price Variation Settings', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Configure how price variations are displayed for variable products.', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <form method="post" action="">
                <?php wp_nonce_field( 'flexmior_save_price_variation', 'flexmior_price_variation_nonce' ); ?>
                
                <div class="fmo-settings-container">
                    <!-- Template Selection -->
                    <div class="fmo-card" style="margin-bottom: 30px;">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Display Template', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-card-description" style="color: #646970; margin-bottom: 20px;">
                            <?php esc_html_e( 'Choose how price variations are displayed on product pages.', 'flexible-minimum-order' ); ?>
                        </p>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 20px;">
                            <label style="display: flex; align-items: center; padding: 15px; border: 2px solid <?php echo $template === 'table' ? '#2271b1' : '#e5e7eb'; ?>; border-radius: 8px; cursor: pointer; transition: all 0.2s; background: <?php echo $template === 'table' ? '#e3f2fd' : '#fff'; ?>;">
                                <input type="radio" name="flexmior_price_variation_template" value="table" <?php checked( $template, 'table' ); ?> style="margin-right: 10px;">
                                <div>
                                    <strong><?php esc_html_e( 'Table - Classic', 'flexible-minimum-order' ); ?></strong>
                                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #646970;"><?php esc_html_e( 'Traditional table layout', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; padding: 15px; border: 2px solid <?php echo $template === 'cards' ? '#2271b1' : '#e5e7eb'; ?>; border-radius: 8px; cursor: pointer; transition: all 0.2s; background: <?php echo $template === 'cards' ? '#e3f2fd' : '#fff'; ?>;">
                                <input type="radio" name="flexmior_price_variation_template" value="cards" <?php checked( $template, 'cards' ); ?> style="margin-right: 10px;">
                                <div>
                                    <strong><?php esc_html_e( 'Cards - Modern', 'flexible-minimum-order' ); ?></strong>
                                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #646970;"><?php esc_html_e( 'Modern card-based layout', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; padding: 15px; border: 2px solid <?php echo $template === 'compact' ? '#2271b1' : '#e5e7eb'; ?>; border-radius: 8px; cursor: pointer; transition: all 0.2s; background: <?php echo $template === 'compact' ? '#e3f2fd' : '#fff'; ?>;">
                                <input type="radio" name="flexmior_price_variation_template" value="compact" <?php checked( $template, 'compact' ); ?> style="margin-right: 10px;">
                                <div>
                                    <strong><?php esc_html_e( 'Compact - Minimal', 'flexible-minimum-order' ); ?></strong>
                                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #646970;"><?php esc_html_e( 'Minimalist list layout', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; padding: 15px; border: 2px solid <?php echo $template === 'grid' ? '#2271b1' : '#e5e7eb'; ?>; border-radius: 8px; cursor: pointer; transition: all 0.2s; background: <?php echo $template === 'grid' ? '#e3f2fd' : '#fff'; ?>;">
                                <input type="radio" name="flexmior_price_variation_template" value="grid" <?php checked( $template, 'grid' ); ?> style="margin-right: 10px;">
                                <div>
                                    <strong><?php esc_html_e( 'Grid - Business', 'flexible-minimum-order' ); ?></strong>
                                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #646970;"><?php esc_html_e( 'Professional grid layout', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; padding: 15px; border: 2px solid <?php echo $template === 'checkbox' ? '#2271b1' : '#e5e7eb'; ?>; border-radius: 8px; cursor: pointer; transition: all 0.2s; background: <?php echo $template === 'checkbox' ? '#e3f2fd' : '#fff'; ?>;">
                                <input type="radio" name="flexmior_price_variation_template" value="checkbox" <?php checked( $template, 'checkbox' ); ?> style="margin-right: 10px;">
                                <div>
                                    <strong><?php esc_html_e( 'Checkbox - Square', 'flexible-minimum-order' ); ?></strong>
                                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #646970;"><?php esc_html_e( 'Square checkbox selection layout', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Display Options -->
                    <div class="fmo-card" style="margin-bottom: 30px;">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Display Options', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-card-description" style="color: #646970; margin-bottom: 20px;">
                            <?php esc_html_e( 'Customize what information is shown in the price variation table.', 'flexible-minimum-order' ); ?>
                        </p>
                        
                        <div style="display: grid; gap: 15px; margin-top: 20px;">
                            <label style="display: flex; align-items: center; padding: 15px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff;">
                                <input type="checkbox" name="flexmior_price_variation_show_stock" value="1" <?php checked( $show_stock, 1 ); ?> style="margin-right: 12px; width: 18px; height: 18px;">
                                <div>
                                    <strong><?php esc_html_e( 'Show Stock Status', 'flexible-minimum-order' ); ?></strong>
                                    <p style="margin: 5px 0 0 0; font-size: 13px; color: #646970;"><?php esc_html_e( 'Display stock availability for each variation (In Stock / Out of Stock)', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; padding: 15px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff;">
                                <input type="checkbox" name="flexmior_price_variation_show_sale_badge" value="1" <?php checked( $show_sale_badge, 1 ); ?> style="margin-right: 12px; width: 18px; height: 18px;">
                                <div>
                                    <strong><?php esc_html_e( 'Show Sale Badge', 'flexible-minimum-order' ); ?></strong>
                                    <p style="margin: 5px 0 0 0; font-size: 13px; color: #646970;"><?php esc_html_e( 'Highlight variations that are on sale with a special badge', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; padding: 15px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff;">
                                <input type="checkbox" name="flexmior_price_variation_show_sku" value="1" <?php checked( $show_sku, 1 ); ?> style="margin-right: 12px; width: 18px; height: 18px;">
                                <div>
                                    <strong><?php esc_html_e( 'Show SKU', 'flexible-minimum-order' ); ?></strong>
                                    <p style="margin: 5px 0 0 0; font-size: 13px; color: #646970;"><?php esc_html_e( 'Display product SKU for each variation', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; padding: 15px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff;">
                                <input type="checkbox" name="flexmior_price_variation_highlight_selected" value="1" <?php checked( $highlight_selected, 1 ); ?> style="margin-right: 12px; width: 18px; height: 18px;">
                                <div>
                                    <strong><?php esc_html_e( 'Highlight Selected Variation', 'flexible-minimum-order' ); ?></strong>
                                    <p style="margin: 5px 0 0 0; font-size: 13px; color: #646970;"><?php esc_html_e( 'Visually highlight the variation when customer clicks on it', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; padding: 15px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff;">
                                <input type="checkbox" name="flexmior_price_variation_hide_out_of_stock" value="1" <?php checked( $hide_out_of_stock, 1 ); ?> style="margin-right: 12px; width: 18px; height: 18px;">
                                <div>
                                    <strong><?php esc_html_e( 'Hide Out of Stock Variations', 'flexible-minimum-order' ); ?></strong>
                                    <p style="margin: 5px 0 0 0; font-size: 13px; color: #646970;"><?php esc_html_e( 'Hide variations that are out of stock from the display', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; padding: 15px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff;">
                                <input type="checkbox" name="flexmior_price_variation_hide_original_variations" value="1" <?php checked( $hide_original_variations, 1 ); ?> style="margin-right: 12px; width: 18px; height: 18px;">
                                <div>
                                    <strong><?php esc_html_e( 'Hide Original WooCommerce Variations Form', 'flexible-minimum-order' ); ?></strong>
                                    <p style="margin: 5px 0 0 0; font-size: 13px; color: #646970;"><?php esc_html_e( 'Replace the default WooCommerce variation dropdowns with our custom table/cards view. The original form will be hidden and replaced with our custom variation selector.', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Position Settings -->
                    <div class="fmo-card" style="margin-bottom: 30px;">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Position', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-card-description" style="color: #646970; margin-bottom: 20px;">
                            <?php esc_html_e( 'Choose where the price variation table appears on the product page.', 'flexible-minimum-order' ); ?>
                        </p>
                        
                        <div style="margin-top: 20px;">
                            <label style="display: block; margin-bottom: 10px; font-weight: 500;">
                                <input type="radio" name="flexmior_price_variation_position" value="before" <?php checked( $position, 'before' ); ?> style="margin-right: 8px;">
                                <?php esc_html_e( 'Before Variations Form', 'flexible-minimum-order' ); ?>
                            </label>
                            <label style="display: block; margin-bottom: 10px; font-weight: 500;">
                                <input type="radio" name="flexmior_price_variation_position" value="after" <?php checked( $position, 'after' ); ?> style="margin-right: 8px;">
                                <?php esc_html_e( 'After Variations Form (Default)', 'flexible-minimum-order' ); ?>
                            </label>
                        </div>
                    </div>

                    <!-- Color Customization -->
                    <div class="fmo-card" style="margin-bottom: 30px;">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Color Customization', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-card-description" style="color: #646970; margin-bottom: 20px;">
                            <?php esc_html_e( 'Customize the colors of the price variation table.', 'flexible-minimum-order' ); ?>
                        </p>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 20px;">
                            <div>
                                <label for="flexmior_price_variation_table_border_color" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Table Border Color', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_table_border_color" id="flexmior_price_variation_table_border_color" value="<?php echo esc_attr( $table_border_color ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_table_header_bg" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Header Background Color', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_table_header_bg" id="flexmior_price_variation_table_header_bg" value="<?php echo esc_attr( $table_header_bg ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_table_header_text" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Header Text Color', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_table_header_text" id="flexmior_price_variation_table_header_text" value="<?php echo esc_attr( $table_header_text ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_table_row_border" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Row Border Color', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_table_row_border" id="flexmior_price_variation_table_row_border" value="<?php echo esc_attr( $table_row_border ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_table_hover_bg" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Hover Background Color', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_table_hover_bg" id="flexmior_price_variation_table_hover_bg" value="<?php echo esc_attr( $table_hover_bg ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_table_selected_bg" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Selected Row Background', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_table_selected_bg" id="flexmior_price_variation_table_selected_bg" value="<?php echo esc_attr( $table_selected_bg ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                        </div>
                    </div>

                    <!-- Color Customization - Badges and Elements -->
                    <div class="fmo-card" style="margin-bottom: 30px;">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Badges and Elements Colors', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-card-description" style="color: #646970; margin-bottom: 20px;">
                            <?php esc_html_e( 'Customize the colors of badges, prices, and other elements.', 'flexible-minimum-order' ); ?>
                        </p>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 20px;">
                            <div>
                                <label for="flexmior_price_variation_stock_badge_bg" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'In Stock Badge Background', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_stock_badge_bg" id="flexmior_price_variation_stock_badge_bg" value="<?php echo esc_attr( $stock_badge_bg ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_stock_badge_text" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'In Stock Badge Text', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_stock_badge_text" id="flexmior_price_variation_stock_badge_text" value="<?php echo esc_attr( $stock_badge_text ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_out_of_stock_badge_bg" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Out of Stock Badge Background', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_out_of_stock_badge_bg" id="flexmior_price_variation_out_of_stock_badge_bg" value="<?php echo esc_attr( $out_of_stock_badge_bg ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_out_of_stock_badge_text" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Out of Stock Badge Text', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_out_of_stock_badge_text" id="flexmior_price_variation_out_of_stock_badge_text" value="<?php echo esc_attr( $out_of_stock_badge_text ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_sale_badge_bg" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Sale Badge Background', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_sale_badge_bg" id="flexmior_price_variation_sale_badge_bg" value="<?php echo esc_attr( $sale_badge_bg ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_sale_badge_text" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Sale Badge Text', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_sale_badge_text" id="flexmior_price_variation_sale_badge_text" value="<?php echo esc_attr( $sale_badge_text ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_price_color" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Price Color', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_price_color" id="flexmior_price_variation_price_color" value="<?php echo esc_attr( $price_color ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_sale_price_color" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Sale Price Color', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_sale_price_color" id="flexmior_price_variation_sale_price_color" value="<?php echo esc_attr( $sale_price_color ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_regular_price_color" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Regular Price Color (Strikethrough)', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_regular_price_color" id="flexmior_price_variation_regular_price_color" value="<?php echo esc_attr( $regular_price_color ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_wrapper_bg" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Wrapper Background', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_wrapper_bg" id="flexmior_price_variation_wrapper_bg" value="<?php echo esc_attr( $wrapper_bg ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_wrapper_border" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Wrapper Border Color', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_wrapper_border" id="flexmior_price_variation_wrapper_border" value="<?php echo esc_attr( $wrapper_border ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_text_color" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Text Color', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="color" name="flexmior_price_variation_text_color" id="flexmior_price_variation_text_color" value="<?php echo esc_attr( $text_color ); ?>" style="width: 100%; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                            </div>
                        </div>
                    </div>

                    <!-- Size Customization -->
                    <div class="fmo-card" style="margin-bottom: 30px;">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Size Customization', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-card-description" style="color: #646970; margin-bottom: 20px;">
                            <?php esc_html_e( 'Customize the size and spacing of the price variation table.', 'flexible-minimum-order' ); ?>
                        </p>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 20px;">
                            <div>
                                <label for="flexmior_price_variation_table_font_size" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Table Font Size (px)', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="number" name="flexmior_price_variation_table_font_size" id="flexmior_price_variation_table_font_size" value="<?php echo esc_attr( $table_font_size ); ?>" min="10" max="20" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_table_header_font_size" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Header Font Size (px)', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="number" name="flexmior_price_variation_table_header_font_size" id="flexmior_price_variation_table_header_font_size" value="<?php echo esc_attr( $table_header_font_size ); ?>" min="10" max="18" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;">
                            </div>
                            
                            <div>
                                <label for="flexmior_price_variation_table_padding" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Cell Padding (px)', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="number" name="flexmior_price_variation_table_padding" id="flexmior_price_variation_table_padding" value="<?php echo esc_attr( $table_padding ); ?>" min="8" max="20" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;">
                            </div>
                        </div>
                    </div>

                    <!-- Save Button -->
                    <div style="margin-top: 30px;">
                        <button type="submit" name="flexmior_save_price_variation" class="fmo-btn fmo-btn-primary" style="padding: 12px 30px; font-size: 16px;">
                            <?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
        <?php
    }
    
    /**
     * Size Chart Settings Page
     */
    public function size_chart_page_html() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        // Enqueue WordPress Media Library
        wp_enqueue_media();
        
        // Обработваме запазването
        if ( isset( $_POST['flexmior_save_size_chart'] ) ) {
            if ( isset( $_POST['flexmior_size_chart_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_size_chart_nonce'] ) ), 'flexmior_save_size_chart' ) ) {
                $chart_title = isset( $_POST['flexmior_size_chart_title'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_size_chart_title'] ) ) : '';
                $chart_content = isset( $_POST['flexmior_size_chart_content'] ) ? wp_kses_post( wp_unslash( $_POST['flexmior_size_chart_content'] ) ) : '';
                $chart_image = isset( $_POST['flexmior_size_chart_image'] ) ? absint( $_POST['flexmior_size_chart_image'] ) : 0;
                $display_type = isset( $_POST['flexmior_size_chart_display_type'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_size_chart_display_type'] ) ) : 'tab';
                $chart_id = isset( $_POST['flexmior_size_chart_id'] ) ? absint( $_POST['flexmior_size_chart_id'] ) : 0;
                
                // Category IDs - array of category IDs
                $category_ids = array();
                if ( isset( $_POST['flexmior_size_chart_categories'] ) && is_array( $_POST['flexmior_size_chart_categories'] ) ) {
                    $category_ids = array_map( 'absint', wp_unslash( $_POST['flexmior_size_chart_categories'] ) );
                    $category_ids = array_filter( $category_ids );
                }
                $category_ids_json = ! empty( $category_ids ) ? wp_json_encode( $category_ids ) : null;
                
                // Product IDs - comma-separated or array
                $product_ids = array();
                if ( isset( $_POST['flexmior_size_chart_products'] ) ) {
                    if ( is_array( $_POST['flexmior_size_chart_products'] ) ) {
                        $product_ids = array_map( 'absint', wp_unslash( $_POST['flexmior_size_chart_products'] ) );
                    } else {
                        // Comma-separated string
                        $product_ids_str = sanitize_text_field( wp_unslash( $_POST['flexmior_size_chart_products'] ) );
                        if ( ! empty( $product_ids_str ) ) {
                            $product_ids = array_map( 'absint', explode( ',', $product_ids_str ) );
                        }
                    }
                    $product_ids = array_filter( $product_ids );
                }
                $product_ids_json = ! empty( $product_ids ) ? wp_json_encode( $product_ids ) : null;
                
                global $wpdb;
                $table_name = $wpdb->prefix . 'flexmior_size_charts';
                
                if ( $chart_id > 0 ) {
                    // Обновяване
                    $wpdb->update(
                        $table_name,
                        array(
                            'title' => $chart_title,
                            'content' => $chart_content,
                            'image_id' => $chart_image,
                            'display_type' => $display_type,
                            'category_ids' => $category_ids_json,
                            'product_ids' => $product_ids_json,
                            'updated_at' => current_time( 'mysql' )
                        ),
                        array( 'id' => $chart_id ),
                        array( '%s', '%s', '%d', '%s', '%s', '%s', '%s' ),
                        array( '%d' )
                    );
                    $message = __( 'Size chart updated successfully!', 'flexible-minimum-order' );
                } else {
                    // Създаване
                    $wpdb->insert(
                        $table_name,
                        array(
                            'title' => $chart_title,
                            'content' => $chart_content,
                            'image_id' => $chart_image,
                            'display_type' => $display_type,
                            'category_ids' => $category_ids_json,
                            'product_ids' => $product_ids_json,
                            'created_at' => current_time( 'mysql' ),
                            'updated_at' => current_time( 'mysql' )
                        ),
                        array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
                    );
                    $message = __( 'Size chart created successfully!', 'flexible-minimum-order' );
                }
                
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
            }
        }
        
        // Обработваме изтриването
        if ( isset( $_GET['delete_chart'] ) && isset( $_GET['_wpnonce'] ) ) {
            if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'delete_size_chart_' . absint( $_GET['delete_chart'] ) ) ) {
                global $wpdb;
                $table_name = $wpdb->prefix . 'flexmior_size_charts';
                $wpdb->delete( $table_name, array( 'id' => absint( $_GET['delete_chart'] ) ), array( '%d' ) );
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Size chart deleted successfully!', 'flexible-minimum-order' ) . '</p></div>';
            }
        }
        
        // Вземаме всички size charts
        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_size_charts';
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled (plugin prefix + static suffix), no user input.
        $charts = $wpdb->get_results( "SELECT * FROM {$table_name} ORDER BY created_at DESC" );
        
        // Вземаме текущия chart за редактиране
        $current_chart = null;
        $chart_id = isset( $_GET['edit_chart'] ) ? absint( $_GET['edit_chart'] ) : 0;
        if ( $chart_id > 0 ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled (plugin prefix + static suffix), no user input.
            $current_chart = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_name} WHERE id = %d", $chart_id ) );
        }
        
        $chart_title = $current_chart ? $current_chart->title : '';
        $chart_content = $current_chart ? $current_chart->content : '';
        $chart_image = $current_chart ? $current_chart->image_id : 0;
        $display_type = $current_chart ? $current_chart->display_type : 'tab';
        
        // Parse category and product IDs
        $chart_category_ids = array();
        if ( $current_chart && ! empty( $current_chart->category_ids ) ) {
            $decoded = json_decode( $current_chart->category_ids, true );
            if ( is_array( $decoded ) ) {
                $chart_category_ids = $decoded;
            }
        }
        
        $chart_product_ids = array();
        if ( $current_chart && ! empty( $current_chart->product_ids ) ) {
            $decoded = json_decode( $current_chart->product_ids, true );
            if ( is_array( $decoded ) ) {
                $chart_product_ids = $decoded;
            }
        }
        
        // Get all product categories for the select
        $all_categories = get_terms( array(
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
        ) );
        
        // Get all products for the select (limited to 100 for performance)
        $all_products = array();
        if ( class_exists( 'WooCommerce' ) ) {
            $products = wc_get_products( array(
                'limit' => 100,
                'status' => 'publish',
                'orderby' => 'title',
                'order' => 'ASC',
            ) );
            foreach ( $products as $product ) {
                $all_products[] = array(
                    'id' => $product->get_id(),
                    'name' => $product->get_name(),
                );
            }
        }
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'Size Chart Manager', 'flexible-minimum-order' ); ?> <span class="fmo-status-badge beta"><?php esc_html_e( 'Beta', 'flexible-minimum-order' ); ?></span></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Create and manage size guide tables for your products.', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <div class="fmo-settings-container" style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                <!-- Create/Edit Form -->
                <div class="fmo-card">
                    <h2 class="fmo-card-title"><?php echo $current_chart ? esc_html__( 'Edit Size Chart', 'flexible-minimum-order' ) : esc_html__( 'Create New Size Chart', 'flexible-minimum-order' ); ?></h2>
                    
                    <form method="post" action="" id="flexmior-size-chart-form">
                        <?php wp_nonce_field( 'flexmior_save_size_chart', 'flexmior_size_chart_nonce' ); ?>
                        <?php if ( $chart_id > 0 ) : ?>
                            <input type="hidden" name="flexmior_size_chart_id" value="<?php echo esc_attr( $chart_id ); ?>">
                        <?php endif; ?>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="flexmior_size_chart_title" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                <?php esc_html_e( 'Chart Title', 'flexible-minimum-order' ); ?>
                            </label>
                            <input type="text" name="flexmior_size_chart_title" id="flexmior_size_chart_title" value="<?php echo esc_attr( $chart_title ); ?>" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;" required>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 500;">
                                <?php esc_html_e( 'Size Chart Table', 'flexible-minimum-order' ); ?>
                            </label>
                            <p style="font-size: 13px; color: #646970; margin-bottom: 15px;">
                                <?php esc_html_e( 'Build your size chart table easily. Add rows and columns, then fill in the data.', 'flexible-minimum-order' ); ?>
                            </p>
                            
                            <!-- Table Builder -->
                            <div id="flexmior-size-chart-builder" style="border: 1px solid #ddd; border-radius: 6px; padding: 15px; background: #f9fafb;">
                                <div style="display: flex; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                                    <button type="button" id="flexmior-add-row" class="button" style="background: #2271b1; color: #fff; border: none;">
                                        <?php esc_html_e( '+ Add Row', 'flexible-minimum-order' ); ?>
                                    </button>
                                    <button type="button" id="flexmior-add-column" class="button" style="background: #2271b1; color: #fff; border: none;">
                                        <?php esc_html_e( '+ Add Column', 'flexible-minimum-order' ); ?>
                                    </button>
                                    <button type="button" id="flexmior-remove-row" class="button">
                                        <?php esc_html_e( 'Remove Row', 'flexible-minimum-order' ); ?>
                                    </button>
                                    <button type="button" id="flexmior-remove-column" class="button">
                                        <?php esc_html_e( 'Remove Column', 'flexible-minimum-order' ); ?>
                                    </button>
                                </div>
                                
                                <div id="flexmior-size-chart-table-container" style="overflow-x: auto; border: 1px solid #ddd; background: #fff; border-radius: 4px;">
                                    <table id="flexmior-size-chart-table" style="width: 100%; border-collapse: collapse; min-width: 500px;">
                                        <thead>
                                            <tr id="flexmior-header-row">
                                                <th style="padding: 12px; border: 1px solid #e5e7eb; background: #f9fafb; font-weight: 600; text-align: left; min-width: 120px;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( 'Size', 'flexible-minimum-order' ); ?>" style="width: 100%; border: none; background: transparent; padding: 4px;">
                                                </th>
                                                <th style="padding: 12px; border: 1px solid #e5e7eb; background: #f9fafb; font-weight: 600; text-align: left; min-width: 120px;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( 'EU', 'flexible-minimum-order' ); ?>" style="width: 100%; border: none; background: transparent; padding: 4px;">
                                                </th>
                                                <th style="padding: 12px; border: 1px solid #e5e7eb; background: #f9fafb; font-weight: 600; text-align: left; min-width: 120px;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( 'US', 'flexible-minimum-order' ); ?>" style="width: 100%; border: none; background: transparent; padding: 4px;">
                                                </th>
                                                <th style="padding: 12px; border: 1px solid #e5e7eb; background: #f9fafb; font-weight: 600; text-align: left; min-width: 120px;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( 'UK', 'flexible-minimum-order' ); ?>" style="width: 100%; border: none; background: transparent; padding: 4px;">
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody id="flexmior-table-body">
                                            <tr>
                                                <td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( '38', 'flexible-minimum-order' ); ?>" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                                                </td>
                                                <td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( '38', 'flexible-minimum-order' ); ?>" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                                                </td>
                                                <td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( '6', 'flexible-minimum-order' ); ?>" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                                                </td>
                                                <td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( '5', 'flexible-minimum-order' ); ?>" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( '39', 'flexible-minimum-order' ); ?>" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                                                </td>
                                                <td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( '39', 'flexible-minimum-order' ); ?>" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                                                </td>
                                                <td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( '7', 'flexible-minimum-order' ); ?>" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                                                </td>
                                                <td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( '6', 'flexible-minimum-order' ); ?>" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( '40', 'flexible-minimum-order' ); ?>" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                                                </td>
                                                <td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( '40', 'flexible-minimum-order' ); ?>" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                                                </td>
                                                <td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( '8', 'flexible-minimum-order' ); ?>" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                                                </td>
                                                <td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">
                                                    <input type="text" class="flexmior-cell-input" placeholder="<?php esc_attr_e( '7', 'flexible-minimum-order' ); ?>" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- Hidden field for HTML output -->
                                <input type="hidden" name="flexmior_size_chart_content" id="flexmior_size_chart_content" value="">
                                <?php if ( ! empty( $chart_content ) ) : ?>
                                <script type="text/template" id="flexmior-existing-chart-content"><?php echo wp_kses_post( $chart_content ); ?></script>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 20px; padding: 20px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px;">
                            <label style="display: block; margin-bottom: 12px; font-weight: 600; font-size: 16px; color: #111827;">
                                <?php esc_html_e( 'Display Settings', 'flexible-minimum-order' ); ?>
                            </label>
                            <p style="font-size: 13px; color: #6b7280; margin-bottom: 20px; line-height: 1.6;">
                                <?php esc_html_e( 'Choose which categories or products should display this size chart. Leave empty to show on all products.', 'flexible-minimum-order' ); ?>
                            </p>
                            
                            <div style="margin-bottom: 20px;">
                                <label for="flexmior_size_chart_categories" style="display: block; margin-bottom: 10px; font-weight: 600; font-size: 14px; color: #374151;">
                                    <?php esc_html_e( 'Product Categories', 'flexible-minimum-order' ); ?>
                                </label>
                                <div style="position: relative;">
                                    <select name="flexmior_size_chart_categories[]" id="flexmior_size_chart_categories" multiple class="flexmior-multiselect" size="8" style="width: 100%; padding: 8px 12px; border: 2px solid #d1d5db; border-radius: 6px; background: #ffffff; font-size: 14px; color: #111827;">
                                        <?php foreach ( $all_categories as $category ) : ?>
                                            <option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( in_array( $category->term_id, $chart_category_ids, true ) ); ?>>
                                                <?php echo esc_html( $category->name ); ?> (<?php echo esc_html( $category->count ); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <p style="font-size: 12px; color: #6b7280; margin-top: 8px; display: flex; align-items: center; gap: 6px;">
                                    <span style="display: inline-block; width: 16px; height: 16px; background: #2271b1; color: #fff; border-radius: 3px; text-align: center; line-height: 16px; font-size: 10px; font-weight: bold;">i</span>
                                    <?php esc_html_e( 'Hold Ctrl/Cmd to select multiple categories. Products in selected categories will show this size chart.', 'flexible-minimum-order' ); ?>
                                </p>
                            </div>
                            
                            <div style="margin-bottom: 0;">
                                <label for="flexmior_size_chart_products" style="display: block; margin-bottom: 10px; font-weight: 600; font-size: 14px; color: #374151;">
                                    <?php esc_html_e( 'Specific Products', 'flexible-minimum-order' ); ?>
                                </label>
                                <div style="position: relative;">
                                    <select name="flexmior_size_chart_products[]" id="flexmior_size_chart_products" multiple class="flexmior-multiselect" size="8" style="width: 100%; padding: 8px 12px; border: 2px solid #d1d5db; border-radius: 6px; background: #ffffff; font-size: 14px; color: #111827;">
                                        <?php foreach ( $all_products as $product ) : ?>
                                            <option value="<?php echo esc_attr( $product['id'] ); ?>" <?php selected( in_array( $product['id'], $chart_product_ids, true ) ); ?>>
                                                <?php echo esc_html( $product['name'] ); ?> (ID: <?php echo esc_html( $product['id'] ); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <p style="font-size: 12px; color: #6b7280; margin-top: 8px; display: flex; align-items: center; gap: 6px;">
                                    <span style="display: inline-block; width: 16px; height: 16px; background: #2271b1; color: #fff; border-radius: 3px; text-align: center; line-height: 16px; font-size: 10px; font-weight: bold;">i</span>
                                    <?php esc_html_e( 'Hold Ctrl/Cmd to select multiple products. Selected products will show this size chart (overrides category selection).', 'flexible-minimum-order' ); ?>
                                </p>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="flexmior_size_chart_image" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                <?php esc_html_e( 'Size Chart Image (Optional)', 'flexible-minimum-order' ); ?>
                            </label>
                            <p style="font-size: 13px; color: #646970; margin-bottom: 15px;">
                                <?php esc_html_e( 'Upload an image showing size measurements. This will be displayed above or alongside the size chart table.', 'flexible-minimum-order' ); ?>
                            </p>
                            
                            <div id="flexmior_size_chart_image_upload_area" style="border: 2px dashed #ddd; border-radius: 8px; padding: 30px; text-align: center; background: #fafafa; transition: all 0.3s;">
                                <input type="hidden" name="flexmior_size_chart_image" id="flexmior_size_chart_image" value="<?php echo esc_attr( $chart_image ); ?>">
                                
                                <div id="flexmior_size_chart_image_preview" style="margin-bottom: 15px;">
                                    <?php if ( $chart_image ) : ?>
                                        <div style="position: relative; display: inline-block;">
                                            <?php echo wp_get_attachment_image( $chart_image, 'medium', false, array( 'style' => 'max-width: 300px; height: auto; border-radius: 6px;' ) ); ?>
                                            <button type="button" class="button" id="flexmior_remove_size_chart_image" style="position: absolute; top: -10px; right: -10px; background: #dc3232; color: #fff; border: none; border-radius: 50%; width: 30px; height: 30px; cursor: pointer; font-size: 18px; line-height: 1;">×</button>
                                        </div>
                                    <?php else : ?>
                                        <div style="color: #646970;">
                                            <svg style="width: 64px; height: 64px; margin: 0 auto 15px; opacity: 0.5;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                            <p style="margin: 0; font-size: 14px; color: #646970;">
                                                <?php esc_html_e( 'Click the button below to upload size chart image', 'flexible-minimum-order' ); ?><br>
                                                <span style="font-size: 12px;"><?php esc_html_e( 'or drag and drop', 'flexible-minimum-order' ); ?></span>
                                            </p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <button type="button" class="button button-primary" id="flexmior_upload_size_chart_image" style="<?php echo $chart_image ? 'display:none;' : ''; ?>">
                                    <?php esc_html_e( 'Select Image', 'flexible-minimum-order' ); ?>
                                </button>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label for="flexmior_size_chart_display_type" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                <?php esc_html_e( 'Display Type', 'flexible-minimum-order' ); ?>
                            </label>
                            <select name="flexmior_size_chart_display_type" id="flexmior_size_chart_display_type" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;">
                                <option value="tab" <?php selected( $display_type, 'tab' ); ?>><?php esc_html_e( 'Product Tab', 'flexible-minimum-order' ); ?></option>
                                <option value="shortcode" <?php selected( $display_type, 'shortcode' ); ?>><?php esc_html_e( 'Shortcode', 'flexible-minimum-order' ); ?></option>
                                <option value="popup" <?php selected( $display_type, 'popup' ); ?>><?php esc_html_e( 'Popup', 'flexible-minimum-order' ); ?></option>
                            </select>
                            <p style="font-size: 13px; color: #646970; margin-top: 5px;">
                                <?php esc_html_e( 'Product Tab: Shows in product tabs | Shortcode: Use [flexmior_size_chart id="X"] | Popup: Shows as popup on product page', 'flexible-minimum-order' ); ?>
                            </p>
                        </div>
                        
                        <button type="submit" name="flexmior_save_size_chart" class="fmo-btn fmo-btn-primary" style="padding: 12px 30px; font-size: 16px;">
                            <?php echo $current_chart ? esc_html__( 'Update Chart', 'flexible-minimum-order' ) : esc_html__( 'Create Chart', 'flexible-minimum-order' ); ?>
                        </button>
                        <?php if ( $current_chart ) : ?>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=flexible-minimum-order-size-chart' ) ); ?>" class="button" style="margin-left: 10px;"><?php esc_html_e( 'Cancel', 'flexible-minimum-order' ); ?></a>
                        <?php endif; ?>
                    </form>
                </div>
                
                <!-- Charts List -->
                <div class="fmo-card">
                    <h2 class="fmo-card-title"><?php esc_html_e( 'Size Charts', 'flexible-minimum-order' ); ?></h2>
                    
                    <?php if ( empty( $charts ) ) : ?>
                        <p style="color: #646970;"><?php esc_html_e( 'No size charts created yet.', 'flexible-minimum-order' ); ?></p>
                    <?php else : ?>
                        <div style="display: flex; flex-direction: column; gap: 15px;">
                            <?php foreach ( $charts as $chart ) : ?>
                                <div style="padding: 15px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff;">
                                    <div style="display: flex; justify-content: space-between; align-items: start;">
                                        <div style="flex: 1;">
                                            <h3 style="margin: 0 0 5px 0; font-size: 16px;"><?php echo esc_html( $chart->title ); ?></h3>
                                            <p style="margin: 0; font-size: 13px; color: #646970;">
                                                <?php
                                                $display_types = array(
                                                    'tab' => __( 'Product Tab', 'flexible-minimum-order' ),
                                                    'shortcode' => __( 'Shortcode', 'flexible-minimum-order' ),
                                                    'popup' => __( 'Popup', 'flexible-minimum-order' )
                                                );
                                                echo esc_html( $display_types[ $chart->display_type ] ?? $chart->display_type );
                                                ?>
                                            </p>
                                            <?php if ( $chart->display_type === 'shortcode' ) : ?>
                                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #2271b1; font-family: monospace;">
                                                    [flexmior_size_chart id="<?php echo esc_attr( $chart->id ); ?>"]
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                        <div style="display: flex; gap: 5px;">
                                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=flexible-minimum-order-size-chart&edit_chart=' . $chart->id ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'flexible-minimum-order' ); ?></a>
                                            <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=flexible-minimum-order-size-chart&delete_chart=' . $chart->id ), 'delete_size_chart_' . $chart->id ) ); ?>" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to delete this size chart?', 'flexible-minimum-order' ); ?>');"><?php esc_html_e( 'Delete', 'flexible-minimum-order' ); ?></a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Size Chart admin logic is handled in assets/admin.js (stable, no inline JS). -->
        
        <style>
        #flexmior-size-chart-table-container {
            max-height: 500px;
            overflow-y: auto;
        }
        #flexmior-table-body tr.selected {
            background: #e3f2fd !important;
        }
        #flexmior-header-row th.selected {
            background: #e3f2fd !important;
        }
        #flexmior_size_chart_image_upload_area:hover {
            border-color: #2271b1;
            background: #f0f9ff;
        }
        .flexmior-cell-input:focus {
            outline: none;
            border-color: #2271b1 !important;
            box-shadow: 0 0 0 2px rgba(34, 113, 177, 0.1);
        }
        </style>
        <?php
    }
    
    /**
     * Product Generator Settings Page
     */
    public function product_generator_page_html() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        // Обработваме генерирането
        if ( isset( $_POST['flexmior_generate_products'] ) ) {
            if ( isset( $_POST['flexmior_product_generator_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_product_generator_nonce'] ) ), 'flexmior_generate_products' ) ) {
                $product_count_simple = isset( $_POST['flexmior_product_count_simple'] ) ? absint( $_POST['flexmior_product_count_simple'] ) : 0;
                $product_count_variable = isset( $_POST['flexmior_product_count_variable'] ) ? absint( $_POST['flexmior_product_count_variable'] ) : 0;
                $product_count_grouped = isset( $_POST['flexmior_product_count_grouped'] ) ? absint( $_POST['flexmior_product_count_grouped'] ) : 0;
                $category_ids = isset( $_POST['flexmior_product_categories'] ) ? array_map( 'absint', wp_unslash( $_POST['flexmior_product_categories'] ) ) : array();
                $tag_names = isset( $_POST['flexmior_product_tags'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_product_tags'] ) ) : '';
                $min_price = isset( $_POST['flexmior_min_price'] ) ? floatval( wp_unslash( $_POST['flexmior_min_price'] ) ) : 10;
                $max_price = isset( $_POST['flexmior_max_price'] ) ? floatval( wp_unslash( $_POST['flexmior_max_price'] ) ) : 100;
                $generate_images = isset( $_POST['flexmior_generate_images'] ) && $_POST['flexmior_generate_images'] === '1' ? 1 : 0;
                $generate_categories = isset( $_POST['flexmior_generate_categories'] ) && $_POST['flexmior_generate_categories'] === '1' ? 1 : 0;
                
                $total_count = $product_count_simple + $product_count_variable + $product_count_grouped;
                
                if ( $total_count === 0 ) {
                    echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Please specify at least one product to generate.', 'flexible-minimum-order' ) . '</p></div>';
                } else {
                    // AJAX генериране с прогрес бар
                    ?>
                    <div id="flexmior-generation-progress" style="display: none; margin: 20px 0;">
                        <div style="background: #f0f0f0; border-radius: 4px; padding: 3px; margin-bottom: 10px;">
                            <div id="flexmior-progress-bar" style="background: #2271b1; height: 30px; border-radius: 4px; width: 0%; transition: width 0.3s; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: bold;">
                                0%
                            </div>
                        </div>
                        <p id="flexmior-progress-text" style="margin: 0; color: #646970;"><?php esc_html_e( 'Initializing...', 'flexible-minimum-order' ); ?></p>
                    </div>
                    <script>
                    jQuery(document).ready(function($) {
                        $('#flexmior-generation-progress').show();
                        
                        var data = {
                            action: 'flexmior_generate_products_ajax',
                            nonce: '<?php echo esc_js( wp_create_nonce( 'flexmior_generate_products_ajax' ) ); ?>',
                            simple_count: <?php echo absint( $product_count_simple ); ?>,
                            variable_count: <?php echo absint( $product_count_variable ); ?>,
                            grouped_count: <?php echo absint( $product_count_grouped ); ?>,
                            category_ids: <?php echo wp_json_encode( $category_ids ); ?>,
                            tag_names: '<?php echo esc_js( $tag_names ); ?>',
                            min_price: <?php echo wp_json_encode( (float) $min_price ); ?>,
                            max_price: <?php echo wp_json_encode( (float) $max_price ); ?>,
                            generate_images: <?php echo wp_json_encode( (bool) $generate_images ); ?>,
                            generate_categories: <?php echo wp_json_encode( (bool) $generate_categories ); ?>
                        };
                        
                        $.post(ajaxurl, data, function(response) {
                            if (response.success) {
                                $('#flexmior-progress-bar').css('width', '100%').text('100%');
                                $('#flexmior-progress-text').html('<strong style="color: #46b450;">' + response.data.message + '</strong>');
                                setTimeout(function() {
                                    location.reload();
                                }, 2000);
                            } else {
                                $('#flexmior-progress-bar').css('background', '#dc3232');
                                $('#flexmior-progress-text').html('<strong style="color: #dc3232;">' + response.data.message + '</strong>');
                            }
                        }).fail(function() {
                            $('#flexmior-progress-bar').css('background', '#dc3232');
                            $('#flexmior-progress-text').html('<strong style="color: #dc3232;"><?php echo esc_js( __( 'Error generating products. Please try again.', 'flexible-minimum-order' ) ); ?></strong>');
                        });
                        
                        // Симулация на прогрес (защото AJAX е синхронен)
                        var progress = 0;
                        var interval = setInterval(function() {
                            progress += 5;
                            if (progress <= 95) {
                                $('#flexmior-progress-bar').css('width', progress + '%').text(progress + '%');
                                $('#flexmior-progress-text').text('<?php echo esc_js( __( 'Generating products...', 'flexible-minimum-order' ) ); ?> ' + progress + '%');
                            } else {
                                clearInterval(interval);
                            }
                        }, 200);
                    });
                    </script>
                    <?php
                }
            }
        }
        
        // Вземаме категориите
        $categories = get_terms( array(
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
        ) );
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'Product Generator', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Generate test products for your WooCommerce store. Perfect for testing and development.', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <form method="post" action="">
                <?php wp_nonce_field( 'flexmior_generate_products', 'flexmior_product_generator_nonce' ); ?>
                
                <div class="fmo-settings-container">
                    <div class="fmo-card" style="margin-bottom: 30px;">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Product Settings', 'flexible-minimum-order' ); ?></h2>
                        
                        <div style="display: grid; gap: 20px; margin-top: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Product Types to Generate', 'flexible-minimum-order' ); ?>
                                </label>
                                <div style="display: grid; gap: 10px; margin-top: 10px;">
                                    <div style="display: flex; align-items: center; gap: 10px; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                                        <label style="display: flex; align-items: center; gap: 10px; flex: 1;">
                                            <span style="min-width: 150px;"><?php esc_html_e( 'Simple Products:', 'flexible-minimum-order' ); ?></span>
                                            <input type="number" name="flexmior_product_count_simple" id="flexmior_product_count_simple" value="10" min="0" max="100" style="width: 80px; padding: 6px; border: 1px solid #ddd; border-radius: 4px;">
                                        </label>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 10px; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                                        <label style="display: flex; align-items: center; gap: 10px; flex: 1;">
                                            <span style="min-width: 150px;"><?php esc_html_e( 'Variable Products:', 'flexible-minimum-order' ); ?></span>
                                            <input type="number" name="flexmior_product_count_variable" id="flexmior_product_count_variable" value="0" min="0" max="100" style="width: 80px; padding: 6px; border: 1px solid #ddd; border-radius: 4px;">
                                        </label>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 10px; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                                        <label style="display: flex; align-items: center; gap: 10px; flex: 1;">
                                            <span style="min-width: 150px;"><?php esc_html_e( 'Grouped Products:', 'flexible-minimum-order' ); ?></span>
                                            <input type="number" name="flexmior_product_count_grouped" id="flexmior_product_count_grouped" value="0" min="0" max="100" style="width: 80px; padding: 6px; border: 1px solid #ddd; border-radius: 4px;">
                                        </label>
                                    </div>
                                </div>
                                <p style="font-size: 13px; color: #646970; margin-top: 5px;"><?php esc_html_e( 'Set the number of products for each type. You can generate multiple types at once.', 'flexible-minimum-order' ); ?></p>
                            </div>
                            
                            <div>
                                <label style="display: flex; align-items: center; gap: 10px;">
                                    <input type="checkbox" name="flexmior_generate_categories" value="1">
                                    <span><?php esc_html_e( 'Auto-generate categories if needed', 'flexible-minimum-order' ); ?></span>
                                </label>
                                <p style="font-size: 13px; color: #646970; margin-top: 5px; margin-left: 28px;"><?php esc_html_e( 'If enabled, categories will be created based on product image names.', 'flexible-minimum-order' ); ?></p>
                            </div>
                            
                            <div>
                                <label style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Categories', 'flexible-minimum-order' ); ?>
                                </label>
                                <div style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 10px;">
                                    <?php if ( ! empty( $categories ) ) : ?>
                                        <?php foreach ( $categories as $category ) : ?>
                                            <label style="display: block; margin-bottom: 8px;">
                                                <input type="checkbox" name="flexmior_product_categories[]" value="<?php echo esc_attr( $category->term_id ); ?>">
                                                <?php echo esc_html( $category->name ); ?> (<?php echo esc_html( $category->count ); ?>)
                                            </label>
                                        <?php endforeach; ?>
                                    <?php else : ?>
                                        <p style="color: #646970; font-size: 13px;"><?php esc_html_e( 'No categories found. Products will be created without categories.', 'flexible-minimum-order' ); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div>
                                <label for="flexmior_product_tags" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                    <?php esc_html_e( 'Tags (comma-separated)', 'flexible-minimum-order' ); ?>
                                </label>
                                <input type="text" name="flexmior_product_tags" id="flexmior_product_tags" placeholder="<?php esc_attr_e( 'test, sample, demo', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;">
                                <p style="font-size: 13px; color: #646970; margin-top: 5px;"><?php esc_html_e( 'Enter tags separated by commas. If empty, random tags will be generated.', 'flexible-minimum-order' ); ?></p>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div>
                                    <label for="flexmior_min_price" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                        <?php esc_html_e( 'Min Price', 'flexible-minimum-order' ); ?>
                                    </label>
                                    <input type="number" name="flexmior_min_price" id="flexmior_min_price" value="10" min="0" step="0.01" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                                
                                <div>
                                    <label for="flexmior_max_price" style="display: block; margin-bottom: 8px; font-weight: 500;">
                                        <?php esc_html_e( 'Max Price', 'flexible-minimum-order' ); ?>
                                    </label>
                                    <input type="number" name="flexmior_max_price" id="flexmior_max_price" value="100" min="0" step="0.01" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                            </div>
                            
                            <div>
                                <label style="display: flex; align-items: center; gap: 10px;">
                                    <input type="checkbox" name="flexmior_generate_images" value="1" checked>
                                    <span><?php esc_html_e( 'Generate product images', 'flexible-minimum-order' ); ?></span>
                                </label>
                                <p style="font-size: 13px; color: #646970; margin-top: 5px; margin-left: 28px;">
                                    <?php 
                                    $images_dir = FLEXMIOR_PLUGIN_DIR . 'assets/product-images/';
                                    $images_count = 0;
                                    if ( is_dir( $images_dir ) ) {
                                        $files = glob( $images_dir . '*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE );
                                        $images_count = $files ? count( $files ) : 0;
                                    }
                                    if ( $images_count > 0 ) {
                                        echo sprintf( 
                                            esc_html__( 'Found %d images in assets/product-images/ folder. These will be used randomly. If no images found, placeholder.com will be used.', 'flexible-minimum-order' ), 
                                            absint( $images_count )
                                        );
                                    } else {
                                        echo esc_html__( 'No images found in assets/product-images/ folder. Placeholder.com will be used. To use your own images, upload them to: wp-content/plugins/flexible-minimum-order/assets/product-images/', 'flexible-minimum-order' );
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div style="margin-top: 30px;">
                        <button type="submit" name="flexmior_generate_products" class="fmo-btn fmo-btn-primary" style="padding: 12px 30px; font-size: 16px;">
                            <?php esc_html_e( 'Generate Products', 'flexible-minimum-order' ); ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
        <?php
    }
    
    /**
     * AJAX handler за генериране на продукти
     */
    public function ajax_generate_products() {
        check_ajax_referer( 'flexmior_generate_products_ajax', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'flexible-minimum-order' ) ) );
        }
        
        $simple_count = isset( $_POST['simple_count'] ) ? absint( $_POST['simple_count'] ) : 0;
        $variable_count = isset( $_POST['variable_count'] ) ? absint( $_POST['variable_count'] ) : 0;
        $grouped_count = isset( $_POST['grouped_count'] ) ? absint( $_POST['grouped_count'] ) : 0;
        $category_ids = isset( $_POST['category_ids'] ) ? array_map( 'absint', wp_unslash( $_POST['category_ids'] ) ) : array();
        $tag_names = isset( $_POST['tag_names'] ) ? sanitize_text_field( wp_unslash( $_POST['tag_names'] ) ) : '';
        $min_price = isset( $_POST['min_price'] ) ? floatval( wp_unslash( $_POST['min_price'] ) ) : 10;
        $max_price = isset( $_POST['max_price'] ) ? floatval( wp_unslash( $_POST['max_price'] ) ) : 100;
        $generate_images = isset( $_POST['generate_images'] ) && $_POST['generate_images'] === '1' ? 1 : 0;
        $generate_categories = isset( $_POST['generate_categories'] ) && $_POST['generate_categories'] === '1' ? 1 : 0;
        
        $total_generated = 0;
        $generated_simple = 0;
        $generated_variable = 0;
        $generated_grouped = 0;
        
        // Генерираме Simple продукти
        if ( $simple_count > 0 ) {
            $generated_simple = $this->generate_test_products( $simple_count, 'simple', $category_ids, $tag_names, $min_price, $max_price, $generate_images, $generate_categories );
            $total_generated += $generated_simple;
        }
        
        // Генерираме Variable продукти
        if ( $variable_count > 0 ) {
            $generated_variable = $this->generate_test_products( $variable_count, 'variable', $category_ids, $tag_names, $min_price, $max_price, $generate_images, $generate_categories );
            $total_generated += $generated_variable;
        }
        
        // Генерираме Grouped продукти
        if ( $grouped_count > 0 ) {
            $generated_grouped = $this->generate_test_products( $grouped_count, 'grouped', $category_ids, $tag_names, $min_price, $max_price, $generate_images, $generate_categories );
            $total_generated += $generated_grouped;
        }
        
        if ( $total_generated > 0 ) {
            $message = sprintf( 
                __( 'Successfully generated %d products! (Simple: %d, Variable: %d, Grouped: %d)', 'flexible-minimum-order' ),
                $total_generated,
                $generated_simple,
                $generated_variable,
                $generated_grouped
            );
            wp_send_json_success( array( 'message' => $message ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Error generating products. Please try again.', 'flexible-minimum-order' ) ) );
        }
    }
    
    /**
     * Генерира тестови продукти
     */
    private function generate_test_products( $count, $type, $category_ids, $tag_names, $min_price, $max_price, $generate_images, $generate_categories = false ) {
        // Вземаме всички налични изображения
        $images_dir = FLEXMIOR_PLUGIN_DIR . 'assets/product-images/';
        $image_files = array();
        if ( is_dir( $images_dir ) ) {
            $files = glob( $images_dir . '*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE );
            if ( $files ) {
                $image_files = $files;
            }
        }
        
        $tags_array = ! empty( $tag_names ) ? array_map( 'trim', explode( ',', $tag_names ) ) : array( 'test', 'sample', 'demo', 'generated' );
        
        $generated = 0;
        $image_index = 0;
        
        for ( $i = 0; $i < $count; $i++ ) {
            // Избираме изображение (циклично ако има повече продукти от изображения)
            $current_image_file = null;
            $product_name = '';
            $product_description = '';
            
            if ( ! empty( $image_files ) ) {
                $current_image_file = $image_files[ $image_index % count( $image_files ) ];
                $image_index++;
                
                // Генерираме име от името на файла
                $filename = basename( $current_image_file );
                $filename_without_ext = pathinfo( $filename, PATHINFO_FILENAME );
                
                // Премахваме "wpsupporting" и форматираме
                $name_parts = explode( ' ', str_replace( array( 'wpsupporting' ), '', strtolower( $filename_without_ext ) ) );
                $name_parts = array_filter( array_map( 'trim', $name_parts ) );
                
                if ( ! empty( $name_parts ) ) {
                    $product_name = ucwords( implode( ' ', $name_parts ) );
                    if ( $i > 0 && count( $image_files ) <= $count && $image_index > count( $image_files ) ) {
                        $product_name .= ' ' . ( floor( ( $image_index - 1 ) / count( $image_files ) ) + 1 );
                    }
                } else {
                    $product_name = 'Product ' . ( $i + 1 );
                }
                
                // Генерираме описание
                $product_description = $this->generate_product_description( $product_name, $filename_without_ext );
            } else {
                $product_name = 'Test Product ' . ( $i + 1 );
                $product_description = 'This is a test product generated for development purposes.';
            }
            
            // Създаваме продукт според типа
            if ( $type === 'variable' ) {
                $product = new WC_Product_Variable();
            } elseif ( $type === 'grouped' ) {
                $product = new WC_Product_Grouped();
            } else {
                $product = new WC_Product();
            }
            
            $product->set_name( $product_name );
            $product->set_description( $product_description );
            $product->set_short_description( 'High-quality ' . strtolower( $product_name ) . ' perfect for your needs.' );
            $product->set_regular_price( wp_rand( $min_price * 100, $max_price * 100 ) / 100 );
            $product->set_status( 'publish' );
            $product->set_catalog_visibility( 'visible' );
            $product->set_stock_status( 'instock' );
            $product->set_manage_stock( false );
            
            if ( $generate_images && $current_image_file ) {
                $image_id = $this->upload_image_from_file( $current_image_file );
                if ( $image_id ) {
                    $product->set_image_id( $image_id );
                }
            }
            
            $product_id = $product->save();
            
            if ( $product_id ) {
                // Генерираме категории от името на продукта ако е необходимо
                $final_category_ids = $category_ids;
                if ( $generate_categories && ! empty( $current_image_file ) ) {
                    $category_name = $this->extract_category_from_filename( basename( $current_image_file ) );
                    if ( $category_name ) {
                        $category_term = get_term_by( 'name', $category_name, 'product_cat' );
                        if ( ! $category_term ) {
                            $term = wp_insert_term( $category_name, 'product_cat' );
                            if ( ! is_wp_error( $term ) ) {
                                $final_category_ids[] = $term['term_id'];
                            }
                        } else {
                            $final_category_ids[] = $category_term->term_id;
                        }
                    }
                }
                
                // Добавяме категории
                if ( ! empty( $final_category_ids ) ) {
                    wp_set_object_terms( $product_id, array_unique( $final_category_ids ), 'product_cat' );
                }
                
                // Добавяме тагове
                if ( ! empty( $tags_array ) ) {
                    wp_set_object_terms( $product_id, $tags_array, 'product_tag' );
                }
                
                $generated++;
            }
        }
        
        return $generated;
    }
    
    /**
     * Генерира описание за продукт
     */
    private function generate_product_description( $product_name, $filename ) {
        $descriptions = array(
            'Discover the perfect ' . strtolower( $product_name ) . ' designed for modern lifestyles. Crafted with attention to detail and quality materials.',
            'Experience premium quality with our ' . strtolower( $product_name ) . '. Perfect combination of style and functionality.',
            'Introducing our latest ' . strtolower( $product_name ) . ' - a perfect blend of innovation and design. Made to exceed your expectations.',
            'Elevate your style with our exceptional ' . strtolower( $product_name ) . '. Premium quality and outstanding performance.',
            'The ' . strtolower( $product_name ) . ' you\'ve been waiting for. Superior craftsmanship meets contemporary design.',
        );
        
        return $descriptions[ array_rand( $descriptions ) ];
    }
    
    /**
     * Извлича категория от името на файла
     */
    private function extract_category_from_filename( $filename ) {
        $filename_lower = strtolower( $filename );
        
        if ( strpos( $filename_lower, 'shoe' ) !== false ) {
            return 'Shoes';
        } elseif ( strpos( $filename_lower, 'headphone' ) !== false || strpos( $filename_lower, 'earbud' ) !== false ) {
            return 'Audio';
        } elseif ( strpos( $filename_lower, 'phone' ) !== false || strpos( $filename_lower, 'tablet' ) !== false ) {
            return 'Electronics';
        } elseif ( strpos( $filename_lower, 'backpack' ) !== false ) {
            return 'Bags & Luggage';
        } elseif ( strpos( $filename_lower, 'helmet' ) !== false ) {
            return 'Safety';
        } elseif ( strpos( $filename_lower, 'car' ) !== false || strpos( $filename_lower, 'vehicle' ) !== false ) {
            return 'Vehicles';
        } elseif ( strpos( $filename_lower, 'glasses' ) !== false || strpos( $filename_lower, 'eyewear' ) !== false ) {
            return 'Accessories';
        } elseif ( strpos( $filename_lower, 'bottle' ) !== false || strpos( $filename_lower, 'container' ) !== false ) {
            return 'Drinkware';
        } elseif ( strpos( $filename_lower, 'robot' ) !== false || strpos( $filename_lower, 'drone' ) !== false ) {
            return 'Technology';
        }
        
        return 'General';
    }
    
    
    /**
     * Качва изображение от локален файл
     */
    private function upload_image_from_file( $file_path ) {
        if ( ! file_exists( $file_path ) ) {
            return false;
        }
        
        require_once( ABSPATH . 'wp-admin/includes/file.php' );
        require_once( ABSPATH . 'wp-admin/includes/media.php' );
        require_once( ABSPATH . 'wp-admin/includes/image.php' );
        
        $filename = basename( $file_path );
        $file_array = array(
            'name' => $filename,
            'tmp_name' => $file_path
        );
        
        // Копираме файла в temp директорията на WordPress
        $tmp = wp_tempnam( $filename );
        if ( ! copy( $file_path, $tmp ) ) {
            return false;
        }
        
        $file_array['tmp_name'] = $tmp;
        
        $id = media_handle_sideload( $file_array, 0 );
        
        // Изтриваме временния файл
        wp_delete_file( $tmp );
        
        if ( is_wp_error( $id ) ) {
            return false;
        }
        
        return $id;
    }
    
    /**
     * Качва изображение от URL
     */
    private function upload_image_from_url( $url, $filename ) {
        require_once( ABSPATH . 'wp-admin/includes/file.php' );
        require_once( ABSPATH . 'wp-admin/includes/media.php' );
        require_once( ABSPATH . 'wp-admin/includes/image.php' );
        
        $tmp = download_url( $url );
        if ( is_wp_error( $tmp ) ) {
            return false;
        }
        
        $file_array = array(
            'name' => $filename,
            'tmp_name' => $tmp
        );
        
        $id = media_handle_sideload( $file_array, 0 );
        
        if ( is_wp_error( $id ) ) {
            wp_delete_file( $file_array['tmp_name'] );
            return false;
        }
        
        return $id;
    }

    /**
     * Conditional Free Shipping settings page
     */
    public function conditional_free_shipping_page_html() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( ! class_exists( 'WooCommerce' ) ) {
            echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__( 'WooCommerce is required for Conditional Free Shipping.', 'flexible-minimum-order' ) . '</p></div></div>';
            return;
        }

        if ( isset( $_POST['flexmior_save_conditional_free_shipping'] ) ) {
            if ( isset( $_POST['flexmior_conditional_free_shipping_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_conditional_free_shipping_nonce'] ) ), 'flexmior_save_conditional_free_shipping' ) ) {
                $product_ids = array();
                if ( isset( $_POST['flexmior_cfs_products'] ) && is_array( $_POST['flexmior_cfs_products'] ) ) {
                    $product_ids = array_values( array_filter( array_map( 'absint', wp_unslash( $_POST['flexmior_cfs_products'] ) ) ) );
                }

                $methods = array();
                if ( isset( $_POST['flexmior_cfs_methods'] ) && is_array( $_POST['flexmior_cfs_methods'] ) ) {
                    $raw_methods = array_map( 'sanitize_text_field', wp_unslash( $_POST['flexmior_cfs_methods'] ) );
                    foreach ( $raw_methods as $m ) {
                        if ( '' !== $m ) {
                            $methods[] = $m;
                        }
                    }
                }
                $methods = array_values( array_unique( $methods ) );

                $mode = isset( $_POST['flexmior_cfs_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_cfs_mode'] ) ) : 'any';
                $mode = in_array( $mode, array( 'any', 'all' ), true ) ? $mode : 'any';
                $not_calculated_text = isset( $_POST['flexmior_cfs_not_calculated_text'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_cfs_not_calculated_text'] ) ) : '';

                update_option( 'flexmior_cfs_product_ids', $product_ids );
                update_option( 'flexmior_cfs_method_ids', $methods );
                update_option( 'flexmior_cfs_mode', $mode );
                update_option( 'flexmior_cfs_not_calculated_text', $not_calculated_text );

                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Conditional Free Shipping settings saved.', 'flexible-minimum-order' ) . '</p></div>';
            }
        }

        $selected_products = get_option( 'flexmior_cfs_product_ids', array() );
        if ( ! is_array( $selected_products ) ) {
            $selected_products = array();
        }
        $selected_methods = get_option( 'flexmior_cfs_method_ids', array() );
        if ( ! is_array( $selected_methods ) ) {
            $selected_methods = array();
        }
        $mode = get_option( 'flexmior_cfs_mode', 'any' );
        $mode = in_array( $mode, array( 'any', 'all' ), true ) ? $mode : 'any';
        $not_calculated_text = get_option( 'flexmior_cfs_not_calculated_text', '' );
        $not_calculated_text = is_string( $not_calculated_text ) ? $not_calculated_text : '';

        $products = wc_get_products(
            array(
                'limit'   => 500,
                'orderby' => 'title',
                'order'   => 'ASC',
                'status'  => 'publish',
                'return'  => 'objects',
            )
        );

        $method_options = array();
        if ( class_exists( 'WC_Shipping_Zones' ) ) {
            $zones = WC_Shipping_Zones::get_zones();
            foreach ( $zones as $zone_data ) {
                $zone_label = isset( $zone_data['zone_name'] ) ? $zone_data['zone_name'] : __( 'Zone', 'flexible-minimum-order' );
                if ( empty( $zone_data['shipping_methods'] ) || ! is_array( $zone_data['shipping_methods'] ) ) {
                    continue;
                }
                foreach ( $zone_data['shipping_methods'] as $method ) {
                    if ( ! $method ) {
                        continue;
                    }
                    $value = $method->id . ':' . absint( $method->instance_id );
                    $label = $zone_label . ' - ' . $method->get_title() . ' (' . $value . ')';
                    $method_options[ $value ] = $label;
                    if ( ! isset( $method_options[ $method->id ] ) ) {
                        $method_options[ $method->id ] = $method->id . ' (' . __( 'all instances', 'flexible-minimum-order' ) . ')';
                    }
                }
            }

            $rest_of_world_zone = new WC_Shipping_Zone( 0 );
            $rest_methods = $rest_of_world_zone->get_shipping_methods( true );
            if ( is_array( $rest_methods ) ) {
                foreach ( $rest_methods as $method ) {
                    if ( ! $method ) {
                        continue;
                    }
                    $value = $method->id . ':' . absint( $method->instance_id );
                    $label = __( 'Rest of the world', 'flexible-minimum-order' ) . ' - ' . $method->get_title() . ' (' . $value . ')';
                    $method_options[ $value ] = $label;
                    if ( ! isset( $method_options[ $method->id ] ) ) {
                        $method_options[ $method->id ] = $method->id . ' (' . __( 'all instances', 'flexible-minimum-order' ) . ')';
                    }
                }
            }
        }
        ?>
        <style>
        .flexmior-cfs-intro { margin-bottom: 16px; padding: 14px 16px; border: 1px solid #d9e2ec; border-left: 4px solid #2271b1; background: #f8fbff; border-radius: 10px; color: #1f2937; font-size: 13px; }
        .flexmior-cfs-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        @media (max-width: 1100px) { .flexmior-cfs-layout { grid-template-columns: 1fr; } }
        .flexmior-cfs-panel { border: 1px solid #e5e7eb; border-radius: 12px; background: #fff; padding: 16px; box-shadow: 0 2px 10px rgba(16, 24, 40, 0.06); }
        .flexmior-cfs-label-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
        .flexmior-cfs-label-row label { font-size: 14px; font-weight: 600; color: #111827; }
        .flexmior-cfs-count { font-size: 12px; color: #1d4e89; background: #e9f3ff; border: 1px solid #bfdbfe; border-radius: 999px; padding: 2px 9px; }
        .flexmior-cfs-subtitle { margin: 0 0 10px; color: #6b7280; font-size: 12px; }
        .flexmior-cfs-search { width: 100%; margin-bottom: 8px; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; outline: none; }
        .flexmior-cfs-search:focus { border-color: #2271b1; box-shadow: 0 0 0 3px rgba(34,113,177,0.15); }
        .flexmior-cfs-tools { display: flex; gap: 8px; margin-bottom: 10px; flex-wrap: wrap; }
        .flexmior-cfs-chips { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 10px; min-height: 24px; }
        .flexmior-cfs-chip { display: inline-flex; align-items: center; max-width: 100%; font-size: 12px; line-height: 1.2; padding: 4px 9px; border-radius: 999px; background: #eef5ff; border: 1px solid #c7dff8; color: #1d3f72; white-space: normal; overflow: hidden; word-break: break-word; }
        .flexmior-cfs-empty-chip { color: #8b9198; font-size: 12px; }
        .flexmior-cfs-list { border: 1px solid #d1d5db; border-radius: 10px; max-height: 290px; overflow: auto; background: #fff; }
        .flexmior-cfs-item { display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; cursor: pointer; border-bottom: 1px solid #f3f4f6; transition: background-color .15s ease, border-color .15s ease; }
        .flexmior-cfs-item:last-child { border-bottom: 0; }
        .flexmior-cfs-item:hover { background: #f8fbff; }
        .flexmior-cfs-item.is-selected { background: #eef6ff; box-shadow: inset 3px 0 0 #2271b1; }
        .flexmior-cfs-item input[type="checkbox"] { margin-top: 2px; }
        .flexmior-cfs-item-label { font-size: 13px; color: #111827; line-height: 1.35; }
        .flexmior-cfs-item.hidden-by-filter { display: none; }
        .flexmior-cfs-no-results { padding: 16px 12px; font-size: 12px; color: #6b7280; text-align: center; }
        .flexmior-cfs-footer { margin-top: 20px; display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
        .flexmior-cfs-mode { min-width: 320px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 8px; }
        .flexmior-cfs-rule-box { margin-top: 14px; padding: 10px 12px; border: 1px dashed #c7d2da; border-radius: 8px; background: #fcfdff; font-size: 12px; color: #374151; }
        .flexmior-cfs-hidden-select { position: absolute !important; left: -9999px !important; width: 1px !important; height: 1px !important; opacity: 0 !important; pointer-events: none !important; }
        .flexmior-cfs-bottom-panel { margin-top: 16px; border: 1px solid #e5e7eb; border-radius: 12px; background: #fff; padding: 16px; box-shadow: 0 2px 10px rgba(16, 24, 40, 0.04); }
        .flexmior-cfs-text-input { width: 100%; max-width: 640px; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; }
        .flexmior-cfs-save-row { margin-top: 18px; display: flex; justify-content: flex-end; }
        </style>

        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'Conditional Free Shipping', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Set free shipping for selected products only when customer chooses selected shipping methods (for example delivery to store).', 'flexible-minimum-order' ); ?></p>
            </div>

            <div class="fmo-settings-container">
                <div class="fmo-card">
                    <form method="post" action="">
                        <?php wp_nonce_field( 'flexmior_save_conditional_free_shipping', 'flexmior_conditional_free_shipping_nonce' ); ?>
                        <div class="flexmior-cfs-intro">
                            <strong><?php esc_html_e( 'How this works:', 'flexible-minimum-order' ); ?></strong>
                            <?php esc_html_e( 'choose products, then choose shipping methods that should become free. If cart condition is met, those selected methods are set to 0 at checkout.', 'flexible-minimum-order' ); ?>
                        </div>

                        <div class="flexmior-cfs-layout">
                            <div class="flexmior-cfs-panel">
                                <div class="flexmior-cfs-label-row">
                                    <label for="flexmior_cfs_products" style="font-weight:600;"><span class="flexmior-cfs-step">1</span><?php esc_html_e( 'Choose Products', 'flexible-minimum-order' ); ?></label>
                                    <span class="flexmior-cfs-count" id="flexmior-cfs-products-count">0</span>
                                </div>
                                <p class="flexmior-cfs-subtitle"><?php esc_html_e( 'Select the products that trigger free shipping.', 'flexible-minimum-order' ); ?></p>
                                <input type="text" id="flexmior-cfs-products-search" class="flexmior-cfs-search" placeholder="<?php esc_attr_e( 'Search products by name or ID...', 'flexible-minimum-order' ); ?>">
                                <div class="flexmior-cfs-tools">
                                    <button type="button" class="button button-small" id="flexmior-cfs-products-select-all"><?php esc_html_e( 'Select all', 'flexible-minimum-order' ); ?></button>
                                    <button type="button" class="button button-small" id="flexmior-cfs-products-clear"><?php esc_html_e( 'Clear', 'flexible-minimum-order' ); ?></button>
                                </div>
                                <div id="flexmior-cfs-products-chips" class="flexmior-cfs-chips"></div>
                                <div id="flexmior-cfs-products-list" class="flexmior-cfs-list"></div>
                                <select id="flexmior_cfs_products" class="flexmior-cfs-hidden-select" name="flexmior_cfs_products[]" multiple size="12">
                                    <?php foreach ( $products as $p ) : ?>
                                        <option value="<?php echo esc_attr( $p->get_id() ); ?>" <?php selected( in_array( $p->get_id(), $selected_products, true ), true ); ?>>
                                            <?php echo esc_html( $p->get_name() . ' (#' . $p->get_id() . ')' ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description"><?php esc_html_e( 'Type to filter, then click items to select multiple products.', 'flexible-minimum-order' ); ?></p>
                            </div>

                            <div class="flexmior-cfs-panel">
                                <div class="flexmior-cfs-label-row">
                                    <label for="flexmior_cfs_methods" style="font-weight:600;"><span class="flexmior-cfs-step">2</span><?php esc_html_e( 'Choose Shipping Methods', 'flexible-minimum-order' ); ?></label>
                                    <span class="flexmior-cfs-count" id="flexmior-cfs-methods-count">0</span>
                                </div>
                                <p class="flexmior-cfs-subtitle"><?php esc_html_e( 'Only these methods become free when condition is satisfied.', 'flexible-minimum-order' ); ?></p>
                                <input type="text" id="flexmior-cfs-methods-search" class="flexmior-cfs-search" placeholder="<?php esc_attr_e( 'Search by zone, title or method code...', 'flexible-minimum-order' ); ?>">
                                <div class="flexmior-cfs-tools">
                                    <button type="button" class="button button-small" id="flexmior-cfs-methods-select-all"><?php esc_html_e( 'Select all', 'flexible-minimum-order' ); ?></button>
                                    <button type="button" class="button button-small" id="flexmior-cfs-methods-clear"><?php esc_html_e( 'Clear', 'flexible-minimum-order' ); ?></button>
                                </div>
                                <div id="flexmior-cfs-methods-chips" class="flexmior-cfs-chips"></div>
                                <div id="flexmior-cfs-methods-list" class="flexmior-cfs-list"></div>
                                <select id="flexmior_cfs_methods" class="flexmior-cfs-hidden-select" name="flexmior_cfs_methods[]" multiple size="12">
                                    <?php foreach ( $method_options as $value => $label ) : ?>
                                        <option value="<?php echo esc_attr( $value ); ?>" <?php selected( in_array( $value, $selected_methods, true ), true ); ?>>
                                            <?php echo esc_html( $label ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description"><?php esc_html_e( 'Supports exact method instance (example local_pickup:3) and method ID (example local_pickup for all instances).', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>

                        <div class="flexmior-cfs-footer">
                            <div>
                                <label for="flexmior_cfs_mode" style="display:block; margin-bottom:6px; font-weight:600;"><?php esc_html_e( 'Condition mode', 'flexible-minimum-order' ); ?></label>
                                <select id="flexmior_cfs_mode" name="flexmior_cfs_mode" class="flexmior-cfs-mode">
                                    <option value="any" <?php selected( 'any', $mode ); ?>><?php esc_html_e( 'Any selected product is in cart', 'flexible-minimum-order' ); ?></option>
                                    <option value="all" <?php selected( 'all', $mode ); ?>><?php esc_html_e( 'All selected products are in cart', 'flexible-minimum-order' ); ?></option>
                                </select>
                                <div class="flexmior-cfs-rule-box" id="flexmior-cfs-rule-preview"></div>
                            </div>
                        </div>

                        <div class="flexmior-cfs-bottom-panel">
                            <label for="flexmior_cfs_not_calculated_text" style="display:block; margin-bottom:6px; font-weight:600;"><?php esc_html_e( 'Checkout text for uncalculated shipping', 'flexible-minimum-order' ); ?></label>
                            <input
                                type="text"
                                id="flexmior_cfs_not_calculated_text"
                                name="flexmior_cfs_not_calculated_text"
                                class="flexmior-cfs-text-input"
                                value="<?php echo esc_attr( $not_calculated_text ); ?>"
                                placeholder="<?php esc_attr_e( 'Example: Shipping is calculated after selecting courier office.', 'flexible-minimum-order' ); ?>"
                            >
                            <p class="description"><?php esc_html_e( 'This text replaces default checkout labels like "Not calculated / Not yet calculated". Leave empty to keep default text.', 'flexible-minimum-order' ); ?></p>
                        </div>

                        <div class="flexmior-cfs-save-row">
                            <button type="submit" name="flexmior_save_conditional_free_shipping" class="button button-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>
        jQuery(document).ready(function($) {
            function updateCount($select, $count) {
                var selected = $select.find('option:selected').length;
                $count.text(selected + ' <?php echo esc_js( __( 'selected', 'flexible-minimum-order' ) ); ?>');
            }
            function renderChips($select, $target) {
                var selected = $select.find('option:selected');
                if (!selected.length) {
                    $target.html('<span class="flexmior-cfs-empty-chip"><?php echo esc_js( __( 'No items selected yet.', 'flexible-minimum-order' ) ); ?></span>');
                    return;
                }
                var html = '';
                selected.each(function() {
                    html += '<span class="flexmior-cfs-chip" title="' + String($(this).text()).replace(/"/g, '&quot;') + '">' + ($(this).text() || '') + '</span>';
                });
                $target.html(html);
            }
            function selectAll($select) {
                $select.find('option').prop('selected', true);
                $select.trigger('change');
            }
            function clearSelect($select) {
                $select.find('option').prop('selected', false);
                $select.trigger('change');
            }
            function debounce(fn, wait) {
                var t;
                return function() {
                    var ctx = this;
                    var args = arguments;
                    clearTimeout(t);
                    t = setTimeout(function() { fn.apply(ctx, args); }, wait || 80);
                };
            }
            function initModernPicker(cfg) {
                var $select = $(cfg.select);
                var $list = $(cfg.list);
                var $search = $(cfg.search);
                var $chips = $(cfg.chips);
                var $count = $(cfg.count);
                var $selectAll = $(cfg.selectAll);
                var $clear = $(cfg.clear);

                function buildList() {
                    var html = '';
                    $select.find('option').each(function() {
                        var v = $(this).val();
                        var label = $(this).text();
                        var checked = $(this).is(':selected') ? ' checked' : '';
                        var selectedClass = $(this).is(':selected') ? ' is-selected' : '';
                        html += '<label class="flexmior-cfs-item' + selectedClass + '" data-value="' + String(v).replace(/"/g, '&quot;') + '" data-label="' + String(label).toLowerCase().replace(/"/g, '&quot;') + '">';
                        html += '<input type="checkbox"' + checked + '>';
                        html += '<span class="flexmior-cfs-item-label">' + label + '</span>';
                        html += '</label>';
                    });
                    if (!html) {
                        html = '<div class="flexmior-cfs-no-results"><?php echo esc_js( __( 'No items found.', 'flexible-minimum-order' ) ); ?></div>';
                    }
                    $list.html(html);
                }
                function syncSelectFromUI() {
                    var selectedMap = {};
                    $list.find('.flexmior-cfs-item').each(function() {
                        var v = $(this).attr('data-value');
                        selectedMap[v] = $(this).find('input[type="checkbox"]').is(':checked');
                        $(this).toggleClass('is-selected', !!selectedMap[v]);
                    });
                    $select.find('option').each(function() {
                        var v = $(this).val();
                        $(this).prop('selected', !!selectedMap[v]);
                    });
                    updateCount($select, $count);
                    renderChips($select, $chips);
                    updateRulePreview();
                }
                function syncUIFromSelect() {
                    var selectedMap = {};
                    $select.find('option:selected').each(function() { selectedMap[$(this).val()] = true; });
                    $list.find('.flexmior-cfs-item').each(function() {
                        var v = $(this).attr('data-value');
                        var on = !!selectedMap[v];
                        $(this).find('input[type="checkbox"]').prop('checked', on);
                        $(this).toggleClass('is-selected', on);
                    });
                    updateCount($select, $count);
                    renderChips($select, $chips);
                    updateRulePreview();
                }
                function applyFilter() {
                    var term = ($search.val() || '').toLowerCase().trim();
                    var visible = 0;
                    $list.find('.flexmior-cfs-item').each(function() {
                        var hay = $(this).attr('data-label') || '';
                        var show = (term === '' || hay.indexOf(term) !== -1);
                        $(this).toggleClass('hidden-by-filter', !show);
                        if (show) visible++;
                    });
                    $list.find('.flexmior-cfs-no-results').remove();
                    if (visible === 0) {
                        $list.append('<div class="flexmior-cfs-no-results"><?php echo esc_js( __( 'No matching items.', 'flexible-minimum-order' ) ); ?></div>');
                    }
                }

                buildList();
                syncUIFromSelect();
                applyFilter();

                $list.on('click', '.flexmior-cfs-item', function(e) {
                    if (e.target && e.target.tagName && e.target.tagName.toLowerCase() === 'input') {
                        syncSelectFromUI();
                        return;
                    }
                    var $cb = $(this).find('input[type="checkbox"]');
                    $cb.prop('checked', !$cb.prop('checked'));
                    syncSelectFromUI();
                });
                $search.on('input', debounce(applyFilter, 90));
                $selectAll.on('click', function() {
                    $select.find('option').prop('selected', true);
                    syncUIFromSelect();
                });
                $clear.on('click', function() {
                    $select.find('option').prop('selected', false);
                    syncUIFromSelect();
                });
            }

            var $productsSelect = $('#flexmior_cfs_products');
            var $methodsSelect = $('#flexmior_cfs_methods');
            var $mode = $('#flexmior_cfs_mode');
            var $rulePreview = $('#flexmior-cfs-rule-preview');

            function updateRulePreview() {
                var pCount = $productsSelect.find('option:selected').length;
                var mCount = $methodsSelect.find('option:selected').length;
                var modeText = $mode.val() === 'all'
                    ? '<?php echo esc_js( __( 'ALL selected products', 'flexible-minimum-order' ) ); ?>'
                    : '<?php echo esc_js( __( 'ANY selected product', 'flexible-minimum-order' ) ); ?>';
                $rulePreview.html(
                    '<strong><?php echo esc_js( __( 'Rule preview:', 'flexible-minimum-order' ) ); ?></strong> ' +
                    modeText + ' <?php echo esc_js( __( 'in cart', 'flexible-minimum-order' ) ); ?> → ' +
                    mCount + ' <?php echo esc_js( __( 'shipping method(s) become free for', 'flexible-minimum-order' ) ); ?> ' +
                    pCount + ' <?php echo esc_js( __( 'product trigger(s).', 'flexible-minimum-order' ) ); ?>'
                );
            }

            $mode.on('change', updateRulePreview);

            initModernPicker({
                select: '#flexmior_cfs_products',
                list: '#flexmior-cfs-products-list',
                search: '#flexmior-cfs-products-search',
                chips: '#flexmior-cfs-products-chips',
                count: '#flexmior-cfs-products-count',
                selectAll: '#flexmior-cfs-products-select-all',
                clear: '#flexmior-cfs-products-clear'
            });
            initModernPicker({
                select: '#flexmior_cfs_methods',
                list: '#flexmior-cfs-methods-list',
                search: '#flexmior-cfs-methods-search',
                chips: '#flexmior-cfs-methods-chips',
                count: '#flexmior-cfs-methods-count',
                selectAll: '#flexmior-cfs-methods-select-all',
                clear: '#flexmior-cfs-methods-clear'
            });
            updateRulePreview();
        });
        </script>
        <?php
    }
    
    /**
     * Bulk Edit Products page
     */
    public function bulk_edit_page_html() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( ! class_exists( 'WooCommerce' ) ) {
            echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__( 'WooCommerce is required for Bulk Edit Products.', 'flexible-minimum-order' ) . '</p></div></div>';
            return;
        }
        
        $categories = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ) );
        $nonce = wp_create_nonce( 'flexmior_bulk_edit' );
        $all_cats_json = wp_json_encode( is_wp_error( $categories ) ? array() : array_map( function( $c ) {
            return array( 'id' => (int) $c->term_id, 'name' => $c->name );
        }, $categories ) );
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'Bulk Edit Products', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Easily change prices, stock, and apply bulk promotions. Search and filter by category. For variable products, bulk actions apply to all variations; the table shows min–max price ranges; use bulk actions or the product editor to change prices and stock per variation.', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <div class="fmo-settings-container">
                <div class="fmo-card" style="margin-bottom: 20px;">
                    <div class="flexmior-bulk-edit-filters" style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; margin-bottom: 20px;">
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;"><?php esc_html_e( 'Search product', 'flexible-minimum-order' ); ?></label>
                            <input type="text" id="flexmior-bulk-search" placeholder="<?php esc_attr_e( 'Product name, SKU...', 'flexible-minimum-order' ); ?>" style="width: 220px; padding: 8px 12px; border: 1px solid #8c8f94; border-radius: 4px;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;"><?php esc_html_e( 'Category', 'flexible-minimum-order' ); ?></label>
                            <select id="flexmior-bulk-category" style="width: 200px; padding: 8px 12px; border: 1px solid #8c8f94; border-radius: 4px;">
                                <option value=""><?php esc_html_e( 'All categories', 'flexible-minimum-order' ); ?></option>
                                <?php
                                if ( ! is_wp_error( $categories ) ) {
                                    foreach ( $categories as $cat ) {
                                        echo '<option value="' . esc_attr( $cat->term_id ) . '">' . esc_html( $cat->name ) . '</option>';
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;"><?php esc_html_e( 'Products per page', 'flexible-minimum-order' ); ?></label>
                            <select id="flexmior-bulk-per-page" style="width: 120px; padding: 8px 12px; border: 1px solid #8c8f94; border-radius: 4px;">
                                <option value="10">10</option>
                                <option value="20" selected>20</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>
                        <div>
                            <button type="button" id="flexmior-bulk-apply-filters" class="button button-primary"><?php esc_html_e( 'Apply', 'flexible-minimum-order' ); ?></button>
                            <button type="button" id="flexmior-bulk-reset-filters" class="button"><?php esc_html_e( 'Reset', 'flexible-minimum-order' ); ?></button>
                        </div>
                    </div>
                    
                    <div class="flexmior-bulk-actions-bar" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 15px; padding: 12px; background: #f0f0f1; border-radius: 4px;">
                        <strong style="margin-right: 10px;"><?php esc_html_e( 'Bulk actions:', 'flexible-minimum-order' ); ?></strong>
                        <select id="flexmior-bulk-action-type" style="padding: 6px 10px;">
                            <option value=""><?php esc_html_e( '— Select action —', 'flexible-minimum-order' ); ?></option>
                            <option value="set_price"><?php esc_html_e( 'Set price', 'flexible-minimum-order' ); ?></option>
                            <option value="increase_price"><?php esc_html_e( 'Increase price by %', 'flexible-minimum-order' ); ?></option>
                            <option value="decrease_price"><?php esc_html_e( 'Decrease price by %', 'flexible-minimum-order' ); ?></option>
                            <option value="set_stock"><?php esc_html_e( 'Set stock', 'flexible-minimum-order' ); ?></option>
                            <option value="add_sale"><?php esc_html_e( 'Add sale (set sale price)', 'flexible-minimum-order' ); ?></option>
                            <option value="remove_sale"><?php esc_html_e( 'Remove sale', 'flexible-minimum-order' ); ?></option>
                            <option value="sale_percent"><?php esc_html_e( 'Sale: X% off', 'flexible-minimum-order' ); ?></option>
                            <option value="restore_bulk_discount"><?php esc_html_e( 'Restore saved prices (undo bulk discount)', 'flexible-minimum-order' ); ?></option>
                        </select>
                        <input type="text" id="flexmior-bulk-action-value" placeholder="<?php esc_attr_e( 'Value', 'flexible-minimum-order' ); ?>" style="width: 100px; padding: 6px 10px; display: none;">
                        <button type="button" id="flexmior-bulk-apply-action" class="button button-primary" disabled><?php esc_html_e( 'Apply to selected', 'flexible-minimum-order' ); ?></button>
                    </div>
                    
                    <div class="fmo-card" style="margin-bottom: 20px; padding: 16px; border: 1px solid #c3d9ed; border-radius: 6px; background: #f6fafe;">
                        <h3 style="margin: 0 0 8px 0; font-size: 14px;"><?php esc_html_e( 'Mass discount with restore', 'flexible-minimum-order' ); ?></h3>
                        <p style="margin: 0 0 12px 0; font-size: 13px; color: #50575e;">
                            <?php esc_html_e( 'When you apply a mass discount (decrease price %, sale % off, or add sale price), the original regular and sale prices are saved automatically. You can restore them later for the selected products.', 'flexible-minimum-order' ); ?>
                        </p>
                        <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500;"><?php esc_html_e( 'Discount % (sale from regular)', 'flexible-minimum-order' ); ?></label>
                                <input type="number" id="flexmior-bulk-mass-discount-pct" min="0" max="100" step="0.01" placeholder="<?php esc_attr_e( 'e.g. 15', 'flexible-minimum-order' ); ?>" style="width: 120px; padding: 8px 12px; border: 1px solid #8c8f94; border-radius: 4px;">
                            </div>
                            <button type="button" id="flexmior-bulk-apply-mass-discount" class="button button-primary" disabled><?php esc_html_e( 'Apply discount to selected', 'flexible-minimum-order' ); ?></button>
                            <button type="button" id="flexmior-bulk-restore-prices" class="button" disabled><?php esc_html_e( 'Remove discount & restore saved prices', 'flexible-minimum-order' ); ?></button>
                        </div>
                    </div>
                    
                    <style>
                    .flexmior-bulk-editable { cursor: pointer; padding: 4px 8px !important; min-height: 28px; }
                    .flexmior-bulk-editable:hover { background: #f0f6fc !important; outline: 1px solid #2271b1; }
                    .flexmior-bulk-editing { padding: 2px !important; }
                    .flexmior-bulk-editing input, .flexmior-bulk-editing select { width: 100%; min-width: 60px; padding: 4px 6px; }
                    .flexmior-bulk-editing select[multiple] { min-height: 80px; }
                    </style>
                    <div id="flexmior-bulk-table-wrap" style="overflow-x: auto;">
                        <table class="wp-list-table widefat fixed striped" id="flexmior-bulk-products-table">
                            <thead>
                                <tr>
                                    <th class="check-column"><input type="checkbox" id="flexmior-bulk-select-all"></th>
                                    <th><?php esc_html_e( 'Image', 'flexible-minimum-order' ); ?></th>
                                    <th><?php esc_html_e( 'ID', 'flexible-minimum-order' ); ?></th>
                                    <th><?php esc_html_e( 'Product', 'flexible-minimum-order' ); ?></th>
                                    <th><?php esc_html_e( 'SKU', 'flexible-minimum-order' ); ?></th>
                                    <th><?php esc_html_e( 'Price', 'flexible-minimum-order' ); ?></th>
                                    <th><?php esc_html_e( 'Sale price', 'flexible-minimum-order' ); ?></th>
                                    <th><?php esc_html_e( 'Stock', 'flexible-minimum-order' ); ?></th>
                                    <th><?php esc_html_e( 'Category', 'flexible-minimum-order' ); ?></th>
                                </tr>
                            </thead>
                            <tbody id="flexmior-bulk-products-tbody">
                                <tr><td colspan="9" style="text-align: center; padding: 30px;"><?php esc_html_e( 'Loading...', 'flexible-minimum-order' ); ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="flexmior-bulk-pagination" style="margin-top: 15px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                        <span id="flexmior-bulk-pagination-info"></span>
                        <div id="flexmior-bulk-pagination-buttons"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            var currentPage = 1;
            var perPage = 20;
            var allCategories = JSON.parse('<?php echo esc_js( $all_cats_json ); ?>');
            var nonce = '<?php echo esc_js( $nonce ); ?>';
            var flexmiorBulkBackupTitle = <?php echo wp_json_encode( __( 'Saved prices before bulk discount — use restore to undo', 'flexible-minimum-order' ) ); ?>;
            var flexmiorBulkBackupLabel = <?php echo wp_json_encode( __( 'Saved', 'flexible-minimum-order' ) ); ?>;
            var flexmiorBulkVarLabel = <?php echo wp_json_encode( __( 'Variations', 'flexible-minimum-order' ) ); ?>;
            
            function loadProducts() {
                var search = $('#flexmior-bulk-search').val();
                var category = $('#flexmior-bulk-category').val();
                perPage = parseInt($('#flexmior-bulk-per-page').val(), 10) || 20;
                $('#flexmior-bulk-products-tbody').html('<tr><td colspan="9" style="text-align: center; padding: 30px;"><?php echo esc_js( __( 'Loading...', 'flexible-minimum-order' ) ); ?></td></tr>');
                
                $.post(ajaxurl, {
                    action: 'flexmior_bulk_edit_get_products',
                    nonce: nonce,
                    page: currentPage,
                    per_page: perPage,
                    search: search,
                    category: category
                }, function(res) {
                    if (!res.success) {
                        $('#flexmior-bulk-products-tbody').html('<tr><td colspan="9" style="text-align: center; padding: 30px; color: #d63638;">' + (res.data && res.data.message ? res.data.message : '<?php echo esc_js( __( 'Error loading products.', 'flexible-minimum-order' ) ); ?>') + '</td></tr>');
                        return;
                    }
                    var d = res.data;
                    var html = '';
                    if (d.products && d.products.length) {
                        d.products.forEach(function(p) {
                            var isVar = p.is_variable === true || p.is_variable === 1;
                            var salePrice = p.sale_price ? p.sale_price : '—';
                            var saleRaw = p.sale_price_raw !== undefined && p.sale_price_raw !== '' ? p.sale_price_raw : '';
                            var stock = p.manage_stock ? (p.stock_quantity !== null && p.stock_quantity !== '' ? p.stock_quantity : '—') : (p.stock_status || '—');
                            var stockRaw = p.manage_stock && p.stock_quantity !== null && p.stock_quantity !== '' ? p.stock_quantity : '';
                            var priceRaw = p.price_raw !== undefined && p.price_raw !== '' ? p.price_raw : '';
                            var catIds = (p.category_ids || []).join(',');
                            var imgHtml = (p.image_url) ? '<img src="' + p.image_url + '" alt="" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px; vertical-align: middle;">' : '<span style="display:inline-block;width:40px;height:40px;background:#f0f0f1;border-radius:4px;vertical-align:middle;line-height:40px;text-align:center;font-size:10px;color:#8c8f94;">—</span>';
                            html += '<tr data-id="' + p.id + '"' + (isVar ? ' data-variable="1"' : '') + '>';
                            html += '<th class="check-column"><input type="checkbox" class="flexmior-bulk-row-check" value="' + p.id + '"></th>';
                            html += '<td>' + imgHtml + '</td>';
                            html += '<td>' + p.id + '</td>';
                            var varBadge = isVar ? ' <span class="flexmior-var-badge" style="display:inline-block;font-size:10px;background:#f0f0f1;color:#50575e;padding:2px 6px;border-radius:3px;vertical-align:middle;">' + flexmiorBulkVarLabel + ' (' + (p.variation_count || 0) + ')</span>' : '';
                            var backupBadge = p.has_backup ? ' <span class="flexmior-backup-badge" title="' + String(flexmiorBulkBackupTitle).replace(/"/g, '&quot;') + '" style="display:inline-block;font-size:10px;background:#e3f2fd;color:#1565c0;padding:2px 6px;border-radius:3px;vertical-align:middle;">' + flexmiorBulkBackupLabel + '</span>' : '';
                            html += '<td><a href="' + p.edit_link + '" target="_blank">' + (p.name || '') + '</a>' + varBadge + backupBadge + '</td>';
                            html += '<td>' + (p.sku || '—') + '</td>';
                            if (isVar) {
                                html += '<td class="flexmior-bulk-var-readonly" style="color:#50575e;">' + (p.price || '—') + '</td>';
                                html += '<td class="flexmior-bulk-var-readonly" style="color:#50575e;">' + salePrice + '</td>';
                                html += '<td class="flexmior-bulk-var-readonly" style="color:#50575e;" title="<?php echo esc_attr__( 'Stock is per variation — use bulk actions', 'flexible-minimum-order' ); ?>">' + flexmiorBulkVarLabel + ' (' + (p.variation_count || 0) + ')</td>';
                            } else {
                                html += '<td class="flexmior-bulk-editable" data-field="price" data-value="' + priceRaw + '" data-id="' + p.id + '">' + (p.price || '—') + '</td>';
                                html += '<td class="flexmior-bulk-editable" data-field="sale_price" data-value="' + saleRaw + '" data-id="' + p.id + '">' + salePrice + '</td>';
                                html += '<td class="flexmior-bulk-editable" data-field="stock" data-value="' + stockRaw + '" data-id="' + p.id + '">' + stock + '</td>';
                            }
                            html += '<td class="flexmior-bulk-editable" data-field="categories" data-value="' + catIds + '" data-id="' + p.id + '">' + (p.categories || '—') + '</td>';
                            html += '</tr>';
                        });
                    } else {
                        html = '<tr><td colspan="9" style="text-align: center; padding: 30px;"><?php echo esc_js( __( 'No products found.', 'flexible-minimum-order' ) ); ?></td></tr>';
                    }
                    $('#flexmior-bulk-products-tbody').html(html);
                    
                    if (d.total_pages) {
                        $('#flexmior-bulk-pagination-info').text('<?php echo esc_js( __( 'Page', 'flexible-minimum-order' ) ); ?> ' + d.page + ' <?php echo esc_js( __( 'of', 'flexible-minimum-order' ) ); ?> ' + d.total_pages + ' (' + d.total + ' <?php echo esc_js( __( 'products', 'flexible-minimum-order' ) ); ?>)');
                        var btns = '';
                        if (d.page > 1) btns += '<button type="button" class="button flexmior-bulk-pag" data-page="' + (d.page - 1) + '">&laquo; <?php echo esc_js( __( 'Previous', 'flexible-minimum-order' ) ); ?></button> ';
                        btns += '<button type="button" class="button flexmior-bulk-pag" data-page="' + d.page + '" disabled>' + d.page + '</button> ';
                        if (d.page < d.total_pages) btns += '<button type="button" class="button flexmior-bulk-pag" data-page="' + (d.page + 1) + '"><?php echo esc_js( __( 'Next', 'flexible-minimum-order' ) ); ?> &raquo;</button>';
                        $('#flexmior-bulk-pagination-buttons').html(btns);
                    } else {
                        $('#flexmior-bulk-pagination-info').text('');
                        $('#flexmior-bulk-pagination-buttons').html('');
                    }
                    
                    updateApplyButton();
                }).fail(function() {
                    $('#flexmior-bulk-products-tbody').html('<tr><td colspan="9" style="text-align: center; padding: 30px; color: #d63638;"><?php echo esc_js( __( 'Error loading products.', 'flexible-minimum-order' ) ); ?></td></tr>');
                });
            }
            
            function saveInlineEdit($cell, productId, field, value) {
                var displayBefore = $cell.data('display-before') || '';
                $cell.addClass('flexmior-loading').html('<span style="color:#646970;"><?php echo esc_js( __( 'Saving...', 'flexible-minimum-order' ) ); ?></span>');
                var payload = { action: 'flexmior_bulk_edit_save_single', nonce: nonce, product_id: productId, field: field, value: value };
                $.post(ajaxurl, payload, function(res) {
                    $cell.removeClass('flexmior-bulk-editing flexmior-loading');
                    if (res.success && res.data && res.data.display !== undefined) {
                        var newVal = (Array.isArray(value) ? value.join(',') : value).toString();
                        $cell.attr('data-value', newVal).data('display-before', res.data.display).html(res.data.display).addClass('flexmior-bulk-editable');
                    } else {
                        $cell.attr('data-value', $cell.data('value')).html(res.data && res.data.message ? res.data.message : displayBefore || '—').addClass('flexmior-bulk-editable');
                    }
                }).fail(function() {
                    $cell.removeClass('flexmior-bulk-editing flexmior-loading').html(displayBefore || '<?php echo esc_js( __( 'Error', 'flexible-minimum-order' ) ); ?>').addClass('flexmior-bulk-editable');
                });
            }
            
            $(document).on('click', '.flexmior-bulk-editable', function() {
                var $cell = $(this);
                if ($cell.hasClass('flexmior-bulk-editing')) return;
                var field = $cell.data('field');
                var val = $cell.data('value') || '';
                var pid = $cell.data('id');
                var displayBefore = $cell.html();
                $cell.data('display-before', displayBefore).removeClass('flexmior-bulk-editable').addClass('flexmior-bulk-editing');
                var $input;
                if (field === 'categories') {
                    var sel = $('<select multiple style="min-width:140px;min-height:90px;">');
                    allCategories.forEach(function(c) {
                        var selected = (val + '').split(',').filter(Boolean).indexOf('' + c.id) >= 0;
                        sel.append($('<option>').val(c.id).text(c.name).prop('selected', selected));
                    });
                    $input = sel;
                } else {
                    $input = $('<input type="' + (field === 'stock' ? 'number' : 'text') + '">').val(val).attr('placeholder', field === 'stock' ? '0' : '');
                }
                $cell.empty().append($input);
                $input.focus();
                $input.on('blur', function() {
                    var newVal = field === 'categories' ? ($input.val() || []) : $input.val();
                    if (field === 'categories' && !Array.isArray(newVal)) newVal = newVal ? [].concat(newVal) : [];
                    saveInlineEdit($cell, pid, field, newVal);
                });
                $input.on('keydown', function(e) {
                    if (e.which === 13) { e.preventDefault(); $input.blur(); }
                    if (e.which === 27) {
                        e.preventDefault();
                        $cell.removeClass('flexmior-bulk-editing').html(displayBefore).addClass('flexmior-bulk-editable');
                        $input.off();
                    }
                });
            });
            
            function getSelectedIds() {
                return $('.flexmior-bulk-row-check:checked').map(function() { return $(this).val(); }).get();
            }
            
            function updateApplyButton() {
                var ids = getSelectedIds();
                $('#flexmior-bulk-apply-action').prop('disabled', ids.length === 0 || !$('#flexmior-bulk-action-type').val());
                $('#flexmior-bulk-apply-mass-discount').prop('disabled', ids.length === 0);
                $('#flexmior-bulk-restore-prices').prop('disabled', ids.length === 0);
            }
            
            $('#flexmior-bulk-select-all').on('change', function() {
                $('.flexmior-bulk-row-check').prop('checked', $(this).is(':checked'));
                updateApplyButton();
            });
            
            $(document).on('change', '.flexmior-bulk-row-check', updateApplyButton);
            
            $('#flexmior-bulk-action-type').on('change', function() {
                var v = $(this).val();
                var show = ['set_price','increase_price','decrease_price','set_stock','add_sale','sale_percent'].indexOf(v) >= 0;
                $('#flexmior-bulk-action-value').toggle(show);
                updateApplyButton();
            });
            
            $('#flexmior-bulk-apply-mass-discount').on('click', function() {
                var pct = parseFloat($('#flexmior-bulk-mass-discount-pct').val());
                var ids = getSelectedIds();
                if (!ids.length) return;
                if (isNaN(pct) || pct <= 0 || pct > 100) {
                    alert('<?php echo esc_js( __( 'Enter a discount between 0 and 100%.', 'flexible-minimum-order' ) ); ?>');
                    return;
                }
                var $btn = $(this).prop('disabled', true).text('<?php echo esc_js( __( 'Saving...', 'flexible-minimum-order' ) ); ?>');
                $.post(ajaxurl, {
                    action: 'flexmior_bulk_edit_save',
                    nonce: nonce,
                    product_ids: ids,
                    action_type: 'sale_percent',
                    value: String(pct)
                }, function(res) {
                    $btn.prop('disabled', false).text('<?php echo esc_js( __( 'Apply discount to selected', 'flexible-minimum-order' ) ); ?>');
                    updateApplyButton();
                    if (res.success) {
                        loadProducts();
                        if (res.data && res.data.message) {
                            $('<div class="notice notice-success is-dismissible"><p>' + res.data.message + '</p></div>').insertAfter('.fmo-header').delay(4000).fadeOut();
                        }
                    } else {
                        alert(res.data && res.data.message ? res.data.message : '<?php echo esc_js( __( 'Error saving.', 'flexible-minimum-order' ) ); ?>');
                    }
                }).fail(function() {
                    $btn.prop('disabled', false).text('<?php echo esc_js( __( 'Apply discount to selected', 'flexible-minimum-order' ) ); ?>');
                    updateApplyButton();
                    alert('<?php echo esc_js( __( 'Error saving.', 'flexible-minimum-order' ) ); ?>');
                });
            });
            
            $('#flexmior-bulk-restore-prices').on('click', function() {
                var ids = getSelectedIds();
                if (!ids.length) return;
                if (!confirm('<?php echo esc_js( __( 'Restore original regular and sale prices for selected products? Products without a saved backup will be skipped.', 'flexible-minimum-order' ) ); ?>')) {
                    return;
                }
                var $btn = $(this).prop('disabled', true).text('<?php echo esc_js( __( 'Restoring...', 'flexible-minimum-order' ) ); ?>');
                $.post(ajaxurl, {
                    action: 'flexmior_bulk_edit_save',
                    nonce: nonce,
                    product_ids: ids,
                    action_type: 'restore_bulk_discount',
                    value: ''
                }, function(res) {
                    $btn.prop('disabled', false).text('<?php echo esc_js( __( 'Remove discount & restore saved prices', 'flexible-minimum-order' ) ); ?>');
                    updateApplyButton();
                    if (res.success) {
                        loadProducts();
                        if (res.data && res.data.message) {
                            $('<div class="notice notice-success is-dismissible"><p>' + res.data.message + '</p></div>').insertAfter('.fmo-header').delay(4000).fadeOut();
                        }
                    } else {
                        alert(res.data && res.data.message ? res.data.message : '<?php echo esc_js( __( 'Error.', 'flexible-minimum-order' ) ); ?>');
                    }
                }).fail(function() {
                    $btn.prop('disabled', false).text('<?php echo esc_js( __( 'Remove discount & restore saved prices', 'flexible-minimum-order' ) ); ?>');
                    updateApplyButton();
                    alert('<?php echo esc_js( __( 'Error.', 'flexible-minimum-order' ) ); ?>');
                });
            });
            
            $('#flexmior-bulk-apply-filters').on('click', function() { currentPage = 1; loadProducts(); });
            $('#flexmior-bulk-per-page').on('change', function() { currentPage = 1; loadProducts(); });
            $('#flexmior-bulk-reset-filters').on('click', function() {
                $('#flexmior-bulk-search').val('');
                $('#flexmior-bulk-category').val('');
                $('#flexmior-bulk-per-page').val('20');
                currentPage = 1;
                loadProducts();
            });
            
            $(document).on('keypress', '#flexmior-bulk-search', function(e) {
                if (e.which === 13) { e.preventDefault(); currentPage = 1; loadProducts(); }
            });
            
            $(document).on('click', '.flexmior-bulk-pag', function() {
                currentPage = parseInt($(this).data('page'), 10);
                loadProducts();
            });
            
            $('#flexmior-bulk-apply-action').on('click', function() {
                var ids = getSelectedIds();
                var actionType = $('#flexmior-bulk-action-type').val();
                var value = $('#flexmior-bulk-action-value').val();
                if (!ids.length || !actionType) return;
                if (['set_price','increase_price','decrease_price','set_stock','add_sale','sale_percent'].indexOf(actionType) >= 0 && !value) {
                    alert('<?php echo esc_js( __( 'Please enter a value.', 'flexible-minimum-order' ) ); ?>');
                    return;
                }
                $(this).prop('disabled', true).text('<?php echo esc_js( __( 'Saving...', 'flexible-minimum-order' ) ); ?>');
                $.post(ajaxurl, {
                    action: 'flexmior_bulk_edit_save',
                    nonce: '<?php echo esc_js( $nonce ); ?>',
                    product_ids: ids,
                    action_type: actionType,
                    value: value
                }, function(res) {
                    $('#flexmior-bulk-apply-action').prop('disabled', false).text('<?php echo esc_js( __( 'Apply to selected', 'flexible-minimum-order' ) ); ?>');
                    if (res.success) {
                        loadProducts();
                        if (res.data && res.data.message) {
                            $('<div class="notice notice-success is-dismissible"><p>' + res.data.message + '</p></div>').insertAfter('.fmo-header').delay(3000).fadeOut();
                        }
                    } else {
                        alert(res.data && res.data.message ? res.data.message : '<?php echo esc_js( __( 'Error saving.', 'flexible-minimum-order' ) ); ?>');
                    }
                }).fail(function() {
                    $('#flexmior-bulk-apply-action').prop('disabled', false).text('<?php echo esc_js( __( 'Apply to selected', 'flexible-minimum-order' ) ); ?>');
                    alert('<?php echo esc_js( __( 'Error saving.', 'flexible-minimum-order' ) ); ?>');
                });
            });
            
            loadProducts();
        });
        </script>
        <?php
    }
    
    /**
     * Sync variable product min/max prices after variation changes.
     *
     * @param int $parent_id Parent product ID.
     */
    private function flexmior_bulk_sync_variable_parent( $parent_id ) {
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
    private function flexmior_bulk_maybe_backup_prices( $product ) {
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
                $reg  = $v->get_regular_price( 'edit' );
                $sale = $v->get_sale_price( 'edit' );
                $map[ (string) $vid ] = array(
                    'regular' => ( $reg !== null && $reg !== '' ) ? (string) $reg : '',
                    'sale'    => ( $sale !== null && $sale !== '' ) ? (string) $sale : '',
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
        update_post_meta( $pid, '_flexmior_bulk_price_backup_sale', ( $sale !== null && $sale !== '' ) ? (string) $sale : '' );
        delete_post_meta( $pid, '_flexmior_bulk_variation_backups' );
        update_post_meta( $pid, '_flexmior_bulk_discount_active', '1' );
    }

    /**
     * Restore prices from backup and clear meta.
     *
     * @param WC_Product $product Product object.
     * @return bool True if backup existed and was applied.
     */
    private function flexmior_bulk_restore_product_prices( $product ) {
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
            if ( ! empty( $map ) ) {
                foreach ( $map as $vid_key => $prices ) {
                    $vid = absint( $vid_key );
                    $v   = wc_get_product( $vid );
                    if ( ! $v || ! $v->is_type( 'variation' ) ) {
                        continue;
                    }
                    $reg  = isset( $prices['regular'] ) ? $prices['regular'] : '';
                    $sale = isset( $prices['sale'] ) ? $prices['sale'] : '';
                    $v->set_regular_price( ( $reg !== null && $reg !== '' ) ? wc_format_decimal( $reg ) : '' );
                    $v->set_sale_price( ( $sale !== null && $sale !== '' ) ? wc_format_decimal( $sale ) : '' );
                    $v->save();
                }
            }
            delete_post_meta( $pid, '_flexmior_bulk_variation_backups' );
            delete_post_meta( $pid, '_flexmior_bulk_price_backup_regular' );
            delete_post_meta( $pid, '_flexmior_bulk_price_backup_sale' );
            delete_post_meta( $pid, '_flexmior_bulk_discount_active' );
            $this->flexmior_bulk_sync_variable_parent( $pid );
            return true;
        }
        $reg  = get_post_meta( $pid, '_flexmior_bulk_price_backup_regular', true );
        $sale = get_post_meta( $pid, '_flexmior_bulk_price_backup_sale', true );
        $product->set_regular_price( ( $reg !== null && $reg !== '' ) ? wc_format_decimal( $reg ) : '' );
        $product->set_sale_price( ( $sale !== null && $sale !== '' ) ? wc_format_decimal( $sale ) : '' );
        delete_post_meta( $pid, '_flexmior_bulk_price_backup_regular' );
        delete_post_meta( $pid, '_flexmior_bulk_price_backup_sale' );
        delete_post_meta( $pid, '_flexmior_bulk_variation_backups' );
        delete_post_meta( $pid, '_flexmior_bulk_discount_active' );
        return true;
    }

    /**
     * Whether product is variable with at least one variation.
     *
     * @param WC_Product $product Product.
     * @return bool
     */
    private function flexmior_bulk_is_variable_with_variations( $product ) {
        return $product->is_type( 'variable' ) && count( $product->get_children() ) > 0;
    }

    /**
     * AJAX: Get products for bulk edit
     */
    public function ajax_bulk_edit_get_products() {
        check_ajax_referer( 'flexmior_bulk_edit', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized', 'flexible-minimum-order' ) ) );
        }
        if ( ! class_exists( 'WooCommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'WooCommerce not active', 'flexible-minimum-order' ) ) );
        }
        
        $page     = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1;
        $per_page = isset( $_POST['per_page'] ) ? min( 100, max( 5, absint( $_POST['per_page'] ) ) ) : 20;
        $search   = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
        $category = isset( $_POST['category'] ) ? absint( $_POST['category'] ) : 0;
        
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
        
        $results = wc_get_products( $args );
        $products = array();
        
        if ( ! empty( $results->products ) ) {
            foreach ( $results->products as $product_id ) {
                $product = wc_get_product( $product_id );
                if ( ! $product ) {
                    continue;
                }
                $cats = wp_get_post_terms( $product_id, 'product_cat' );
                $cat_names = array();
                $cat_ids = array();
                if ( ! is_wp_error( $cats ) ) {
                    foreach ( $cats as $c ) {
                        $cat_names[] = $c->name;
                        $cat_ids[] = (int) $c->term_id;
                    }
                }
                $is_variable = $product->is_type( 'variable' );
                $var_count   = $is_variable ? count( $product->get_children() ) : 0;
                if ( $is_variable && $var_count > 0 ) {
                    $min_reg  = $product->get_variation_regular_price( 'min', true );
                    $max_reg  = $product->get_variation_regular_price( 'max', true );
                    $min_sale = $product->get_variation_sale_price( 'min', true );
                    $max_sale = $product->get_variation_sale_price( 'max', true );
                    $reg_price = $min_reg;
                    $sale_pr   = $min_sale;
                    $price_display = '';
                    if ( $min_reg !== '' && $min_reg !== null ) {
                        $min_f = (float) $min_reg;
                        $max_f = (float) $max_reg;
                        $price_display = ( $min_f === $max_f ) ? wc_price( $min_f ) : wc_price( $min_f ) . ' – ' . wc_price( $max_f );
                    } else {
                        $price_display = '—';
                    }
                    $sale_display = '—';
                    if ( $min_sale !== '' && $min_sale !== null && (float) $min_sale > 0 ) {
                        $min_sf = (float) $min_sale;
                        $max_sf = (float) $max_sale;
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
                $image_id = $product->get_image_id();
                $image_url = '';
                if ( $image_id ) {
                    $img = wp_get_attachment_image_src( $image_id, 'thumbnail' );
                    $image_url = $img && isset( $img[0] ) ? $img[0] : '';
                }
                $products[] = array(
                    'id'               => $product->get_id(),
                    'name'             => $product->get_name(),
                    'is_variable'      => $is_variable && $var_count > 0,
                    'variation_count'  => $var_count,
                    'has_backup'       => (bool) get_post_meta( $product_id, '_flexmior_bulk_discount_active', true ),
                    'image_url'        => $image_url,
                    'sku'              => $product->get_sku(),
                    'price'            => $price_display,
                    'price_raw'        => $reg_price !== '' && $reg_price !== null ? (float) $reg_price : '',
                    'sale_price'       => $sale_display,
                    'sale_price_raw'   => ( $sale_pr !== '' && $sale_pr !== null && (float) $sale_pr > 0 ) ? (float) $sale_pr : '',
                    'manage_stock'     => $product->get_manage_stock(),
                    'stock_quantity'   => $stock_qty !== null && $stock_qty !== '' ? (int) $stock_qty : '',
                    'stock_status'     => $product->get_stock_status(),
                    'categories'       => implode( ', ', $cat_names ),
                    'category_ids'     => $cat_ids,
                    'edit_link'        => get_edit_post_link( $product_id, 'raw' ),
                );
            }
        }
        
        wp_send_json_success( array(
            'products'    => $products,
            'page'        => $page,
            'total'       => $results->total,
            'total_pages' => $results->max_num_pages,
        ) );
    }
    
    /**
     * AJAX: Save bulk edit changes
     */
    public function ajax_bulk_edit_save() {
        check_ajax_referer( 'flexmior_bulk_edit', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized', 'flexible-minimum-order' ) ) );
        }
        if ( ! class_exists( 'WooCommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'WooCommerce not active', 'flexible-minimum-order' ) ) );
        }
        
        $product_ids = isset( $_POST['product_ids'] ) ? array_map( 'absint', (array) $_POST['product_ids'] ) : array();
        $action_type = isset( $_POST['action_type'] ) ? sanitize_text_field( wp_unslash( $_POST['action_type'] ) ) : '';
        $value       = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '';
        
        if ( empty( $product_ids ) || ! $action_type ) {
            wp_send_json_error( array( 'message' => __( 'Invalid request', 'flexible-minimum-order' ) ) );
        }
        
        $updated = 0;
        $skipped = 0;
        $value_num = floatval( $value );
        
        foreach ( $product_ids as $pid ) {
            $product = wc_get_product( $pid );
            if ( ! $product ) {
                continue;
            }
            $changed = false;
            $is_var  = $this->flexmior_bulk_is_variable_with_variations( $product );
            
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
                            $this->flexmior_bulk_sync_variable_parent( $product->get_id() );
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
                            $this->flexmior_bulk_sync_variable_parent( $product->get_id() );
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
                            $this->flexmior_bulk_maybe_backup_prices( $product );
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
                            $this->flexmior_bulk_sync_variable_parent( $product->get_id() );
                        }
                    } else {
                        $curr = (float) $product->get_regular_price();
                        if ( $curr > 0 ) {
                            $this->flexmior_bulk_maybe_backup_prices( $product );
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
                            $this->flexmior_bulk_sync_variable_parent( $product->get_id() );
                        }
                    } else {
                        $product->set_manage_stock( true );
                        $product->set_stock_quantity( intval( $value ) );
                        $changed = true;
                    }
                    break;
                case 'add_sale':
                    if ( $is_var ) {
                        $this->flexmior_bulk_maybe_backup_prices( $product );
                        foreach ( $product->get_children() as $vid ) {
                            $v = wc_get_product( $vid );
                            if ( $v && $v->is_type( 'variation' ) ) {
                                $v->set_sale_price( $value_num );
                                $v->save();
                                $changed = true;
                            }
                        }
                        if ( $changed ) {
                            $this->flexmior_bulk_sync_variable_parent( $product->get_id() );
                        }
                    } else {
                        $this->flexmior_bulk_maybe_backup_prices( $product );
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
                            $this->flexmior_bulk_sync_variable_parent( $product->get_id() );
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
                            $this->flexmior_bulk_maybe_backup_prices( $product );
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
                            $this->flexmior_bulk_sync_variable_parent( $product->get_id() );
                        }
                    } else {
                        $curr = (float) $product->get_regular_price();
                        if ( $curr > 0 ) {
                            $this->flexmior_bulk_maybe_backup_prices( $product );
                            $sale = $curr * ( 1 - $value_num / 100 );
                            $product->set_sale_price( max( 0, $sale ) );
                            $changed = true;
                        }
                    }
                    break;
                case 'restore_bulk_discount':
                    if ( $this->flexmior_bulk_restore_product_prices( $product ) ) {
                        $changed = true;
                    } else {
                        $skipped++;
                    }
                    break;
            }
            
            if ( $changed && ! $is_var ) {
                $product->save();
            }
            if ( $changed ) {
                $updated++;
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
        
        wp_send_json_success( array(
            'message' => $msg,
        ) );
    }
    
    /**
     * AJAX: Save single product field (inline edit)
     */
    public function ajax_bulk_edit_save_single() {
        check_ajax_referer( 'flexmior_bulk_edit', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized', 'flexible-minimum-order' ) ) );
        }
        if ( ! class_exists( 'WooCommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'WooCommerce not active', 'flexible-minimum-order' ) ) );
        }
        
        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $field      = isset( $_POST['field'] ) ? sanitize_text_field( wp_unslash( $_POST['field'] ) ) : '';
        $value      = '';
        if ( isset( $_POST['value'] ) ) {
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
                $val = trim( $value ) === '' ? '' : floatval( $value );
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
                $display_value = implode( ', ', $names ) ?: '—';
                break;
        }
        
        wp_send_json_success( array( 'display' => $display_value ) );
    }
}

// Инициализираме класа
new FLEXMIOR_Settings_Page();
